<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pds_record_id', 'position_item_id', 'is_current'])]
class Appointment extends Model
{
    protected function casts(): array
    {
        return ['is_current' => 'boolean'];
    }

    public function pdsRecord(): BelongsTo
    {
        return $this->belongsTo(PdsRecord::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PositionItem::class, 'position_item_id');
    }
}
