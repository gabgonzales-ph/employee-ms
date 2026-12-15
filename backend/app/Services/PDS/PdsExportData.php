<?php

namespace App\Services\PDS;

use App\Models\PdsRecord;
use Carbon\CarbonInterface;

// Turns a PdsRecord into the array the PDSFillerService traits expect.
//
// Blank rule:
//   - optional field, empty            -> "N/A"
//   - required field, empty            -> left blank (the PDS can be exported before verification)
//   - page never saved by the user     -> left blank
class PdsExportData
{
    private const NA = 'N/A';

    // Form slot => educations.level
    private const LEVELS = [
        'elem' => 'Elementary',
        'sec'  => 'Secondary',
        'voc'  => 'Vocational/Trade',
        'col'  => 'College',
        'grad' => 'Graduate Studies',
    ];

    // Filler list key => other_information.type
    private const OTHER_TYPES = [
        'special_skills'            => 'skill',
        'non_academic_distinctions' => 'distinction',
        'organization_memberships'  => 'membership',
    ];

    public static function make(PdsRecord $pds): array
    {
        $pds->loadMissing([
            'user', 'familyMembers', 'educations', 'eligibilities', 'workExperiences',
            'voluntaryWorks', 'trainings', 'otherInformation', 'characterReferences', 'declaration',
        ]);

        $data = self::page1($pds)
            + self::page2($pds)
            + self::page3($pds)
            + ['pds_final_form' => self::page4($pds)];

        return self::encode($data);
    }

    // Optional value: the text, or "N/A" when empty. 0 and "0" are kept.
    private static function opt(mixed $value): string
    {
        return ($value === null || $value === '') ? self::NA : (string) $value;
    }

    // Required value: the text, or blank when empty.
    private static function req(mixed $value): string
    {
        return (string) ($value ?? '');
    }

    private static function date(?CarbonInterface $date, string $empty = ''): string
    {
        return $date ? $date->format('d/m/Y') : $empty;
    }

    private static function page1(PdsRecord $pds): array
    {
        $data = [
            'last_name'     => self::req($pds->surname),
            'first_name'    => self::req($pds->first_name),
            'middle_name'   => self::opt($pds->middle_name),
            'suffix'        => self::opt($pds->name_extension),
            'date_of_birth' => self::date($pds->date_of_birth),
            'birth_place'   => self::req($pds->place_of_birth),
            'civil_status_other' => $pds->civil_status === 'Other' ? self::req($pds->civil_status_other) : '',
            // The key says cm, but the new column already stores metres.
            'height_cm'     => self::req($pds->height),
            'weight_kg'     => self::req($pds->weight),
            'blood_type'    => self::req($pds->blood_type),
            'umid_no'       => self::opt($pds->umid_no),
            'pagibig_no'    => self::opt($pds->pagibig_no),
            'philhealth_no' => self::opt($pds->philhealth_no),
            'philsys_no'    => self::opt($pds->philsys_no),
            'tin_no'        => self::opt($pds->tin_no),
            'employee_id'   => self::opt($pds->agency_employee_no),
            'telephone_no'  => self::opt($pds->telephone_no),
            'mobile_no'     => self::req($pds->mobile_no),
            'email'         => self::req($pds->user->email),

            'citizenship_country' => self::req($pds->dual_country),

            'chk_male'      => $pds->sex_at_birth === 'Male',
            'chk_female'    => $pds->sex_at_birth === 'Female',
            'chk_single'    => $pds->civil_status === 'Single',
            'chk_married'   => $pds->civil_status === 'Married',
            'chk_widowed'   => $pds->civil_status === 'Widowed',
            'chk_separated' => $pds->civil_status === 'Separated',
            'chk_other'     => $pds->civil_status === 'Other',
            'chk_filipino'  => $pds->citizenship === 'Filipino',
            'chk_dual'      => $pds->citizenship === 'Dual',
            'chk_by_birth'  => $pds->dual_type === 'by birth',
            'chk_by_nat'    => $pds->dual_type === 'by naturalization',
        ];

        // Addresses: filler key => column suffix. House, street and subdivision are optional.
        foreach (['res', 'perm'] as $p) {
            $data["{$p}_house"]       = self::opt($pds->{"{$p}_house_no"});
            $data["{$p}_street"]      = self::opt($pds->{"{$p}_street"});
            $data["{$p}_subdivision"] = self::opt($pds->{"{$p}_subdivision"});
            $data["{$p}_barangay"]    = self::req($pds->{"{$p}_barangay"});
            $data["{$p}_city"]        = self::req($pds->{"{$p}_city"});
            $data["{$p}_province"]    = self::req($pds->{"{$p}_province"});
            $data["{$p}_zip"]         = self::req($pds->{"{$p}_zip_code"});
        }

        return $data + self::family($pds) + self::education($pds);
    }

    private static function family(PdsRecord $pds): array
    {
        $members = $pds->familyMembers;
        $spouse  = $members->firstWhere('relation', 'spouse');
        $father  = $members->firstWhere('relation', 'father');
        $mother  = $members->firstWhere('relation', 'mother');

        $data = [
            'spouse_surname'       => self::opt($spouse?->surname),
            'spouse_first_name'    => self::opt($spouse?->first_name),
            'spouse_suffix'        => self::opt($spouse?->name_extension),
            'spouse_middle_name'   => self::opt($spouse?->middle_name),
            'spouse_occupation'    => self::opt($spouse?->occupation),
            'spouse_employer'      => self::opt($spouse?->employer_name),
            'spouse_business_addr' => self::opt($spouse?->business_address),
            'spouse_telephone'     => self::opt($spouse?->telephone_no),
            'father_surname'       => self::req($father?->surname),
            'father_first_name'    => self::req($father?->first_name),
            'father_suffix'        => self::opt($father?->name_extension),
            'father_middle_name'   => self::opt($father?->middle_name),
            'mother_surname'       => self::req($mother?->surname),
            'mother_first_name'    => self::req($mother?->first_name),
            'mother_middle_name'   => self::opt($mother?->middle_name),
        ];

        $data['children'] = $members->where('relation', 'child')->values()
            ->map(fn ($c) => [
                'name'          => self::req($c->full_name),
                'date_of_birth' => $c->date_of_birth?->format('Y-m-d'),
            ])->all() ?: [['name' => self::NA, 'date_of_birth' => self::NA]];

        return $data;
    }

    // The form has one row per level, so only the first entry of each level is printed.
    private static function education(PdsRecord $pds): array
    {
        $data = [];

        foreach (self::LEVELS as $key => $level) {
            $e = $pds->educations->firstWhere('level', $level);

            $data["edu_{$key}"] = [
                'school' => self::opt($e?->school_name),
                'degree' => self::opt($e?->course),
                'from'   => self::opt($e?->year_from),
                'to'     => self::opt($e?->year_to),
                'units'  => self::opt($e?->units_earned),
                'year'   => self::opt($e?->year_graduated),
                'honors' => self::opt($e?->honors),
            ];
        }

        return $data;
    }

    // A saved page with an empty list prints one "N/A" row; an unsaved page stays blank.
    private static function rows(array $rows, mixed $savedAt, mixed $naRow): array
    {
        if ($rows !== []) {
            return $rows;
        }

        return $savedAt ? [$naRow] : [];
    }

    private static function page2(PdsRecord $pds): array
    {
        $eligibilities = $pds->eligibilities->map(fn ($r) => [
            'career_service'       => self::req($r->title),
            'rating'               => self::opt($r->rating),
            'date_of_examination'  => self::date($r->exam_date),
            'place_of_examination' => self::req($r->exam_place),
            'license_number'       => self::opt($r->license_no),
            'license_validity'     => self::date($r->valid_until, self::NA),
        ])->all();

        // Most recent first, as the form asks. Dates stay Y-m-d; the filler formats them.
        $work = $pds->workExperiences->sortByDesc('date_from')->values()->map(fn ($r) => [
            'date_from'             => $r->date_from?->format('Y-m-d'),
            'date_to'               => $r->date_to?->format('Y-m-d') ?? 'Present',
            'position_title'        => self::req($r->position_title),
            'department_agency'     => self::req($r->company),
            'monthly_salary'        => $r->monthly_salary === null ? self::NA : number_format((float) $r->monthly_salary, 2),
            'salary_grade'          => self::opt($r->salary_grade),
            'status_of_appointment' => self::req($r->appointment_status),
            'is_government_service' => $r->is_government === null ? '' : ($r->is_government ? 'Y' : 'N'),
        ])->all();

        return [
            'civil_service_eligibilities' => self::rows($eligibilities, $pds->page2_saved_at, ['career_service' => self::NA]),
            'work_experiences'            => self::rows($work, $pds->page2_saved_at, ['position_title' => self::NA]),
        ];
    }

    private static function page3(PdsRecord $pds): array
    {
        $voluntary = $pds->voluntaryWorks->map(fn ($r) => [
            'org_name_address' => self::req($r->organization),
            'date_from'        => $r->date_from?->format('Y-m-d'),
            'date_to'          => $r->date_to?->format('Y-m-d') ?? 'Present',
            'hours'            => self::req($r->hours),
            'position'         => self::req($r->position),
        ])->all();

        $trainings = $pds->trainings->sortByDesc('date_from')->values()->map(fn ($r) => [
            'title'        => self::req($r->title),
            'date_from'    => $r->date_from?->format('Y-m-d'),
            'date_to'      => $r->date_to?->format('Y-m-d'),
            'hours'        => self::req($r->hours),
            'ld_type'      => self::req($r->ld_type),
            'conducted_by' => self::req($r->sponsor),
        ])->all();

        $other = [];

        foreach (self::OTHER_TYPES as $key => $type) {
            $items = $pds->otherInformation->where('type', $type)->pluck('description')->values()->all();
            $other[$key] = self::rows($items, $pds->page3_saved_at, self::NA);
        }

        return [
            'voluntary_works'       => self::rows($voluntary, $pds->page3_saved_at, ['org_name_address' => self::NA]),
            'learning_developments' => self::rows($trainings, $pds->page3_saved_at, ['title' => self::NA]),
            'other_information'     => $other,
        ];
    }

    private static function page4(PdsRecord $pds): array
    {
        $d = $pds->declaration;

        // Page 4 never saved: no ticks, no text.
        if (! $d) {
            return [];
        }

        // Details print only for a Yes answer (the filler checks the answer).
        $ff = [];

        foreach (['q34a', 'q34b', 'q35a', 'q35b', 'q36', 'q37', 'q38a', 'q38b', 'q39', 'q40a', 'q40b', 'q40c'] as $q) {
            $ff[$q] = $d->{$q};
        }

        foreach (['q34a', 'q34b', 'q35a', 'q35b', 'q36', 'q37', 'q38a', 'q38b'] as $q) {
            $ff["{$q}_details"] = self::req($d->{"{$q}_details"});
        }

        // These four store their detail in differently named columns.
        $ff['q39_details']  = self::req($d->q39_country);
        $ff['q40a_details'] = self::req($d->q40a_group);
        $ff['q40b_details'] = self::req($d->q40b_id_no);
        $ff['q40c_details'] = self::req($d->q40c_id_no);

        $ff['q35b_date_filed'] = self::date($d->q35b_date_filed);
        $ff['q35b_status']     = self::req($d->q35b_case_status);

        // Three reference rows. Unused rows print "N/A".
        $refs = $pds->characterReferences->values();

        for ($i = 1; $i <= 3; $i++) {
            $r = $refs->get($i - 1);

            foreach (['name', 'address', 'contact'] as $field) {
                $ff["ref{$i}_{$field}"] = $r ? self::req($r->{$field}) : self::NA;
            }
        }

        $ff['gov_id_type']   = self::req($d->gov_id_type);
        $ff['gov_id_number'] = self::req($d->gov_id_no);
        $ff['gov_id_issuance'] = self::req($d->gov_id_issuance);

        return $ff;
    }

    // FPDF cannot read UTF-8: without this, "ñ" in a name prints as two wrong characters.
    private static function encode(array $data): array
    {
        array_walk_recursive($data, function (&$value) {
            if (is_string($value)) {
                $value = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);
            }
        });

        return $data;
    }
}
