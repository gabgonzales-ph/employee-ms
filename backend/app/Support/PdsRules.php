<?php

namespace App\Support;

use App\Rules\NotNa;

// Concept: Static methods (PHP manual, Classes and Objects > Static Keyword)
// Goal: PdsRules::page1() returns the whole rule array from register() (lines 23-110), without registration_token and terms_accepted
// Structure: public static function page1(): array { return [ '...' => [...], ... ]; }
// Why: register() and the Page 1 update in 3c use the same rules, so they cannot drift apart
class PdsRules
{

public static function page1() : array {
    return [
        'surname' => ['required', 'string', 'max:255', new NotNa],
        'first_name' => ['required', 'string', 'max:255', new NotNa],
         'place_of_birth' => ['required', 'string', 'max:255', new NotNa],
                  'civil_status_other' => ['required_if:civil_status,Other', 'nullable', 'string', 'max:255', new NotNa],
                    'blood_type' => ['required', 'string', 'max:3', new NotNa],
            'mobile_no' => ['required', 'string', 'max:20', new NotNa], 
                        'dual_country' => ['required_if:citizenship,Dual', 'nullable', 'string', 'max:255', new NotNa],
                        'res_barangay' => ['required', 'string', 'max:255', new NotNa],   
                        'res_city' => ['required', 'string', 'max:255',new NotNa],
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
            'spouse.middle_name' => ['nullable', 'string', 'max:255',   new NotNa], 

                   'children.*.full_name' => ['required_with:children', 'string', 'max:255', new NotNa],
        


    ];
}
    // Concept: Rule objects inside rule arrays (Validation > Using Rule Objects)
    // Goal: every new NotNa becomes new NotNa, e.g. 'surname' => ['required', 'string', 'max:255', new NotNa]
    // Structure: [..., new NotNa]
    // Why: the old $notNA regex only caught N/A and NA; the rule class also catches N.A. and none

    

    // Pages 2 to 4 get their own methods in 3c. Do not write them yet.
}