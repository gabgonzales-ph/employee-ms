<?php

namespace App\Support;

use App\Models\PdsRecord;
use Illuminate\Support\Facades\Validator;

// Concept: Static methods (PHP manual, Classes and Objects > Static Keyword); Validator::make (Validation > Manually Creating Validators)
// Goal: tell which required PDS data is missing, per page, from what is stored in the database
// Why: verification, the missing-fields list and the admin screens all need the same answer
class PdsCompleteness
{
    // Returns only the pages that have problems, for example:
    //   ['page3' => ['page3_saved_at'], 'page2' => ['work_experiences.0.position_title']]
    // An empty array means Pages 2 to 4 are saved and valid.
    // A key like 'page3_saved_at' means the page was never saved.
    // Page 1 is not checked here: registration validates it, and nothing can edit it yet.
    public static function missing(PdsRecord $pds): array
    {
        // loadMissing() skips relations that are already loaded, so there are no repeat queries
        // and a test can change a loaded relation in memory.
        $pds->loadMissing([
            'eligibilities',
            'workExperiences',
            'voluntaryWorks',
            'trainings',
            'otherInformation',
            'characterReferences',
            'declaration',
        ]);

                // Concept: Collection methods (Collections > firstWhere, where, values)
        // Goal: rebuild the request shape from the stored rows
        // Structure: $collection->firstWhere('key', 'value');
        // Why: the rules expect father, mother, spouse and children separately
        $page1 = $pds->attributesToArray();
        $page1['educations'] = $pds->educations->toArray();

        foreach (['father', 'mother', 'spouse'] as $relation) {
            $member = $pds->familyMembers->firstWhere('relation', $relation);

            if ($member) {
                $page1[$relation] = $member->toArray();
            }
        }

        $children = $pds->familyMembers->where('relation', 'child')->values();

        if ($children->isNotEmpty()) {
            $page1['children'] = $children->toArray();
        }

        // The data uses the same keys as the request, so PdsRules::pageN() applies as it is.
        // The declaration is null when Page 4 was never saved, which fails its "required" rule.
        $pages = [
                        1 => [
                'rules' => PdsRules::page1(),
                'data' => $page1,
            ],

            2 => [
                'rules' => PdsRules::page2(),
                'data' => [
                    'eligibilities' => $pds->eligibilities->toArray(),
                    'work_experiences' => $pds->workExperiences->toArray(),
                ],
            ],
            3 => [
                'rules' => PdsRules::page3(),
                'data' => [
                    'voluntary_works' => $pds->voluntaryWorks->toArray(),
                    'trainings' => $pds->trainings->toArray(),
                    'other_information' => $pds->otherInformation->toArray(),
                ],
            ],
            4 => [
                'rules' => PdsRules::page4(),
                'data' => [
                    'declaration' => $pds->declaration?->toArray(),
                    'character_references' => $pds->characterReferences->toArray(),
                ],
            ],
        ];

        $missing = [];

        foreach ($pages as $page => $check) {
            // The failing keys are the missing fields.
            $keys = Validator::make($check['data'], $check['rules'])->errors()->keys();

            // A page that was never saved blocks verification, even when it has no required fields.
            if ($page !== 1 && $pds->{"page{$page}_saved_at"} === null) {
                $keys[] = "page{$page}_saved_at";
            }

            if ($keys) {
                $missing["page{$page}"] = $keys;
            }
        }

        return $missing;
    }

       // Updates verified_at and has_incomplete from the stored data, then returns status().
    // verified_at is set once, when nothing is missing, and is never cleared by later edits.
    // A verified account that now has something missing is only flagged (has_incomplete).
    // Call this after a page is saved. The system-set columns are written with forceFill,
    // so they do not need to be mass assignable.
    public static function sync(PdsRecord $pds): array
    {
        $missing = self::missing($pds);

        if ($missing === [] && $pds->verified_at === null) {
            $pds->forceFill(['verified_at' => now()]);
        }

        $pds->forceFill(['has_incomplete' => $pds->verified_at !== null && $missing !== []]);
        $pds->save();

        return self::status($pds);
    }

    // Read only: the stored flags plus the current missing list. Writes nothing.
    public static function status(PdsRecord $pds): array
    {
        return [
            'verified' => $pds->verified_at !== null,
            'has_incomplete' => (bool) $pds->has_incomplete,
            'missing' => self::missing($pds),
        ];
    }

    public static function isComplete(PdsRecord $pds): bool
    {
        return self::missing($pds) === [];
    }
}