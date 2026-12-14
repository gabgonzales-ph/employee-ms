<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pds_records', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable();
            $table->boolean('has_incomplete')->default(false);
            $table->timestamp('terms_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pds_records', function (Blueprint $table) {
            $table->dropColumn(['deleted_at', 'has_incomplete', 'terms_accepted_at']);
        });
    }
};