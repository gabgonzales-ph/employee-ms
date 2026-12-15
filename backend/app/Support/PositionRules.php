<?php

namespace App\Support;

use App\Models\PositionItem;
use App\Rules\NotNa;
use Closure;
use Illuminate\Validation\Rule;

// Rules for creating and editing a position item with its Position Description Form.
class PositionRules
{
    public const REQUIRED_TEXT = [
        'agency', 'bureau_office', 'division', 'workstation', 'immediate_supervisor_title', 'higher_supervisor_title',
    ];

    public const REQUIRED_LONG_TEXT = [
        'equipment_used', 'unit_function', 'job_summary', 'qs_education', 'qs_experience', 'qs_training', 'qs_eligibility',
    ];

    public const OPTIONAL_TEXT = [
        'present_approp_act', 'previous_approp_act', 'other_compensation', 'supervisor_name',
        'contact_others_specify', 'work_others_specify',
    ];

    public const CHOICES = [
        'contact_executive', 'contact_supervisors', 'contact_non_supervisors', 'contact_staff',
        'contact_public', 'contact_agencies', 'work_office', 'work_field',
    ];

    // Every column of position_description_forms that a request can send.
    public static function formFields(): array
    {
        return [
            'salary_grade', 'lgu_type', 'lgu_class', 'salary_authorized',
            ...self::REQUIRED_TEXT, ...self::REQUIRED_LONG_TEXT, ...self::OPTIONAL_TEXT, ...self::CHOICES,
        ];
    }

    // $item is null when creating, and the item being edited when updating.
    public static function make(?PositionItem $item = null): array
    {
        $supervised = ['integer', 'distinct', 'exists:position_items,id'];

        if ($item) {
            $supervised[] = Rule::notIn([$item->id]);   // an item cannot supervise itself
        }

        $rules = [
            'title' => ['required', 'string', 'max:255', new NotNa],
            'item_number' => ['required', 'string', 'max:255', new NotNa, Rule::unique('position_items')->ignore($item?->id)],
            'salary_grade' => ['required', 'string', 'max:255', new NotNa],
            'lgu_type' => ['required', 'in:Province,City,Municipality'],
            'lgu_class' => ['required', 'in:1st,2nd,3rd,4th,5th,6th,Special'],
            'salary_authorized' => ['required', 'numeric', 'min:0', 'max:9999999999'],

            'supervised_position_item_ids' => ['nullable', 'array'],
            'supervised_position_item_ids.*' => $supervised,

            'competencies' => ['required', 'array', self::hasCoreCompetency(...)],
            'competencies.*.type' => ['required', 'in:core,leadership'],
            'competencies.*.name' => ['required', 'string', 'max:255', new NotNa],
            'competencies.*.level' => ['required', 'string', 'max:255', new NotNa],

            'duties' => ['required', 'array', 'min:1', self::totalsOneHundred(...)],
            'duties.*.time_percentage' => ['required', 'numeric', 'gt:0', 'max:100', 'decimal:0,2'],
            'duties.*.description' => ['required', 'string', 'max:5000', new NotNa],
            'duties.*.competency_level' => ['required', 'string', 'max:255', new NotNa],
        ];

        foreach (self::REQUIRED_TEXT as $field) {
            $rules[$field] = ['required', 'string', 'max:255', new NotNa];
        }

        foreach (self::REQUIRED_LONG_TEXT as $field) {
            $rules[$field] = ['required', 'string', 'max:5000', new NotNa];
        }

        foreach (self::OPTIONAL_TEXT as $field) {
            $rules[$field] = ['nullable', 'string', 'max:255'];
        }

        foreach (self::CHOICES as $field) {
            $rules[$field] = ['nullable', 'in:Occasional,Frequent'];
        }

        return $rules;
    }

    private static function hasCoreCompetency(string $attribute, mixed $value, Closure $fail): void
    {
        if (! collect($value)->contains(fn ($row) => ($row['type'] ?? null) === 'core')) {
            $fail('Add at least one core competency.');
        }
    }

    // Compared in hundredths (whole numbers), so 33.33 + 33.33 + 33.34 is exactly 100.
    private static function totalsOneHundred(string $attribute, mixed $value, Closure $fail): void
    {
        $total = collect($value)->sum(function ($row) {
            $percentage = $row['time_percentage'] ?? 0;

            return is_numeric($percentage) ? (int) round($percentage * 100) : 0;
        });

        if ($total !== 10000) {
            $fail('The duty time percentages must total 100%.');
        }
    }
}
