<?php

namespace App\Http\Controllers;

use App\Support\PdsRegistrar;
use App\Support\PdsRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    // POST /api/register: turns a verified sign-up into an account with PDS Page 1.
    // The steps live in PdsRegistrar, shared with the admin's account creation.
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate(PdsRules::registration());

        // Stops with a 422 for an invalid, expired or reused token, or an email already in use.
        $pending = PdsRegistrar::claim($data['registration_token']);

        $user = PdsRegistrar::create($pending, $data);

        // Create a Sanctum token the same way login does.
        $user->refresh();
        $token = $user->createToken('web')->plainTextToken;

        return response()->json(['message' => 'Registration successful.', 'token' => $token, 'role' => $user->role], 201);
    }
}
