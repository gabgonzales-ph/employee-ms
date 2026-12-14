<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Concept: Mass assignment (Eloquent > Mass Assignment)
// Goal: fillable lists pds_record_id and the 6 eligibility columns
// Structure: #[Fillable(['...', ...])] above the class, same style as User.php
// Why: step 3 will call create() with request data; unlisted columns are ignored

#[Fillable(['pds_record_id', 'title', 'rating', 'exam_date', 'exam_place', 'license_no', 'valid_until'])]
class Eligibility extends Model
{
    // Concept: Attribute casting (Eloquent > Mutators and Casting > Attribute Casting)
    // Goal: exam_date and valid_until read as dates
    // Structure: protected function casts(): array { return ['...' => 'date', ...]; }
    // Why: MySQL returns dates as plain strings

    protected function casts(): array {
        return [
            'exam_date' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
        ];
    }
        
    

    // Concept: belongsTo (Eloquent > Relationships > One to Many (Inverse))
    // Goal: $eligibility->pdsRecord is the owner
    // Structure: public function pdsRecord(): BelongsTo { return $this->belongsTo(...::class); }
    // Why: the child can find its parent; same as FamilyMember

    public function pdsRecord(): BelongsTo {
        return $this->belongsTo(PdsRecord::class);
    }
}