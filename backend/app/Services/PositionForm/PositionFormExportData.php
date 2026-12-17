<?php

namespace App\Services\PositionForm;

use App\Models\PositionItem;
use Illuminate\Support\Facades\Log;

// Turns a PositionItem (with its Position Description Form) into the array PositionFormFillerService prints.
//
// Blank rule: every printed value that is empty prints "N/A", required or not.
// Left blank on purpose: the check boxes of items 17 and 18 when no answer was chosen, and all of item 23
// (employee and supervisor name, date and signature are written by hand on the printed copy).
// A required field that prints as N/A means old or edited data is incomplete; it is written to the Laravel log.
class PositionFormExportData
{
    private const NA = 'N/A';

    // Fields the form requires (see "Position Description Form Fields" in ems.md).
    private const REQUIRED = [
        'salary_grade', 'lgu_type', 'lgu_class', 'agency', 'bureau_office', 'division', 'workstation',
        'salary_authorized', 'immediate_supervisor_title', 'higher_supervisor_title', 'equipment_used',
        'unit_function', 'job_summary', 'qs_education', 'qs_experience', 'qs_training', 'qs_eligibility',
    ];

    public static function make(PositionItem $item): array
    {
        $item->loadMissing([
            'position',
            'form.supervisedPositions.item.position',
            'form.competencies',
            'form.duties',
        ]);

        $form = $item->form;
        $missing = [];

        // Prints N/A for an empty value and remembers a required one for the log.
        $text = function (string $field, mixed $value) use (&$missing): string {
            $value = trim((string) ($value ?? ''));
            if ($value !== '') return $value;
            if (in_array($field, self::REQUIRED, true)) $missing[] = $field;
            return self::NA;
        };

        $data = [
            'title'       => $text('title', $item->position->title),
            'item_number' => $text('item_number', $item->item_number),
        ];

        foreach (['salary_grade', 'lgu_type', 'lgu_class', 'agency', 'bureau_office', 'division', 'workstation',
                  'present_approp_act', 'previous_approp_act', 'other_compensation',
                  'immediate_supervisor_title', 'higher_supervisor_title', 'equipment_used', 'unit_function',
                  'job_summary', 'qs_education', 'qs_experience', 'qs_training', 'qs_eligibility',
                  'contact_others_specify', 'work_others_specify'] as $field) {
            $data[$field] = $text($field, $form?->{$field});
        }

        // The lgu type and class are matched to check boxes, so keep the raw value (or '' when empty).
        $data['lgu_type'] = (string) ($form?->lgu_type ?? '');
        $data['lgu_class'] = (string) ($form?->lgu_class ?? '');
        if ($data['lgu_type'] === '') $missing[] = 'lgu_type';
        if ($data['lgu_class'] === '') $missing[] = 'lgu_class';

        $data['salary_authorized'] = $form?->salary_authorized !== null
            ? number_format((float) $form->salary_authorized, 2)
            : $text('salary_authorized', null);

        // 17 and 18: Occasional / Frequent, or null when neither box is ticked.
        foreach (['contact_executive', 'contact_supervisors', 'contact_non_supervisors', 'contact_staff',
                  'contact_public', 'contact_agencies', 'work_office', 'work_field'] as $field) {
            $data[$field] = $form?->{$field};
        }

        // 15: the supervised items, ordered by item number.
        $data['supervised'] = $form
            ? $form->supervisedPositions
                ->map(fn ($s) => ['title' => $s->item->position->title, 'item' => $s->item->item_number])
                ->sortBy('item')->values()->all()
            : [];

        // 21e and 21f: [name, level]
        foreach (['core', 'leadership'] as $type) {
            $data[$type] = $form
                ? $form->competencies->where('type', $type)->map(fn ($c) => [$c->name, $c->level])->values()->all()
                : [];
        }

        // 22: [percentage, duty, competency level]
        $data['duties'] = $form
            ? $form->duties->map(fn ($d) => [
                rtrim(rtrim(number_format((float) $d->time_percentage, 2, '.', ''), '0'), '.') . '%',
                $d->description,
                $d->competency_level,
            ])->values()->all()
            : [];
        if (! $data['core']) $missing[] = 'core competencies';
        if (! $data['duties']) $missing[] = 'duties';

        if ($missing) {
            Log::warning('Position Description Form exported with N/A in required fields.', [
                'item_number' => $item->item_number,
                'fields' => array_values(array_unique($missing)),
            ]);
        }

        return self::encode($data);
    }

    // FPDF cannot read UTF-8: without this, "ñ" in a name prints as two wrong characters.
    private static function encode(array $data): array
    {
        array_walk_recursive($data, function (&$value) {
            if (is_string($value)) {
                $value = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);
            }
        });

        return $data;
    }
}
