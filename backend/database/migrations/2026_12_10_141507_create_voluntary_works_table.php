<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voluntary_works', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pds_record_id')->constrained()->cascadeOnDelete();
            $table->text('organization')->nullable();        // name and address in one field
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->decimal('hours', 6, 2)->nullable();
            $table->string('position')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voluntary_works');
    }
};