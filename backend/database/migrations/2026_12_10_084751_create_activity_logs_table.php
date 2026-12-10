<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::create('activity_logs', function (Blueprint $table) {
        $table->id();

        // Who made the change. Required. Block deleting a user who has logs.
        // Structure: $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();

        $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();

        // Whose account or PDS was affected. Optional, because some events (like creating a position item) are not about one person. This is my choice, the ERD does not say.
        // Structure: $table->foreignId('subject_user_id')->nullable()->constrained('users')->restrictOnDelete();
        $table->foreignId('subject_user_id')->nullable()->constrained('users')->restrictOnDelete();

        // Machine-readable event name for filtering. Example: 'pds.updated', 'position.appointed'.
        // Structure: $table->string('action', 50);
        $table->string('action', 50);

        // What was changed: the kind of record and its id. Example: 'pds_record' and 4.
        // Structure: $table->string('entity_type', 50);
        // Structure: $table->unsignedBigInteger('entity_id');

        $table->string('entity_type', 50);
        $table->unsignedBigInteger('entity_id');

        // The values before and after. Null when there is no "before" (create) or no "after" (delete).
        // Structure: $table->json('old_values')->nullable();
        // Structure: $table->json('new_values')->nullable();

        $table->json('old_values')->nullable();
        $table->json('new_values')->nullable();

        // Only a created time, filled in by MySQL. No updated_at, because logs are never edited.
        // Structure: $table->timestamp('created_at')->useCurrent();
        $table->timestamp('created_at')->useCurrent();

        // Indexes for "my logs", "this admin's logs", and "history of one record".
        // Structure: $table->index(['subject_user_id', 'created_at']);
        // Structure: $table->index(['actor_id', 'created_at']);
        // Structure: $table->index(['entity_type', 'entity_id']);

        $table->index(['subject_user_id', 'created_at']);
         $table->index(['actor_id', 'created_at']);
         $table->index(['entity_type', 'entity_id']);
    });
}

public function down(): void
{
    Schema::dropIfExists('activity_logs');
}

// Structure (down): Schema::dropIfExists('activity_logs');
};
