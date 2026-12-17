<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Position;
use App\Models\PositionItem;
use App\Models\SupervisedPosition;
use App\Services\PositionForm\PositionFormExportData;
use App\Services\PositionForm\PositionFormFillerService;
use App\Support\PositionRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Admin and Super Admin only (see routes/api.php).
class PositionController extends Controller
{
    // GET /api/admin/positions?search=&status=vacant|filled&page=
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:vacant,filled'],
        ]);

        $query = PositionItem::query()
            ->with(['position', 'currentAppointment.pdsRecord:id,surname,first_name,middle_name,name_extension'])
            ->orderBy('item_number');

        if ($search = $filters['search'] ?? null) {
            // Escape % and _ so they are searched as ordinary characters.
            $like = '%' . addcslashes($search, '%_\\') . '%';

            $query->where(function ($q) use ($like) {
                $q->where('item_number', 'like', $like)
                    ->orWhereHas('position', fn ($p) => $p->where('title', 'like', $like));
            });
        }

        match ($filters['status'] ?? null) {
            'vacant' => $query->doesntHave('currentAppointment'),
            'filled' => $query->has('currentAppointment'),
            default => null,
        };

        return response()->json([
            'total_positions' => PositionItem::count(),     // stat card: all items, ignoring filters
            'items' => $query->paginate(20),
        ]);
    }

    // GET /api/admin/positions/{positionItem}
    public function show(PositionItem $positionItem): JsonResponse
    {
        return response()->json($this->detail($positionItem));
    }

    // GET /api/admin/positions/{positionItem}/export: the item's Position Description Form as a PDF.
    // Works for vacant and filled items. Exports are not logged.
    public function export(PositionItem $positionItem, PositionFormFillerService $filler): Response|JsonResponse
    {
        if (! $positionItem->form()->exists()) {
            return response()->json(['message' => 'This position item has no Position Description Form.'], 404);
        }

        $pdf = $filler->generate(PositionFormExportData::make($positionItem));
        $name = Str::slug($positionItem->item_number) ?: 'position';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"PDF_{$name}.pdf\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }

    // POST /api/admin/positions
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(PositionRules::make());

        // The item and its form are created together, or not at all.
        $item = DB::transaction(function () use ($request, $data) {
            $position = Position::firstOrCreate(['title' => $data['title']]);
            $item = $position->items()->create(['item_number' => $data['item_number']]);

            $this->saveForm($item, $data);
            $this->log($request, 'position.created', $item->id, null, $this->snapshot($item));

            return $item;
        });

        return response()->json($this->detail($item), 201);
    }

    // PUT /api/admin/positions/{positionItem}: replaces the whole form.
    public function update(Request $request, PositionItem $positionItem): JsonResponse
    {
        $data = $request->validate(PositionRules::make($positionItem));

        DB::transaction(function () use ($request, $positionItem, $data) {
            $before = $this->snapshot($positionItem);
            $oldPosition = $positionItem->position;

            $position = Position::firstOrCreate(['title' => $data['title']]);
            $positionItem->update(['position_id' => $position->id, 'item_number' => $data['item_number']]);
            $this->saveForm($positionItem, $data);

            $this->deleteIfUnused($oldPosition);

            $after = $this->snapshot($positionItem);

            if ($before !== $after) {
                $this->log($request, 'position.updated', $positionItem->id, $before, $after);
            }
        });

        return response()->json($this->detail($positionItem));
    }

    // DELETE /api/admin/positions/{positionItem}: only if never appointed.
    public function destroy(Request $request, PositionItem $positionItem): JsonResponse
    {
        if ($positionItem->appointments()->exists()) {
            return response()->json(['message' => 'This item has appointment history and cannot be deleted.'], 409);
        }

        if (SupervisedPosition::where('position_item_id', $positionItem->id)->exists()) {
            return response()->json(['message' => 'This item is listed as supervised on another form. Remove it there first.'], 409);
        }

        DB::transaction(function () use ($request, $positionItem) {
            $before = $this->snapshot($positionItem);
            $position = $positionItem->position;
            $id = $positionItem->id;

            $positionItem->delete();                        // the form and its rows cascade
            $this->deleteIfUnused($position);
            $this->log($request, 'position.deleted', $id, $before, null);
        });

        return response()->json(['message' => 'Position item deleted.']);
    }

    private function saveForm(PositionItem $item, array $data): void
    {
        // Optional fields left out of the request become null.
        $fields = array_merge(
            array_fill_keys(PositionRules::formFields(), null),
            Arr::only($data, PositionRules::formFields()),
        );

        $form = $item->form()->updateOrCreate([], $fields);

        // The child lists are replaced, the same way the PDS pages are saved.
        $form->supervisedPositions()->delete();
        foreach ($data['supervised_position_item_ids'] ?? [] as $id) {
            $form->supervisedPositions()->create(['position_item_id' => $id]);
        }

        $form->competencies()->delete();
        foreach ($data['competencies'] as $competency) {
            $form->competencies()->create($competency);
        }

        $form->duties()->delete();
        foreach ($data['duties'] as $duty) {
            $form->duties()->create($duty);
        }
    }

    private function deleteIfUnused(Position $position): void
    {
        if (! $position->items()->exists()) {
            $position->delete();
        }
    }

    private function detail(PositionItem $item): PositionItem
    {
        return $item->load([
            'position',
            'currentAppointment.pdsRecord:id,surname,first_name,middle_name,name_extension',
            'form.supervisedPositions.item.position',
            'form.competencies',
            'form.duties',
        ]);
    }

    // What the activity log stores: the values only, without ids and timestamps.
    private function snapshot(PositionItem $item): array
    {
        $item->load(['position', 'form.supervisedPositions', 'form.competencies', 'form.duties']);
        $form = $item->form;

        return [
            'title' => $item->position->title,
            'item_number' => $item->item_number,
            'form' => Arr::only($form->attributesToArray(), PositionRules::formFields()),
            'supervised_position_item_ids' => $form->supervisedPositions->pluck('position_item_id')->sort()->values()->all(),
            'competencies' => $form->competencies->map->only(['type', 'name', 'level'])->all(),
            'duties' => $form->duties->map->only(['time_percentage', 'description', 'competency_level'])->all(),
        ];
    }

    private function log(Request $request, string $action, int $itemId, ?array $old, ?array $new): void
    {
        ActivityLog::record($request->user()->id, $action, 'position_item', $itemId, null, $old, $new);
    }
}
