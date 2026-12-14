<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('declarations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pds_record_id')->unique()->constrained()->cascadeOnDelete();

            // Yes/No answers (true = Yes)
            foreach (['q34a', 'q34b', 'q35a', 'q35b', 'q36', 'q37', 'q38a', 'q38b', 'q39', 'q40a', 'q40b', 'q40c'] as $q) {
                $table->boolean($q)->nullable();
            }

            // Details, required when the answer is Yes
            foreach (['q34a', 'q34b', 'q35a', 'q35b', 'q36', 'q37', 'q38a', 'q38b'] as $q) {
                $table->text($q . '_details')->nullable();
            }

            $table->date('q35b_date_filed')->nullable();     // extra fields of 35b
            $table->string('q35b_case_status')->nullable();
            $table->string('q39_country')->nullable();
            $table->string('q40a_group')->nullable();
            $table->text('q40b_id_no')->nullable();          // encrypted
            $table->text('q40c_id_no')->nullable();          // encrypted

            $table->string('gov_id_type')->nullable();
            $table->text('gov_id_no')->nullable();           // encrypted
            $table->string('gov_id_issuance')->nullable();
            $table->date('date_accomplished')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declarations');
    }
};