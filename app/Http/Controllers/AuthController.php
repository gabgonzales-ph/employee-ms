<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\PendingRegistration;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login (Request $request) {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password) || !$user->is_active) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'role' => $user->role,
        ]);
    }

    public function me(Request $request) {
        return response()->json($request->user()->only('id', 'email', 'role'));
    }

    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    public function signup(Request $request) {
        $data = $request->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $code = (string) random_int(100000, 999999); // Generate a 6-digit code

        PendingRegistration::updateOrCreate(
            ['email' => $data['email']],
            [
                'password' => $data['password'],
                'code' => $code,
                'expires_at' => now()->addMinutes(10),
                'attempts' => 0,
                'verified_at' => null,
                'registration_token' => null
            ]
        );

        Mail::raw("Your verification code is: $code. It expires in 10 minutes.", function ($message) use ($data) {
            $message->to($data['email'])
                    ->subject('Email Verification Code');
        });

        return response()->json(['message' => 'Verification code sent to your email. Please check your inbox.'], 200);
    }

    public function verifyEmail(Request $request) {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $pending = PendingRegistration::where('email', $data['email'])->first();

        if (!$pending || $pending->verified_at || $pending->expires_at->isPast() || $pending->attempts >= 5 ) {
            return response()->json(['message' => 'Invalid or code expired'], 422);
        }

        if (!Hash::check($data['code'], $pending->code)) {
            $pending->increment('attempts');
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        $token = Str::random(64);

                // Mark as verified
        $pending->update([
            'verified_at' => now(),
            'registration_token' => hash('sha256', $token),
            'expires_at' => now()->addDay()
        ]);

    return response()->json(['registration_token' => $token]);
    }
}
