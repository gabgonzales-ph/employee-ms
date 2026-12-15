<?php

namespace App\Support;

use App\Rules\NotNa;

// Concept: Static methods (PHP manual, Classes and Objects > Static Keyword)
// Goal: one method per PDS page that returns validation rules
// Structure: public static function pageN(): array { return [ '...' => [...], ... ]; }
// Why: registration and the page updates use the same rules, so they cannot drift apart
class PdsRules
{

        public const DECLARATION_DETAILS = [
        'q34a' => ['q34a_details'],
        'q34b' => ['q34b_details'],
        'q35a' => ['q35a_details'],
        'q35b' => ['q35b_details', 'q35b_date_filed', 'q35b_case_status'],
        'q36' => ['q36_details'],
        'q37' => ['q37_details'],
        'q38a' => ['q38a_details'],
        'q38b' => ['q38b_details'],
        'q39' => ['q39_country'],
        'q40a' => ['q40a_group'],
        'q40b' => ['q40b_id_no'],
        'q40c' => ['q40c_id_no'],
    ];

        // Concept: Class constants (PHP manual, Classes and Objects > Class Constants)
    // Goal: list the Page 1 columns of pds_records
    // Structure: public const NAME = [...];
    // Why: saving and logging must use the same list
    public const PAGE1_FIELDS = [
        'surname', 'first_name', 'middle_name', 'name_extension',
        'date_of_birth', 'place_of_birth', 'sex_at_birth',
        'civil_status', 'civil_status_other', 'height', 'weight', 'blood_type',
        'umid_no', 'pagibig_no', 'philhealth_no', 'philsys_no', 'tin_no', 'agency_employee_no',
        'citizenship', 'dual_type', 'dual_country', 'telephone_no', 'mobile_no',
        'res_house_no', 'res_street', 'res_subdivision', 'res_barangay', 'res_city', 'res_province', 'res_zip_code',
        'perm_house_no', 'perm_street', 'perm_subdivision', 'perm_barangay', 'perm_city', 'perm_province', 'perm_zip_code',
    ];

    // Page 1: only the required text fields that reject N/A.
    // The other Page 1 rules stay inline in RegistrationController (for now).
    public static function page1(): array
    {
        return [
            'surname' => ['required', 'string', 'max:255', new NotNa],
            'first_name' => ['required', 'string', 'max:255', new NotNa],
            'place_of_birth' => ['required', 'string', 'max:255', new NotNa],
            'civil_status_other' => ['required_if:civil_status,Other', 'nullable', 'string', 'max:255', new NotNa],
            'blood_type' => ['required', 'string', 'max:3', new NotNa],
            'mobile_no' => ['required', 'string', 'max:20', new NotNa],
            'dual_country' => ['required_if:citizenship,Dual', 'nullable', 'string', 'max:255', new NotNa],

            'res_barangay' => ['required', 'string', 'max:255', new NotNa],
            'res_city' => ['required', 'string', 'max:255', new NotNa],
            'res_province' => ['required', 'string', 'max:255', new NotNa],
            'res_zip_code' => ['required', 'string', 'max:10', new NotNa],
            'perm_barangay' => ['required', 'string', 'max:255', new NotNa],
            'perm_city' => ['required', 'string', 'max:255', new NotNa],
            'perm_province' => ['required', 'string', 'max:255', new NotNa],
            'perm_zip_code' => ['required', 'string', 'max:10', new NotNa],

            'father.surname' => ['required', 'string', 'max:255', new NotNa],
            'father.first_name' => ['required', 'string', 'max:255', new NotNa],
            'father.middle_name' => ['nullable', 'string', 'max:255', new NotNa],

            'mother.surname' => ['required', 'string', 'max:255', new NotNa],
            'mother.first_name' => ['required', 'string', 'max:255', new NotNa],
            'mother.middle_name' => ['nullable', 'string', 'max:255', new NotNa],

            'spouse.surname' => ['required_with:spouse', 'string', 'max:255', new NotNa],
            'spouse.first_name' => ['required_with:spouse', 'string', 'max:255', new NotNa],
            'spouse.middle_name' => ['nullable', 'string', 'max:255', new NotNa],

            'children.*.full_name' => ['required_with:children', 'string', 'max:255', new NotNa],

                        'date_of_birth' => ['required', 'date', 'before:today'],
            'sex_at_birth' => ['required', 'in:Male,Female'],
            'civil_status' => ['required', 'in:Single,Married,Widowed,Separated,Other'],
            'height' => ['required', 'numeric', 'min:0'],
            'weight' => ['required', 'numeric', 'min:0'],
            'citizenship' => ['required', 'in:Filipino,Dual'],
            'dual_type' => ['required_if:citizenship,Dual', 'nullable', 'in:by birth,by naturalization'],

            'middle_name' => ['nullable', 'string', 'max:255'],
            'name_extension' => ['nullable', 'string', 'max:10'],
            'telephone_no' => ['nullable', 'string', 'max:20'],
            'umid_no' => ['nullable', 'string', 'max:20'],
            'pagibig_no' => ['nullable', 'string', 'max:20'],
            'philhealth_no' => ['nullable', 'string', 'max:20'],
            'philsys_no' => ['nullable', 'string', 'max:20'],
            'tin_no' => ['nullable', 'string', 'max:20'],
            'agency_employee_no' => ['nullable', 'string', 'max:20'],

            'res_house_no' => ['nullable', 'string', 'max:255'],
            'res_street' => ['nullable', 'string', 'max:255'],
            'res_subdivision' => ['nullable', 'string', 'max:255'],
            'perm_house_no' => ['nullable', 'string', 'max:255'],
            'perm_street' => ['nullable', 'string', 'max:255'],
            'perm_subdivision' => ['nullable', 'string', 'max:255'],

            'father' => ['required', 'array'],
            'father.name_extension' => ['nullable', 'string', 'max:10'],
            'mother' => ['required', 'array'],
            'spouse' => ['nullable', 'array'],
            'spouse.name_extension' => ['nullable', 'string', 'max:10'],
            'spouse.occupation' => ['nullable', 'string', 'max:255'],
            'spouse.employer_name' => ['nullable', 'string', 'max:255'],
            'spouse.business_address' => ['nullable', 'string', 'max:255'],
            'spouse.telephone_no' => ['nullable', 'string', 'max:20'],
            'children' => ['nullable', 'array'],
            'children.*.date_of_birth' => ['required_with:children', 'date', 'before:today'],

            'educations' => ['nullable', 'array'],
            'educations.*.level' => ['nullable', 'in:Elementary,Secondary,Vocational/Trade,College,Graduate Studies'],
            'educations.*.school_name' => ['nullable', 'string', 'max:255'],
            'educations.*.year_graduated' => ['nullable', 'integer', 'between:1901,2155'],
            'educations.*.year_from' => ['nullable', 'integer', 'between:1901,2155'],
            'educations.*.year_to' => ['nullable', 'integer', 'between:1901,2155'],
            'educations.*.course' => ['nullable', 'string', 'max:255'],
            'educations.*.units_earned' => ['nullable', 'string', 'max:255'],
            'educations.*.honors' => ['nullable', 'string', 'max:255'],
        ];
    }

    // Registration: the token, the terms, and every Page 1 rule.
    // Used by self-registration and by the admin's account creation.
    public static function registration(): array
    {
        return [
            'registration_token' => ['required', 'string'],
            'terms_accepted' => ['required', 'accepted'],
            ...self::page1(),
        ];
    }

    // Page 2: civil service eligibility and work experience.
    // Each list may be empty or missing; an entry that is sent must have its required fields.
    public static function page2(): array
    {
        return [
            'eligibilities' => ['nullable', 'array'],
            'eligibilities.*.title' => ['required', 'string', 'max:255', new NotNa],
            'eligibilities.*.rating' => ['nullable', 'string', 'max:255'],
            'eligibilities.*.exam_date' => ['required', 'date', 'before_or_equal:today'],
            'eligibilities.*.exam_place' => ['required', 'string', 'max:255', new NotNa],
            'eligibilities.*.license_no' => ['nullable', 'string', 'max:255'],
            'eligibilities.*.valid_until' => ['nullable', 'date'],

            'work_experiences' => ['nullable', 'array'],
            'work_experiences.*.date_from' => ['required', 'date', 'before_or_equal:today'],
            'work_experiences.*.date_to' => ['nullable', 'date', 'after_or_equal:work_experiences.*.date_from'],
            'work_experiences.*.position_title' => ['required', 'string', 'max:255', new NotNa],
            'work_experiences.*.company' => ['required', 'string', 'max:255', new NotNa],
            'work_experiences.*.monthly_salary' => ['nullable', 'numeric', 'min:0'],
            'work_experiences.*.salary_grade' => ['nullable', 'string', 'max:255'],
            'work_experiences.*.appointment_status' => ['required', 'string', 'max:255', new NotNa],
            'work_experiences.*.is_government' => ['required', 'boolean'],
        ];
    }

    // Page 3: voluntary work, learning and development, other information.
    // Same idea as page2(): empty lists pass; an entry that is sent must be complete.
    public static function page3(): array
    {
        return [
            'voluntary_works' => ['nullable', 'array'],
            'voluntary_works.*.organization' => ['required', 'string', 'max:255', new NotNa],
            'voluntary_works.*.date_from' => ['required', 'date', 'before_or_equal:today'],
            'voluntary_works.*.date_to' => ['nullable', 'date', 'after_or_equal:voluntary_works.*.date_from'],
            'voluntary_works.*.hours' => ['required', 'numeric', 'min:0'],
            'voluntary_works.*.position' => ['required', 'string', 'max:255', new NotNa],

            'trainings' => ['nullable', 'array'],
            'trainings.*.title' => ['required', 'string', 'max:255', new NotNa],
            'trainings.*.date_from' => ['required', 'date', 'before_or_equal:today'],
            'trainings.*.date_to' => ['required', 'date', 'after_or_equal:trainings.*.date_from'],
            'trainings.*.hours' => ['required', 'numeric', 'min:0'],
            'trainings.*.ld_type' => ['required', 'string', 'max:255', new NotNa],
            'trainings.*.sponsor' => ['required', 'string', 'max:255', new NotNa],

            'other_information' => ['nullable', 'array'],
            'other_information.*.type' => ['required', 'in:skill,distinction,membership'],
            'other_information.*.description' => ['required', 'string', 'max:255', new NotNa],
        ];
    }

    // Page 4: the 12 declaration answers with their details, the government ID,
    // and the character references (at least one).
    // Request shape: { declaration: { q34a: bool, q34a_details: ..., gov_id_type: ..., ... }, character_references: [...] }
    public static function page4(): array
    {
        $rules = [
            'declaration' => ['required', 'array'],
        ];

        // Every question needs a Yes or No answer.
        foreach (array_keys(self::DECLARATION_DETAILS) as $question) {
            $rules["declaration.$question"] = ['required', 'boolean'];
        }

        // Detail columns, required only when the answer is Yes.
        foreach (self::DECLARATION_DETAILS as $question => $columns) {
            foreach ($columns as $column) {
                $rules["declaration.$column"] = ["required_if:declaration.$question,true", 'nullable', 'string', 'max:255', new NotNa];
            }
        }

  
        // The filing date is a date, not text, so it replaces the rule from the loop.
        $rules['declaration.q35b_date_filed'] = ['required_if:declaration.q35b,true', 'nullable', 'date', 'before_or_equal:today'];

        // Government ID (item 42).
        $rules['declaration.gov_id_type'] = ['required', 'string', 'max:255', new NotNa];
        $rules['declaration.gov_id_no'] = ['required', 'string', 'max:255', new NotNa];
        $rules['declaration.gov_id_issuance'] = ['required', 'string', 'max:255', new NotNa];

        // Character references (item 41): at least one, each complete.
        $rules['character_references'] = ['required', 'array', 'min:1'];
        $rules['character_references.*.name'] = ['required', 'string', 'max:255', new NotNa];
        $rules['character_references.*.address'] = ['required', 'string', 'max:255', new NotNa];
        $rules['character_references.*.contact'] = ['required', 'string', 'max:255', new NotNa];

        return $rules;
    }
}
