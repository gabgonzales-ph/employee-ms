<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\PdsRecord;
use App\Models\PositionItem;
use App\Services\PositionForm\PositionFormExportData;
use App\Services\PositionForm\PositionFormFillerService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AppointmentController extends Controller
{
    private const LOAD = ['item.position', 'pdsRecord:id,user_id,surname,first_name,middle_name,name_extension'];

    // GET /api/admin/appointments?pds_record_id=&position_item_id=&current=1: history, newest first.
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'pds_record_id' => ['nullable', 'integer'],
            'position_item_id' => ['nullable', 'integer'],
            'current' => ['nullable', 'boolean'],
        ]);

        $query = Appointment::with(self::LOAD)->latest('id');

        foreach (['pds_record_id', 'position_item_id'] as $column) {
            if (isset($filters[$column])) $query->where($column, $filters[$column]);
        }

        if (isset($filters['current'])) $query->where('is_current', $filters['current']);

        return response()->json($query->paginate(20));
    }

    // POST /api/admin/appointments: appoint a verified employee to a vacant item, or move them.
    // A move needs confirm_move = true, because the old item becomes vacant.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pds_record_id' => ['required', 'integer', 'exists:pds_records,id'],
            'position_item_id' => ['required', 'integer', 'exists:position_items,id'],
            'confirm_move' => ['sometimes', 'boolean'],
        ]);

        try {
            [$appointment, $oldItem] = DB::transaction(function () use ($request, $data) {
                // Lock both rows, so two admins cannot take the same employee or item at once.
                $pds = PdsRecord::with('user')->lockForUpdate()->findOrFail($data['pds_record_id']);
                $item = PositionItem::with('position')->lockForUpdate()->findOrFail($data['position_item_id']);

                if ($pds->verified_at === null) {
                    abort(response()->json(['message' => 'Only verified employees can be appointed.'], 422));
                }

                if ($pds->archived_at !== null || ! $pds->user->is_active) {
                    abort(response()->json(['message' => 'This employee is archived or inactive.'], 422));
                }

                $current = Appointment::with('item.position')->where('pds_record_id', $pds->id)->where('is_current', true)->first();

                if ($current && $current->position_item_id === $item->id) {
                    abort(response()->json(['message' => 'The employee already holds this item.'], 422));
                }

                if (Appointment::where('position_item_id', $item->id)->where('is_current', true)->exists()) {
                    abort(response()->json(['message' => 'This item already has a holder.'], 409));
                }

                if ($current && ! ($data['confirm_move'] ?? false)) {
                    abort(response()->json([
                        'message' => 'The employee already holds a position. Confirm to move them.',
                        'requires_confirmation' => true,
                        'current_item' => ['id' => $current->item->id, 'item_number' => $current->item->item_number, 'title' => $current->item->position->title],
                    ], 409));
                }

                // The old appointment ends; its row stays as history.
                $current?->update(['is_current' => false]);

                $appointment = Appointment::create([
                    'pds_record_id' => $pds->id,
                    'position_item_id' => $item->id,
                    'is_current' => true,
                ]);

                ActivityLog::record(
                    $request->user()->id,
                    $current ? 'appointment.moved' : 'appointment.created',
                    'appointment',
                    $appointment->id,
                    $pds->user_id,
                    $current ? $this->describe($current->item) : null,
                    $this->describe($item),
                );

                return [$appointment->load(self::LOAD), $current?->item];
            });
        } catch (UniqueConstraintViolationException) {
            // The database rules caught a race between two requests.
            return response()->json(['message' => 'This employee or item was just assigned. Reload and try again.'], 409);
        }

        $this->notify($appointment, $oldItem ? 'moved' : 'appointed', $oldItem);

        return response()->json($appointment, 201);
    }

    // DELETE /api/admin/appointments/{appointment}: remove the current appointment. History is kept.
    public function destroy(Request $request, Appointment $appointment): JsonResponse
    {
        DB::transaction(function () use ($request, &$appointment) {
            $appointment = Appointment::with(self::LOAD)->lockForUpdate()->findOrFail($appointment->id);

            if (! $appointment->is_current) {
                abort(response()->json(['message' => 'This appointment has already ended.'], 409));
            }

            $appointment->update(['is_current' => false]);

            ActivityLog::record(
                $request->user()->id,
                'appointment.removed',
                'appointment',
                $appointment->id,
                $appointment->pdsRecord->user_id,
                $this->describe($appointment->item),
                null,
            );
        });

        $this->notify($appointment, 'removed');

        return response()->json(['message' => 'Position removed.']);
    }

    // GET /api/appointment: the logged-in employee's current position and its description form.
    public function mine(Request $request): JsonResponse
    {
        $pds = $request->user()->pdsRecord;

        if (! $pds) {
            return response()->json(['message' => 'No record existing.'], 404);
        }

        $appointment = Appointment::where('pds_record_id', $pds->id)->where('is_current', true)
            ->with(['item.position', 'item.form.supervisedPositions.item.position', 'item.form.competencies', 'item.form.duties'])
            ->first();

        return response()->json(['appointment' => $appointment]);   // null when no position
    }

    // GET /api/appointment/export: the Position Description Form of the logged-in employee's
    // current position, as a PDF. Only the employee's own form; 404 when there is no position.
    public function exportMine(Request $request, PositionFormFillerService $filler): Response|JsonResponse
    {
        $pds = $request->user()->pdsRecord;

        if (! $pds) {
            return response()->json(['message' => 'No record existing.'], 404);
        }

        $appointment = Appointment::where('pds_record_id', $pds->id)->where('is_current', true)->with('item')->first();

        if (! $appointment || ! $appointment->item->form()->exists()) {
            return response()->json(['message' => 'No appointed position.'], 404);
        }

        $pdf = $filler->generate(PositionFormExportData::make($appointment->item));
        $name = Str::slug($appointment->item->item_number) ?: 'position';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PDF_{$name}.pdf\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function describe(PositionItem $item): array
    {
        return ['item_number' => $item->item_number, 'title' => $item->position->title];
    }

    // Email the employee. A mail failure must not undo the appointment, so it is only reported.
    private function notify(Appointment $appointment, string $event, ?PositionItem $oldItem = null): void
    {
        $item = $appointment->item;
        $pds = $appointment->pdsRecord;
        $label = "{$item->position->title} (item {$item->item_number})";

        $body = match ($event) {
            'appointed' => "You have been appointed to {$label}.",
            'moved' => "You have been moved from {$oldItem->position->title} (item {$oldItem->item_number}) to {$label}.",
            'removed' => "You have been removed from {$label}.",
        };

        try {
            $user = \App\Models\User::find($pds->user_id);

            Mail::raw("Hello {$pds->first_name},\n\n{$body}\n\nCity Government of San Pablo", function ($mail) use ($user, $event) {
                $mail->to($user->email)->subject($event === 'removed' ? 'Position removed' : 'Position appointment');
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
