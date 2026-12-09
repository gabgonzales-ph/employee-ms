<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::firstOrNew([
            'email' => config('ems.super_admin_email'),

        ]);

        $user->password=config('ems.super_admin_password');
        $user->role='super_admin';
        $user->is_active=true;
        $user->email_verified_at=now();
        $user->save();
    }
}
