<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pds_record_id', 'type', 'description'])]

class OtherInformation extends Model
{
    public function pdsRecord(): BelongsTo {
        return $this->belongsto(PdsRecord::class);
    }
}
