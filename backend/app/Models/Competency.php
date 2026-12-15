<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['form_id', 'type', 'name', 'level'])]
class Competency extends Model
{
    public function form(): BelongsTo
    {
        return $this->belongsTo(PositionDescriptionForm::class, 'form_id');
    }
}
