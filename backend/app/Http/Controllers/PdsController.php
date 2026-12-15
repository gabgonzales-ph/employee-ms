<?php

namespace App\Http\Controllers;

// Import the request class. Structure: use Illuminate\Http\Request;
use Illuminate\Http\Request;
// Import the JSON response type. Structure: use Illuminate\Http\JsonResponse;
use Illuminate\Http\JsonResponse;
use App\Support\PdsCompleteness;
use App\Support\PdsPageSaver;

use App\Services\PDS\PdsExportData;
use App\Services\PDS\PDSFillerService;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PdsController extends Controller
{
    // Structure: public function show(Request $request): JsonResponse
    public function show(Request $request): JsonResponse
    {
        // Get the logged-in user's PDS record, loading family members and educations with it.
        // Structure: $pds = $request->user()->RELATIONSHIP()->with(['RELATION', 'RELATION'])->first();

        $pds = $request->user()->pdsRecord()->with(['familyMembers', 'educations', 'eligibilities' , 'workExperiences', 'trainings', 'voluntaryWorks', 'otherInformation', 'characterReferences', 'declaration'])->first();

        // If the account has no PDS (for example an admin), stop here with a 404.
        // Structure: if ($pds === null) { return response()->json(['message' => 'MESSAGE'], 404); }

        if ($pds === null) {
            return response()->json(['message' => 'No record existing.'], 404);

        }

        // Otherwise return the record, with its nested relations, as JSON (status 200 by default).
        // Structure: return response()->json($pds);

        return response()->json($pds);
    }

    // PUT /api/pds/page/{page}: saves Page 1, 2, 3 or 4 of the logged-in user's PDS.
    // The saving itself lives in PdsPageSaver, shared with the admin's save for an employee.
    // The response carries the verification status, so the screen can refresh the missing-fields list.
    public function savePage(Request $request, int $page): JsonResponse
    {
        $pds = $request->user()->pdsRecord;

        if (! $pds) {
            // Same message as show() returns for a missing PDS.
            return response()->json(['message' => 'No record existing.'], 404);
        }

        $data = $request->validate(PdsPageSaver::rules($page));

        $status = PdsPageSaver::save($pds, $page, $data, $request->user()->id);

        return response()->json(['message' => "Page {$page} saved."] + $status);
    }

    // GET /api/pds/status: verification status and the missing-fields list. Read only.
    public function status(Request $request): JsonResponse
    {
        $pds = $request->user()->pdsRecord;

        if (! $pds) {
            return response()->json(['message' => 'No record existing.'], 404);
        }

        return response()->json(PdsCompleteness::status($pds));
    }

    // GET /api/pds/export: the logged-in user's PDS as a PDF, even before verification.
    public function export(Request $request, PDSFillerService $filler): Response|JsonResponse
    {
        $pds = $request->user()->pdsRecord;

        if (! $pds) {
            return response()->json(['message' => 'No record existing.'], 404);
        }

        $pdf = $filler->generate(PdsExportData::make($pds));
        $name = Str::slug($pds->surname ?? '') ?: 'record';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PDS_{$name}.pdf\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }
}