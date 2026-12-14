<?php

namespace App\Http\Controllers;

// Import: PendingRegistration, User, Request, the DB facade
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\PdsRules;

class RegistrationController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
           'registration_token' => ['required', 'string'], // The registration token from verify-email, and terms (must be accepted)
           'terms_accepted' => ['required', 'accepted'],

            // Required text fields that reject N/A (surname, first_name, place_of_birth, addresses, parents, spouse, children's names)
            ...PdsRules::page1(),

            'date_of_birth' => ['required', 'date', 'before:today'],


            // sex_at_birth, civil_status (limit both to the migration's enum values),
            'sex_at_birth' => ['required', 'in:Male,Female'],
            'civil_status' => ['required', 'in:Single,Married,Widowed,Separated,Other'],
             // height, weight (numbers), blood_type, mobile_no
            'height' => ['required', 'numeric', 'min:0'],
            'weight' => ['required', 'numeric', 'min:0'],


            // citizenship: required. dual_type and dual_country: required only when Dual
            'citizenship' => ['required', 'in:Filipino,Dual'],
            'dual_type' => ['required_if:citizenship,Dual', 'nullable', 'in:by birth,by naturalization'],

            // Optional: middle_name, name_extension, telephone_no, ID numbers,
            'middle_name' => ['nullable', 'string', 'max:255'],
            'name_extension' => ['nullable', 'string', 'max:10'],
            'telephone_no' => ['nullable', 'string', 'max:20'],
            'umid_no' => ['nullable', 'string', 'max:20'],
            'pagibig_no' => ['nullable', 'string', 'max:20'],
            'philhealth_no' => ['nullable', 'string', 'max:20'],
            'philsys_no' => ['nullable', 'string', 'max:20'],
            'tin_no' => ['nullable', 'string', 'max:20'],

                 // agency_employee_no (use nullable)
            'agency_employee_no' => ['nullable', 'string', 'max:20'],


            // Addresses: for res_ and perm_, barangay, city, province, zip_code are required;
            'res_house_no' => ['nullable', 'string', 'max:255'],
            'res_street' => ['nullable', 'string', 'max:255'],
            'res_subdivision' => ['nullable', 'string', 'max:255'],
            'perm_house_no' => ['nullable', 'string', 'max:255'],
            'perm_street' => ['nullable', 'string', 'max:255'],
            'perm_subdivision' => ['nullable', 'string', 'max:255'],
            // house_no, street, subdivision are optional

            // father and mother: required arrays with surname, first_name, middle_name
            'father' => ['required', 'array'],
            'father.name_extension' => ['nullable', 'string', 'max:10'],
            'mother' => ['required', 'array'],
            // spouse: optional array; its three names are required if spouse is sent
            'spouse' => ['nullable', 'array'],
            'spouse.name_extension' => ['nullable', 'string', 'max:10'],

            'spouse.occupation' => ['nullable', 'string', 'max:255'],
            'spouse.employer_name' => ['nullable', 'string', 'max:255'],
            'spouse.business_address' => ['nullable', 'string', 'max:255'],
            'spouse.telephone_no' => ['nullable', 'string', 'max:20'],
            // children: optional array; each needs full_name and date_of_birth
            'children' => ['nullable', 'array'],
            'children.*.date_of_birth' => ['required_with:children', 'date', 'before:today'],
            // educations: optional array; every field inside is nullable
            'educations' => ['nullable', 'array'],
            'educations.*.level' => ['nullable', 'in:Elementary,Secondary,Vocational/Trade,College,Graduate Studies'],
            'educations.*.school_name' => ['nullable', 'string', 'max:255'],
            'educations.*.year_graduated' => ['nullable', 'integer', 'between:1901,2155'],
            'educations.*.year_from' => ['nullable', 'integer', 'between:1901,2155'],
            'educations.*.year_to' => ['nullable', 'integer', 'between:1901,2155'],
            'educations.*.course' => ['nullable', 'string', 'max:255'],
            'educations.*.units_earned' => ['nullable', 'string', 'max:255'],
            'educations.*.honors' => ['nullable', 'string', 'max:255'],

        ]);

        // Find the pending registration by the token
        $pending = PendingRegistration::where('registration_token', hash('sha256', $data['registration_token']))->first();
        if (!$pending or !$pending->verified_at or $pending->expires_at->isPast()) { return response()->json(['message' => 'Invalid or expired registration token.'], 422); }
        // If a user already has this email: return 422
        if (User::where('email', $pending->email)->exists()) {
            return response()->json(['message' => 'A user with this email already exists.'], 422);
        }

        $user = DB::transaction(function () use ($data, $pending) {
            // Create the user with the pending email and password
            $user = User::create([
                'name' => $data['first_name'] . ' ' . $data['surname'],
                'email' => $pending->email,
                'password' => $pending->password, // Check: is the pending password already hashed? Don't hash it twice
            ]);
            // Check: is the pending password already hashed? Don't hash it twice

            // Mark the email as verified
            if (!$user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
            // Leave role and is_active to the database defaults; never take them from the request


            // Create the PDS record through the user's relationship
           $pds = $user->pdsRecord()->create($data + ['terms_accepted_at' => now()]);
            // (fill ignores keys not in $fillable)



            // Save father, mother, and spouse (if sent), setting 'relation' yourself
            foreach (['father', 'mother'] as $relation) { $pds->familyMembers()->create(['relation' => $relation] + $data[$relation]); }

            if (!empty($data['spouse'])) { $pds->familyMembers()->create(['relation' => 'spouse'] + $data['spouse']); }

            // Save each child with relation 'child'

            foreach ($data['children'] ?? [] as $child) { $pds->familyMembers()->create(['relation' => 'child'] + $child); }

            // Save each education entry

            foreach ($data['educations'] ?? [] as $education) { $pds->educations()->create($education); }

            // Delete the pending registration so the token can't be reused

            $pending->delete();

            // Return the user
            return $user;

        });

        // Create a Sanctum token the same way your login method does
        $user->refresh(); $token = $user->createToken('web')->plainTextToken;

        // Return a message, the token and the user with status 201
        return response()->json(['message' => 'Registration successful.', 'token' => $token, 'role' => $user->role], 201);
    }
}