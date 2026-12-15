<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pds_records', function (Blueprint $table) {
            $table->timestamp('page2_saved_at')->nullable()->after('terms_accepted_at');
            $table->timestamp('page3_saved_at')->nullable()->after('page2_saved_at');
            $table->timestamp('page4_saved_at')->nullable()->after('page3_saved_at');
        });
    }

    public function down(): void
    {
        Schema::table('pds_records', function (Blueprint $table) {
            $table->dropColumn(['page2_saved_at', 'page3_saved_at', 'page4_saved_at']);
        });
    }
};