<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pds_record_id')->constrained()->cascadeOnDelete();
            $table->enum('relation', ['spouse', 'child', 'father', 'mother']);
            $table->string('surname')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('name_extension')->nullable();
            $table->string('full_name')->nullable();      // children only
            $table->date('date_of_birth')->nullable();    // children only
            $table->string('occupation')->nullable();     // spouse only
            $table->string('employer_name')->nullable();
            $table->string('business_address')->nullable();
            $table->string('telephone_no')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_members');
    }
};