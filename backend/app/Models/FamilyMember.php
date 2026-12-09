<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyMember extends Model
{
    protected $fillable = [
        'relation', 'surname', 'first_name', 'middle_name', 'name_extension',
        'full_name', 'date_of_birth', 'occupation', 'employer_name',
        'business_address', 'telephone_no',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date:Y-m-d'];
    }

    public function pdsRecord()
    {
        return $this->belongsTo(PdsRecord::class);
    }
}