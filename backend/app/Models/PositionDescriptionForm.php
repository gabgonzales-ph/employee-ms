<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['position_item_id', 'salary_grade', 'lgu_type', 'lgu_class', 'agency', 'bureau_office', 'division', 'workstation', 'present_approp_act', 'previous_approp_act', 'salary_authorized', 'other_compensation', 'immediate_supervisor_title', 'higher_supervisor_title', 'supervisor_name', 'equipment_used', 'unit_function', 'job_summary', 'qs_education', 'qs_experience', 'qs_training', 'qs_eligibility', 'contact_executive', 'contact_supervisors', 'contact_non_supervisors', 'contact_staff', 'contact_public', 'contact_agencies', 'contact_others_specify', 'work_office', 'work_field', 'work_others_specify'])]
class PositionDescriptionForm extends Model
{
    protected function casts(): array
    {
        return ['salary_authorized' => 'decimal:2'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PositionItem::class, 'position_item_id');
    }

    public function supervisedPositions(): HasMany
    {
        return $this->hasMany(SupervisedPosition::class, 'form_id');
    }

    public function competencies(): HasMany
    {
        return $this->hasMany(Competency::class, 'form_id');
    }

    public function duties(): HasMany
    {
        return $this->hasMany(Duty::class, 'form_id');
    }
}
