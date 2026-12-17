<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PdsRecord;
use App\Services\PDS\PdsExportData;
use App\Services\PDS\PDSFillerService;
use App\Support\EmployeeArchive;
use App\Support\PdsCompleteness;
use App\Support\PdsPageSaver;
use App\Support\PdsRegistrar;
use App\Support\PdsRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Admin and Super Admin only (see routes/api.php).
class EmployeeController extends Controller
{
    // Only the columns a list row needs. This keeps the encrypted ID numbers out of the list.
    private const LIST_COLUMNS = [
        'id', 'user_id', 'surname', 'first_name', 'middle_name', 'name_extension',
        'status', 'verified_at', 'has_incomplete', 'archived_at', 'archive_reason',
    ];

    // GET /api/admin/employees?search=&status=&verified=&archived=&position_id=&page=
    public function index(Request $request): JsonResponse
    {
        // Archived records are hidden unless archived=1 is sent.
        // $request->boolean() is used: the text "false" would count as true.
        $query = $this->filtered($request, $request->boolean('archived'));

        return response()->json([
            // Stat card: non-archived employees, ignoring the filters.
            'total_employees' => PdsRecord::whereNull('archived_at')->count(),
            'employees' => $query->paginate(20),
        ]);
    }

    // GET /api/admin/archive?search=&status=&archive_reason=&page=: archived records (screen A9).
    public function archive(Request $request): JsonResponse
    {
        return response()->json([
            'total_archived' => PdsRecord::whereNotNull('archived_at')->count(),
            'employees' => $this->filtered($request, true)->paginate(20),
        ]);
    }

    // The list query shared by index() and archive().
    private function filtered(Request $request, bool $archived)
    {
        // Concept: Validation, "nullable" and "in" rules (Validation, Available Validation Rules)
        // Goal: reject unknown filter values with a 422 before they reach the query
        // Structure: $request->validate(['field' => ['nullable', 'in:a,b']])
        // Why: filters come from the URL, so they must be checked like any other input
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,retired,resigned'],
            'verified' => ['nullable', 'boolean'],
            'archived' => ['nullable', 'boolean'],
            'position_id' => ['nullable', 'integer'],
            'archive_reason' => ['nullable', 'in:retired,resigned,deleted'],
        ]);

        // Concept: Eager loading, "with" and nested relations (Eloquent: Relationships, "Eager Loading")
        // Goal: load each row's email and current position without one query per row
        // Structure: ->with(['relation:col,col', 'relation.nested'])
        // Why: avoids the N+1 query problem on a 20-row page
        $query = PdsRecord::query()
            ->select(self::LIST_COLUMNS)
            ->with(['user:id,email,is_active', 'currentAppointment.item.position'])
            ->orderBy('surname')
            ->orderBy('first_name');

        if ($archived) {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        if (isset($filters['archive_reason'])) {
            $query->where('archive_reason', $filters['archive_reason']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // verified=1 keeps verified accounts, verified=0 keeps unverified ones.
        if ($request->has('verified') && $request->input('verified') !== null && $request->input('verified') !== '') {
            if ($request->boolean('verified')) {
                $query->whereNotNull('verified_at');
            } else {
                $query->whereNull('verified_at');
            }
        }

        // Concept: Relationship existence queries, "whereHas" (Eloquent: Relationships, "Querying Relationship Existence")
        // Goal: keep only employees whose current item belongs to the chosen position
        // Structure: ->whereHas('a.b', fn ($q) => $q->where('column', $value))
        // Why: position_id lives on position_items, two relations away from pds_records
        if (isset($filters['position_id'])) {
            $query->whereHas('currentAppointment.item', fn ($i) => $i->where('position_id', $filters['position_id']));
        }

        // Search matches surname, first name, middle name, full name, or email.
        if ($search = $filters['search'] ?? null) {
            // Escape % and _ so they are searched as ordinary characters (same as PositionController).
            $like = '%' . addcslashes($search, '%_\\') . '%';

            // Concept: Grouped "where" clauses (Query Builder, "Logical Grouping")
            // Goal: OR the name checks together, then AND the group with the other filters
            // Structure: ->where(function ($q) { $q->where(...)->orWhere(...); })
            // Why: without the group, an OR would escape the archived and status filters
            $query->where(function ($q) use ($like) {
                $q->where('surname', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhereRaw("CONCAT(first_name, ' ', surname) like ?", [$like])
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $like));
            });
        }

        return $query;
    }

    // GET /api/admin/employees/{pds}: one full record, same shape as GET /api/pds plus account and position.
    public function show(PdsRecord $pds): JsonResponse
    {
        return response()->json($this->detail($pds));
    }

    // GET /api/admin/employees/{pds}/export: one employee's PDS as a PDF (8f).
    // Concept: Route model binding (Laravel routing docs); the {pds} id loads the PdsRecord, 404 if unknown.
    // Goal: same PDF as GET /api/pds/export, for any employee the admin picks. Works on archived
    //       records too (read only), and on unverified ones; empty fields stay blank.
    // Why: ems.md does not log PDS views or exports, so nothing is written to activity_logs.
    public function export(PdsRecord $pds, PDSFillerService $filler): Response
    {
        $pdf = $filler->generate(PdsExportData::make($pds));
        $name = Str::slug($pds->surname ?? '') ?: 'record';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PDS_{$name}.pdf\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }

    // POST /api/admin/employees: create an employee's account and PDS Page 1.
    // The email is verified first with the public POST /api/signup and POST /api/verify-email
    // (the employee types their own password; the code goes to the employee's email).
    // The admin then sends the registration_token here with the Page 1 fields and terms_accepted.
    // No login token is returned: the admin stays logged in as the admin.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(PdsRules::registration());

        $pending = PdsRegistrar::claim($data['registration_token']);

        $user = PdsRegistrar::create($pending, $data, $request->user()->id);

        return response()->json($this->detail($user->pdsRecord), 201);
    }

    // PUT /api/admin/employees/{pds}/page/{page}: save Page 1 to 4 of an employee's PDS.
    // A partly encoded PDS can be saved; the account stays unverified until all four pages pass.
    public function savePage(Request $request, PdsRecord $pds, int $page): JsonResponse
    {
        $this->ensureNotArchived($pds);

        $data = $request->validate(PdsPageSaver::rules($page));

        $status = PdsPageSaver::save($pds, $page, $data, $request->user()->id);

        return response()->json(['message' => "Page {$page} saved."] + $status);
    }

    // PATCH /api/admin/employees/{pds}: change the account email, or set the status to retired or resigned.
    //   email_registration_token: a verified sign-up for the NEW email, made with the public
    //   POST /api/signup and POST /api/verify-email (the 6-digit code goes to the new address;
    //   its password is discarded, only the verified email is used). A plain "email" field is refused.
    //   status: retired or resigned. Both archive the record (see EmployeeArchive).
    // Both fields are optional, but at least one is needed.
    public function update(Request $request, PdsRecord $pds): JsonResponse
    {
        $this->ensureNotArchived($pds);

        // Concept: Validation, "prohibited" rule (Validation, Available Validation Rules)
        // Goal: refuse a raw email, so an address can never be changed without the 6-digit code
        // Structure: 'field' => ['prohibited']
        // Why: the old version accepted any email; the rules say every email must be verified
        $data = $request->validate([
            'email' => ['prohibited'],
            'email_registration_token' => ['sometimes', 'required', 'string'],
            'status' => ['sometimes', 'required', 'in:retired,resigned'],
        ], [
            'email.prohibited' => 'Verify the new email first, then send its email_registration_token.',
        ]);

        if ($data === []) {
            return response()->json(['message' => 'Send an email_registration_token or a status to update.'], 422);
        }

        // Claim the verified sign-up before the transaction: a bad token stops with a 422 and nothing changes.
        // claim() also refuses an address that another account already uses.
        $pending = isset($data['email_registration_token'])
            ? PdsRegistrar::claim($data['email_registration_token'])
            : null;

        DB::transaction(function () use ($request, $pds, $data, $pending) {
            $actorId = $request->user()->id;

            if ($pending) {
                $old = $pds->user->email;
                $pds->user->forceFill(['email' => $pending->email, 'email_verified_at' => now()])->save();
                $pending->delete();     // the token cannot be reused

                ActivityLog::record(
                    $actorId, 'employee.email_changed', 'pds_record', $pds->id, $pds->user_id,
                    ['email' => $old], ['email' => $pending->email],
                );
            }

            if (isset($data['status'])) {
                EmployeeArchive::archive($actorId, $pds->id, $data['status']);
            }
        });

        return response()->json($this->detail($pds->fresh()));
    }

    // DELETE /api/admin/employees/{pds}: "delete" archives the record and deactivates the account.
    public function destroy(Request $request, PdsRecord $pds): JsonResponse
    {
        EmployeeArchive::archive($request->user()->id, $pds->id, 'deleted');

        return response()->json(['message' => 'Record deleted. It is kept in the archive.']);
    }

    // POST /api/admin/employees/{pds}/restore: bring an archived record back.
    public function restore(Request $request, PdsRecord $pds): JsonResponse
    {
        EmployeeArchive::restore($request->user()->id, $pds->id);

        return response()->json($this->detail($pds->fresh()));
    }

    // The full record with its account, current position and verification status.
    private function detail(PdsRecord $pds): array
    {
        $pds->load([
            'user:id,email,is_active',
            'familyMembers', 'educations', 'eligibilities', 'workExperiences',
            'trainings', 'voluntaryWorks', 'otherInformation', 'characterReferences',
            'declaration',
            'currentAppointment.item.position',
        ]);

        return [
            'pds' => $pds,
            // Read only: { verified, has_incomplete, missing }
            'status' => PdsCompleteness::status($pds),
        ];
    }

    // Archived records are read only until they are restored.
    private function ensureNotArchived(PdsRecord $pds): void
    {
        if ($pds->archived_at !== null) {
            abort(response()->json(['message' => 'This record is archived. Restore it first.'], 409));
        }
    }
}
