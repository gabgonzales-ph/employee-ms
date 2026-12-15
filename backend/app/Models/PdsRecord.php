<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


class PdsRecord extends Model
{
    // Only fields a form can send are listed here.
    // user_id, status, verified_at, archived_at, has_incomplete and the page*_saved_at columns
    // are set by the server only (forceFill), so a form submission can't change them.
    // terms_accepted_at is listed because registration saves it with create().
    protected $fillable = [
        'surname', 'first_name', 'middle_name', 'name_extension',
        'date_of_birth', 'place_of_birth', 'sex_at_birth',
        'civil_status', 'civil_status_other', 'height', 'weight', 'blood_type',
        'umid_no', 'pagibig_no', 'philhealth_no', 'philsys_no', 'tin_no', 'agency_employee_no',
        'citizenship', 'dual_type', 'dual_country', 'telephone_no', 'mobile_no',
        'res_house_no', 'res_street', 'res_subdivision', 'res_barangay', 'res_city', 'res_province', 'res_zip_code',
        'perm_house_no', 'perm_street', 'perm_subdivision', 'perm_barangay', 'perm_city', 'perm_province', 'perm_zip_code',

        'terms_accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
            'umid_no' => 'encrypted',
            'pagibig_no' => 'encrypted',
            'philhealth_no' => 'encrypted',
            'philsys_no' => 'encrypted',
            'tin_no' => 'encrypted',
            'verified_at' => 'datetime',
            'archived_at' => 'datetime',
            'has_incomplete' => 'boolean',

            'terms_accepted_at' => 'datetime',
            'page2_saved_at' => 'datetime',
            'page3_saved_at' => 'datetime',
            'page4_saved_at' => 'datetime',

            'deleted_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function familyMembers()
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function educations()
    {
        return $this->hasMany(Education::class);
    }

    public function eligibilities()
    {
        return $this->hasMany(Eligibility::class);
    }

    public function workExperiences()
    {
        return $this->hasMany(WorkExperience::class);
    }

    public function trainings()
    {
        return $this->hasMany(Training::class);
    }

    public function voluntaryWorks()
    {
        return $this->hasMany(VoluntaryWork::class);
    }

    public function otherInformation()
    {
        return $this->hasMany(OtherInformation::class);
    }

    public function characterReferences()
    {
        return $this->hasMany(CharacterReference::class);
    }

    public function declaration()
    {
        return $this->hasOne(Declaration::class);
    }

    public function currentAppointment(): HasOne
    {
        // Concept: Has One with a constraint (Eloquent: Relationships, "One to One")
        // Goal: the single appointment that is still active
        // Structure: $this->hasOne(Model::class)->where('column', value)
        // Why: appointments keep history, and only the row with is_current = true counts
        return $this->hasOne(Appointment::class)->where('is_current', true);
    }
}
