<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\PdsRegistrar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Super Admin only (see routes/api.php: prefix super-admin, middleware role:super_admin).
//
// Lists every account (User, Admin, Super Admin) and manages Admin and Super Admin accounts:
// create, edit, deactivate, reactivate. Accounts are never deleted.
// User (employee) accounts are managed on the Employees screens (archive and restore), so
// this controller refuses to edit, deactivate or reactivate them.
// Admin and Super Admin accounts have no PDS.
class UserManagementController extends Controller
{
    private const ADMIN_ROLES = ['admin', 'super_admin'];

    private const COLUMNS = ['id', 'name', 'email', 'role', 'is_active', 'created_by', 'created_at'];

    // GET /api/super-admin/users?search=&role=&status=active|inactive&page=
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'in:user,admin,super_admin'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $query = User::query()->select(self::COLUMNS)->with('creator:id,email')->orderBy('id');

        if ($search = $filters['search'] ?? null) {
            // Escape % and _ so they are searched as ordinary characters.
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('email', 'like', $like)->orWhere('name', 'like', $like));
        }

        if ($role = $filters['role'] ?? null) {
            $query->where('role', $role);
        }

        match ($filters['status'] ?? null) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        return response()->json([
            'total_accounts' => User::count(),      // stat card: all accounts, ignoring filters
            'users' => $query->paginate(20),
        ]);
    }

    // GET /api/super-admin/users/{user}
    public function show(User $user): JsonResponse
    {
        return response()->json($this->detail($user));
    }

    // POST /api/super-admin/users: create an Admin or Super Admin account.
    // The email is verified first with the public POST /api/signup (the Super Admin types the
    // new account's password there) and POST /api/verify-email (6-digit code sent to that email).
    // The registration_token from verify-email is sent here with the role.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'registration_token' => ['required', 'string'],
            'role' => ['required', Rule::in(self::ADMIN_ROLES)],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $pending = PdsRegistrar::claim($data['registration_token']);

        $user = DB::transaction(function () use ($request, $pending, $data) {
            $user = new User([
                'name' => $data['name'] ?? null,
                'email' => $pending->email,
                'password' => $pending->password,   // already hashed; the "hashed" cast does not hash it twice
            ]);

            // role, is_active and created_by are set by the server, never taken from mass assignment.
            $user->forceFill([
                'role' => $data['role'],
                'is_active' => true,
                'created_by' => $request->user()->id,
                'email_verified_at' => now(),
            ])->save();

            ActivityLog::record(
                $request->user()->id, 'user.created', 'user', $user->id, $user->id, null,
                ['email' => $user->email, 'role' => $user->role],
            );

            $pending->delete();     // the registration token cannot be reused

            return $user;
        });

        return response()->json($this->detail($user), 201);
    }

    // PATCH /api/super-admin/users/{user}: edit an Admin or Super Admin account. Every field is optional.
    //   name, role (admin or super_admin), password and password_confirmation,
    //   email_registration_token (a verified sign-up for the NEW email, made with signup and verify-email;
    //   its password is discarded, only the verified email is used)
    // A Super Admin cannot change their own role. A password change signs the account out everywhere.
    public function update(Request $request, User $user): JsonResponse
    {
        if ($refusal = $this->ensureAdminAccount($user)) return $refusal;

        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['sometimes', 'required', Rule::in(self::ADMIN_ROLES)],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
            'email_registration_token' => ['sometimes', 'required', 'string'],
        ]);

        if ($data === []) {
            return response()->json(['message' => 'Send a name, role, password or email_registration_token to update.'], 422);
        }

        if (isset($data['role']) && $data['role'] !== $user->role && $user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot change your own role.'], 422);
        }

        $pending = isset($data['email_registration_token']) ? PdsRegistrar::claim($data['email_registration_token']) : null;

        DB::transaction(function () use ($request, $user, $data, $pending) {
            $old = [];
            $new = [];

            foreach (['name', 'role'] as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== $user->{$field}) {
                    $old[$field] = $user->{$field};
                    $new[$field] = $data[$field];
                    $user->{$field} = $data[$field];
                }
            }

            if ($pending) {
                $old['email'] = $user->email;
                $new['email'] = $pending->email;
                $user->email = $pending->email;
                $pending->delete();
            }

            if (isset($data['password'])) {
                $user->password = $data['password'];       // hashed by the model cast
                $new['password_changed'] = true;            // the password itself is never logged
            }

            $user->save();

            if (isset($data['password'])) {
                $user->tokens()->delete();
            }

            if ($new) {
                ActivityLog::record($request->user()->id, 'user.updated', 'user', $user->id, $user->id, $old ?: null, $new);
            }
        });

        return response()->json($this->detail($user->fresh()));
    }

    // POST /api/super-admin/users/{user}/deactivate
    // The account keeps its row and its logs, and its tokens are revoked. You cannot deactivate yourself.
    public function deactivate(Request $request, User $user): JsonResponse
    {
        if ($refusal = $this->ensureAdminAccount($user)) return $refusal;

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'This account is already deactivated.'], 409);
        }

        DB::transaction(function () use ($request, $user) {
            $user->forceFill(['is_active' => false])->save();
            $user->tokens()->delete();

            ActivityLog::record($request->user()->id, 'user.deactivated', 'user', $user->id, $user->id, ['is_active' => true], ['is_active' => false]);
        });

        return response()->json($this->detail($user->fresh()));
    }

    // POST /api/super-admin/users/{user}/reactivate
    public function reactivate(Request $request, User $user): JsonResponse
    {
        if ($refusal = $this->ensureAdminAccount($user)) return $refusal;

        if ($user->is_active) {
            return response()->json(['message' => 'This account is already active.'], 409);
        }

        DB::transaction(function () use ($request, $user) {
            $user->forceFill(['is_active' => true])->save();

            ActivityLog::record($request->user()->id, 'user.reactivated', 'user', $user->id, $user->id, ['is_active' => false], ['is_active' => true]);
        });

        return response()->json($this->detail($user->fresh()));
    }

    // User (employee) accounts are not edited here: their status follows the PDS archive.
    private function ensureAdminAccount(User $user): ?JsonResponse
    {
        if (in_array($user->role, self::ADMIN_ROLES, true)) return null;

        return response()->json([
            'message' => 'User accounts are managed on the Employees screens (archive and restore).',
        ], 422);
    }

    private function detail(User $user): array
    {
        $user->loadMissing('creator:id,email');

        return $user->only(self::COLUMNS) + ['creator' => $user->creator?->only(['id', 'email'])];
    }
}
