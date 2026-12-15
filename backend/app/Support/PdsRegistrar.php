<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\PendingRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// Concept: Static methods (PHP manual, Classes and Objects > Static Keyword)
// Goal: turn a verified sign-up into a User account with PDS Page 1
// Structure: PdsRegistrar::claim($token) then PdsRegistrar::create($pending, $data, $actorId)
// Why: self-registration (RegistrationController) and admin account creation
//      (EmployeeController) follow the same steps, so they share this code
class PdsRegistrar
{
    // Finds the verified sign-up for a registration token, or stops with a 422.
    // The token is single-use: create() deletes the pending row.
    public static function claim(string $token): PendingRegistration
    {
        $pending = PendingRegistration::where('registration_token', hash('sha256', $token))->first();

        if (! $pending || ! $pending->verified_at || $pending->expires_at->isPast()) {
            abort(response()->json(['message' => 'Invalid or expired registration token.'], 422));
        }

        if (User::where('email', $pending->email)->exists()) {
            abort(response()->json(['message' => 'A user with this email already exists.'], 422));
        }

        return $pending;
    }

    // Creates the user, the PDS Page 1 rows and (for an admin) the log, all in one transaction.
    // $actorId is null for self-registration, which is not logged (as before).
    public static function create(PendingRegistration $pending, array $data, ?int $actorId = null): User
    {
        return DB::transaction(function () use ($pending, $data, $actorId) {
            $user = User::create([
                'name' => $data['first_name'] . ' ' . $data['surname'],
                'email' => $pending->email,
                'password' => $pending->password, // already hashed; the "hashed" cast does not hash it twice
            ]);

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            // role and is_active keep the database defaults; they are never taken from the request.
            $pds = $user->pdsRecord()->create($data + ['terms_accepted_at' => now()]);

            foreach (['father', 'mother'] as $relation) {
                $pds->familyMembers()->create(['relation' => $relation] + $data[$relation]);
            }

            if (! empty($data['spouse'])) {
                $pds->familyMembers()->create(['relation' => 'spouse'] + $data['spouse']);
            }

            foreach ($data['children'] ?? [] as $child) {
                $pds->familyMembers()->create(['relation' => 'child'] + $child);
            }

            foreach ($data['educations'] ?? [] as $education) {
                $pds->educations()->create($education);
            }

            if ($actorId !== null) {
                ActivityLog::record($actorId, 'employee.created', 'pds_record', $pds->id, $user->id, null, ['email' => $user->email]);
            }

            // Delete the pending sign-up so the token cannot be reused.
            $pending->delete();

            return $user;
        });
    }
}
