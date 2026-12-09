<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Education extends Model
{
    protected $table = 'educations';

    protected $fillable = [
        'level', 'school_name', 'course', 'year_from', 'year_to',
        'units_earned', 'year_graduated', 'honors',
    ];

    public function pdsRecord()
    {
        return $this->belongsTo(PdsRecord::class);
    }
}