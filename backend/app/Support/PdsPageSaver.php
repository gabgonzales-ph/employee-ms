<?php

namespace App\Support;

use App\Models\PdsRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

// Concept: Static methods (PHP manual, Classes and Objects > Static Keyword)
// Goal: save one PDS page for ANY PdsRecord, on behalf of any actor
// Structure: PdsPageSaver::save($pds, $page, $data, $actorId)
// Why: the user's own save (PdsController) and the admin's save (EmployeeController)
//      must behave the same, so the logic lives here once
class PdsPageSaver
{
    // The validation rules for a page. Any page other than 1 to 4 is a 404.
    public static function rules(int $page): array
    {
        return match ($page) {
            1 => PdsRules::page1(),
            2 => PdsRules::page2(),
            3 => PdsRules::page3(),
            4 => PdsRules::page4(),
            default => abort(404),
        };
    }

    // Saves a validated page, logs it, and returns the verification status:
    // { verified, has_incomplete, missing }.
    // Blank values stay null in the database; "N/A" is shown by the screens and the PDF.
    public static function save(PdsRecord $pds, int $page, array $data, int $actorId): array
    {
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
        return DB::transaction(function () use ($pds, $page, $data, $actorId) {
            // Take the "before" picture first: after the delete, the old rows are gone.
            $before = PdsLog::snapshot($pds, $page);
            $wasSaved = $page === 1 || $pds->{"page{$page}_saved_at"} !== null;
            $wasVerified = $pds->verified_at !== null;
            $wasIncomplete = (bool) $pds->has_incomplete;

            match ($page) {
                1 => self::savePage1($pds, $data),
                2 => self::savePage2($pds, $data),
                3 => self::savePage3($pds, $data),
                4 => self::savePage4($pds, $data),
            };

            // "This page was saved". Set by the server, so it is not mass assignable.
            if ($page !== 1) {
                $pds->forceFill(["page{$page}_saved_at" => now()])->save();
            }

            // snapshot() reloads the relations, so sync() below checks the new rows.
            PdsLog::pageSaved($actorId, $pds, $page, $before, PdsLog::snapshot($pds, $page), $wasSaved);

            // Sets verified_at once nothing is missing, and has_incomplete for a verified account with a gap.
            $status = PdsCompleteness::sync($pds);

            PdsLog::statusChanged($actorId, $pds, $wasVerified, $wasIncomplete);

            return $status;
        });
    }

    // Page 1 writes columns as well as child rows.
    private static function savePage1(PdsRecord $pds, array $data): void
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

        // Keep the account name in step with the PDS. The account is the PDS owner's,
        // not the logged-in user's, because an admin can save this page for an employee.
        $pds->user->forceFill(['name' => $fields['first_name'] . ' ' . $fields['surname']])->save();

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

    private static function savePage2(PdsRecord $pds, array $data): void
    {
        $pds->eligibilities()->delete();
        foreach ($data['eligibilities'] ?? [] as $entry) {
            $pds->eligibilities()->create($entry);
        }

        $pds->workExperiences()->delete();
        foreach ($data['work_experiences'] ?? [] as $entry) {
            $pds->workExperiences()->create($entry);
        }
    }

    private static function savePage3(PdsRecord $pds, array $data): void
    {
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

    private static function savePage4(PdsRecord $pds, array $data): void
    {
        // One declaration row per PDS.
        $pds->declaration()->updateOrCreate([], $data['declaration']);

        $pds->characterReferences()->delete();
        foreach ($data['character_references'] as $reference) {
            $pds->characterReferences()->create($reference);
        }
    }
}
