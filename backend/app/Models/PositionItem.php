<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['position_id', 'item_number'])]
class PositionItem extends Model
{
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function form(): HasOne
    {
        return $this->hasOne(PositionDescriptionForm::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    // The one appointment that is current, if the item is filled.
    public function currentAppointment(): HasOne
    {
        return $this->hasOne(Appointment::class)->where('is_current', true);
    }
}
