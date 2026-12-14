<?php

namespace App\Http\Controllers;

// Import the request class. Structure: use Illuminate\Http\Request;
use Illuminate\Http\Request;
// Import the JSON response type. Structure: use Illuminate\Http\JsonResponse;
use Illuminate\Http\JsonResponse;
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
            return response ()->json(['message' => 'No record existing.'], 404);

        }

        // Otherwise return the record, with its nested relations, as JSON (status 200 by default).
        // Structure: return response()->json($pds);

        return response()->json($pds);
    }


}