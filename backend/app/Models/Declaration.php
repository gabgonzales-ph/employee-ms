<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pds_record_id', 'q34a', 'q34a_details', 'q34b', 'q34b_details', 'q35a', 'q35a_details', 'q35b', 'q35b_details', 'q35b_date_filed', 'q35b_case_status', 'q36', 'q36_details', 'q37', 'q37_details', 'q38a', 'q38a_details', 'q38b', 'q38b_details', 'q39', 'q39_country', 'q40a', 'q40a_group', 'q40b', 'q40b_id_no', 'q40c', 'q40c_id_no', 'gov_id_type', 'gov_id_no', 'gov_id_issuance', 'date_accomplished'])]

class Declaration extends Model
{
    public function casts(): array {
        return [
            'q35b_date_filed' => 'date:Y-m-d',
            'date_accomplished' => 'date:Y-m-d',
            'q34a' => 'boolean', 'q34b' => 'boolean', 'q35a' => 'boolean', 'q35b' => 'boolean', 'q36' => 'boolean', 'q37' => 'boolean', 'q38a' => 'boolean', 'q38b' => 'boolean', 'q39' => 'boolean', 'q40a' => 'boolean', 'q40b' => 'boolean', 'q40c' => 'boolean', 'q40b_id_no' => 'encrypted', 'q40c_id_no' => 'encrypted', 'gov_id_no' => 'encrypted',
        ];
    }

    public function pdsRecord():BelongsTo {
        return $this->belongsto(PdsRecord::class);
    }
}
