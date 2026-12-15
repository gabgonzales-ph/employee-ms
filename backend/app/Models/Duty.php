<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['form_id', 'time_percentage', 'description', 'competency_level'])]
class Duty extends Model
{
    protected function casts(): array
    {
        return ['time_percentage' => 'decimal:2'];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(PositionDescriptionForm::class, 'form_id');
    }
}
