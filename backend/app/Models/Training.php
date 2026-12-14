<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pds_record_id', 'title', 'date_from', 'date_to', 'hours', 'ld_type', 'sponsor'])]

class Training extends Model
{
    public function casts():array {
        return [
            'date_from' => 'date:Y-m-d',
            'date_to' => 'date:Y-m-d'
        ];
    
        
    }

    public function pdsRecord(): BelongsTo {
        return $this->belongsTo(PdsRecord::class);
    }
}
