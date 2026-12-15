<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\PdsRecord;
use Illuminate\Support\Facades\DB;

// Concept: Static methods (PHP manual, Classes and Objects > Static Keyword)
// Goal: archive and restore an employee record in one place
// Structure: EmployeeArchive::archive($actorId, $pdsId, 'retired'|'resigned'|'deleted'), ::restore($actorId, $pdsId)
// Why: retiring, resigning and deleting do the same things (archive, deactivate, vacate),
//      and a record that is half archived would break the rules in ems.md
class EmployeeArchive
{
    public static function archive(int $actorId, int $pdsId, string $reason): void
    {
        DB::transaction(function () use ($actorId, $pdsId, $reason) {
            // Lock the record, so two admins cannot archive or appoint it at the same moment.
            $pds = PdsRecord::with('user')->lockForUpdate()->findOrFail($pdsId);

            if ($pds->archived_at !== null) {
                abort(response()->json(['message' => 'This record is already archived.'], 409));
            }

            $oldStatus = $pds->status;

            // Retired and Resigned set the status; Delete keeps it and sets deleted_at.
            // These columns are set by the server only, so forceFill is used.
            $pds->forceFill([
                'archived_at' => now(),
                'archive_reason' => $reason,
                'status' => $reason === 'deleted' ? $oldStatus : $reason,
                'deleted_at' => $reason === 'deleted' ? now() : null,
            ])->save();

            // The account is deactivated and signed out everywhere.
            $pds->user->forceFill(['is_active' => false])->save();
            $pds->user->tokens()->delete();

            // Archiving vacates the position item. The appointment row stays as history.
            $current = Appointment::with('item.position')
                ->where('pds_record_id', $pds->id)
                ->where('is_current', true)
                ->lockForUpdate()
                ->first();

            if ($current) {
                $current->update(['is_current' => false]);

                ActivityLog::record(
                    $actorId, 'appointment.removed', 'appointment', $current->id, $pds->user_id,
                    ['item_number' => $current->item->item_number, 'title' => $current->item->position->title],
                    null,
                );
            }

            ActivityLog::record(
                $actorId, 'employee.archived', 'pds_record', $pds->id, $pds->user_id,
                ['status' => $oldStatus, 'archived' => false],
                ['status' => $pds->status, 'archived' => true, 'archive_reason' => $reason],
            );
        });
    }

    // Brings an archived record back. A record that is not archived always has the status
    // "active" (Retired and Resigned records are archived), so "previous status" is "active".
    // The old appointment is not restored.
    public static function restore(int $actorId, int $pdsId): void
    {
        DB::transaction(function () use ($actorId, $pdsId) {
            $pds = PdsRecord::with('user')->lockForUpdate()->findOrFail($pdsId);

            if ($pds->archived_at === null) {
                abort(response()->json(['message' => 'This record is not archived.'], 409));
            }

            $oldReason = $pds->archive_reason;

            $pds->forceFill([
                'archived_at' => null,
                'archive_reason' => null,
                'deleted_at' => null,
                'status' => 'active',
            ])->save();

            $pds->user->forceFill(['is_active' => true])->save();

            ActivityLog::record(
                $actorId, 'employee.restored', 'pds_record', $pds->id, $pds->user_id,
                ['archived' => true, 'archive_reason' => $oldReason],
                ['status' => 'active', 'archived' => false],
            );
        });
    }
}
