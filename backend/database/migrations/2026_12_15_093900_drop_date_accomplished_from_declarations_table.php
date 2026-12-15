<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
// Goal: drop the column, because the date is now written by hand on the printout
public function up(): void
{
    Schema::table('declarations', function (Blueprint $table) {
        $table->dropColumn('date_accomplished');
    });
}

// down() puts the column back if the migration is rolled back
public function down(): void
{
    Schema::table('declarations', function (Blueprint $table) {
        $table->date('date_accomplished')->nullable();
    });
}
};
