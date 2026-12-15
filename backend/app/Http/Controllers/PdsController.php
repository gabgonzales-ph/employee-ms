<?php

namespace App\Http\Controllers;

// Import the request class. Structure: use Illuminate\Http\Request;
use Illuminate\Http\Request;
// Import the JSON response type. Structure: use Illuminate\Http\JsonResponse;
use Illuminate\Http\JsonResponse;
use App\Support\PdsCompleteness;
use App\Support\PdsRules;
use Illuminate\Support\Facades\DB;
use App\Support\PdsLog;
use Illuminate\Support\Arr;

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

    // PUT /api/pds/page/{page}: saves Page 2, 3 or 4 of the logged-in user's PDS.
    // Blank values stay null in the database; "N/A" is shown by the screens and the PDF.
    // The response carries the verification status, so the screen can refresh the missing-fields list.

        // Concept: Private methods (PHP manual, Visibility)
    // Goal: save Page 1 without making savePage() long
    // Structure: private function name(...): void { ... }
    // Why: Page 1 writes columns as well as child rows
    private function savePage1(Request $request, $pds, array $data): void
    {
        // Optional fields left out of the request become null.
        $fields = array_merge(
            array_fill_keys(PdsRules::PAGE1_FIELDS, null),
            Arr::only($data, PdsRules::PAGE1_FIELDS),
        );

        if ($fields['civil_status'] !== 'Other') {
            $fields['civil_status_other'] = null;
        }

        if ($fields['citizenship'] !== 'Dual') {
            $fields['dual_type'] = null;
            $fields['dual_country'] = null;
        }

        $pds->fill($fields)->save();

        // Keep the account name in step with the PDS.
        $request->user()->forceFill(['name' => $fields['first_name'] . ' ' . $fields['surname']])->save();

        $pds->familyMembers()->delete();

        foreach (['father', 'mother', 'spouse'] as $relation) {
            if (! empty($data[$relation])) {
                $pds->familyMembers()->create(['relation' => $relation] + $data[$relation]);
            }
        }

        foreach ($data['children'] ?? [] as $child) {
            $pds->familyMembers()->create(['relation' => 'child'] + $child);
        }

        $pds->educations()->delete();

        foreach ($data['educations'] ?? [] as $education) {
            $pds->educations()->create($education);
        }
    }

    public function savePage(Request $request, int $page): JsonResponse
    {
        $pds = $request->user()->pdsRecord;

        if (! $pds) {
            // Same message as show() returns for a missing PDS.
            return response()->json(['message' => 'No record existing.'], 404);
        }

        $rules = match ($page) {
            1 => PdsRules::page1(),
            2 => PdsRules::page2(),
            3 => PdsRules::page3(),
            4 => PdsRules::page4(),
            default => abort(404),
        };

        $data = $request->validate($rules);

        // Page 4: when an answer is No, clear its detail columns,
        // so old detail text does not stay after an answer changes from Yes to No.
        if ($page === 4) {
            foreach (PdsRules::DECLARATION_DETAILS as $question => $columns) {
                if (! $data['declaration'][$question]) {
                    foreach ($columns as $column) {
                        $data['declaration'][$column] = null;
                    }
                }
            }
        }

               // Concept: Database transactions (Database > Database Transactions)
        // Goal: save the page and write its logs as one unit
        // Structure: DB::transaction(function () use ($a, $b) { ... });
        // Why: if a log fails to write, the save is undone too, so no change goes unlogged
        $status = DB::transaction(function () use ($request, $pds, $data, $page) {
            // Concept: Anonymous functions, "use" (PHP manual, Functions)
            // Goal: remember the old state before anything is deleted
            // Structure: $old = ...;
            // Why: after the delete, the old rows are gone
            $actorId = $request->user()->id;
            $before = PdsLog::snapshot($pds, $page);
                        $wasSaved = $page === 1 || $pds->{"page{$page}_saved_at"} !== null;
            $wasVerified = $pds->verified_at !== null;
            $wasIncomplete = (bool) $pds->has_incomplete;

                        if ($page === 1) {
                $this->savePage1($request, $pds, $data);
            }

            if ($page === 2) {
                $pds->eligibilities()->delete();
                foreach ($data['eligibilities'] ?? [] as $entry) {
                    $pds->eligibilities()->create($entry);
                }

                $pds->workExperiences()->delete();
                foreach ($data['work_experiences'] ?? [] as $entry) {
                    $pds->workExperiences()->create($entry);
                }
            }

            if ($page === 3) {
                $pds->voluntaryWorks()->delete();
                foreach ($data['voluntary_works'] ?? [] as $entry) {
                    $pds->voluntaryWorks()->create($entry);
                }

                $pds->trainings()->delete();
                foreach ($data['trainings'] ?? [] as $entry) {
                    $pds->trainings()->create($entry);
                }

                $pds->otherInformation()->delete();
                foreach ($data['other_information'] ?? [] as $entry) {
                    $pds->otherInformation()->create($entry);
                }
            }

            if ($page === 4) {
                $pds->declaration()->updateOrCreate([], $data['declaration']);

                $pds->characterReferences()->delete();
                foreach ($data['character_references'] as $reference) {
                    $pds->characterReferences()->create($reference);
                }
            }

            // "The user saved this page". Set by the server, so it is not mass assignable.
            if ($page !== 1) {
                $pds->forceFill(["page{$page}_saved_at" => now()])->save();
            }
            // Log the page change. snapshot() also reloads the relations,
            // so sync() below checks the new rows, not the old ones.
            PdsLog::pageSaved($actorId, $pds, $page, $before, PdsLog::snapshot($pds, $page), $wasSaved);

            // Sets verified_at once nothing is missing, and has_incomplete for a verified account with a gap.
            $status = PdsCompleteness::sync($pds);

            // Log verification and flag changes, if any
            PdsLog::statusChanged($actorId, $pds, $wasVerified, $wasIncomplete);

            return $status;
        });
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