<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    protected $fillable = [
        'email',
        'password',
        'code',
        'expires_at',
        'attempts',
        'verified_at',
        'registration_token',

    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'code' => 'hashed',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
