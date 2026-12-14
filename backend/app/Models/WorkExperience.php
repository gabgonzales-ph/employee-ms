<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pds_record_id', 'date_from', 'date_to', 'position_title', 'company', 'monthly_salary', 'salary_grade', 'appointment_status', 'is_government'])]
class WorkExperience extends Model
{
    public function casts(): array {
        return [
            'date_from' => 'date:Y-m-d',
            'date_to' => 'date:Y-m-d',
            'is_government' => 'boolean',
            'monthly_salary' => 'decimal:2'
        ];
    }   

    public function pdsRecord():BelongsTo {
        return $this->belongsTo(PdsRecord::class);

}

}
