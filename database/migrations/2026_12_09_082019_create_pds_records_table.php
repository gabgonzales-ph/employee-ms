<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pds_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();

            // Personal information
            $table->string('surname')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('name_extension')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('place_of_birth')->nullable();
            $table->enum('sex_at_birth', ['Male', 'Female'])->nullable();
            $table->enum('civil_status', ['Single', 'Married', 'Widowed', 'Separated', 'Other'])->nullable();
            $table->string('civil_status_other')->nullable();
            $table->decimal('height', 4, 2)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->string('blood_type')->nullable();

            // Government ID numbers (encrypted by the model)
            $table->text('umid_no')->nullable();
            $table->text('pagibig_no')->nullable();
            $table->text('philhealth_no')->nullable();
            $table->text('philsys_no')->nullable();
            $table->text('tin_no')->nullable();
            $table->string('agency_employee_no')->nullable();

            // Citizenship and contact
            $table->enum('citizenship', ['Filipino', 'Dual'])->nullable();
            $table->enum('dual_type', ['by birth', 'by naturalization'])->nullable();
            $table->string('dual_country')->nullable();
            $table->string('telephone_no')->nullable();
            $table->string('mobile_no')->nullable();

            // Residential (res_) and permanent (perm_) addresses
            foreach (['res', 'perm'] as $prefix) {
                foreach (['house_no', 'street', 'subdivision', 'barangay', 'city', 'province', 'zip_code'] as $field) {
                    $table->string("{$prefix}_{$field}")->nullable();
                }
            }

            // Record state
            $table->enum('status', ['active', 'retired', 'resigned'])->default('active');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->enum('archive_reason', ['retired', 'resigned', 'deleted'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pds_records');
    }
};