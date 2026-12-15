<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['form_id', 'position_item_id'])]
class SupervisedPosition extends Model
{
    public function item(): BelongsTo
    {
        return $this->belongsTo(PositionItem::class, 'position_item_id');
    }
}
