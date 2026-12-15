<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pds_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('position_item_id')->constrained()->restrictOnDelete();
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            // Generated columns are NULL for past appointments, and unique ignores NULLs.
            // Result: one current position per employee, one current holder per item.
            $table->unsignedBigInteger('current_pds_record_id')->nullable()->unique()
                ->virtualAs('case when is_current = 1 then pds_record_id end');
            $table->unsignedBigInteger('current_position_item_id')->nullable()->unique()
                ->virtualAs('case when is_current = 1 then position_item_id end');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
