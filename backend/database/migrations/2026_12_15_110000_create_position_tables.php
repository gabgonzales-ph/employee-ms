<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A title can have many items.
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->timestamps();
        });

        Schema::create('position_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->string('item_number')->unique();
            $table->timestamps();
        });

        // One Position Description Form per item (unique position_item_id).
        Schema::create('position_description_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('salary_grade');
            $table->enum('lgu_type', ['Province', 'City', 'Municipality']);
            $table->enum('lgu_class', ['1st', '2nd', '3rd', '4th', '5th', '6th', 'Special']);
            $table->string('agency');
            $table->string('bureau_office');
            $table->string('division');
            $table->string('workstation');
            $table->string('present_approp_act')->nullable();
            $table->string('previous_approp_act')->nullable();
            $table->decimal('salary_authorized', 12, 2);
            $table->string('other_compensation')->nullable();
            $table->string('immediate_supervisor_title');
            $table->string('higher_supervisor_title');
            $table->string('supervisor_name')->nullable();

            foreach (['equipment_used', 'unit_function', 'job_summary', 'qs_education', 'qs_experience', 'qs_training', 'qs_eligibility'] as $column) {
                $table->text($column);
            }

            // Empty (null) means neither box is ticked.
            foreach (['contact_executive', 'contact_supervisors', 'contact_non_supervisors', 'contact_staff', 'contact_public', 'contact_agencies', 'work_office', 'work_field'] as $column) {
                $table->enum($column, ['Occasional', 'Frequent'])->nullable();
            }

            $table->string('contact_others_specify')->nullable();
            $table->string('work_others_specify')->nullable();
            $table->timestamps();
        });

        Schema::create('supervised_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('position_description_forms')->cascadeOnDelete();
            // restrict: an item listed on another form cannot be deleted.
            $table->foreignId('position_item_id')->constrained()->restrictOnDelete();
            $table->unique(['form_id', 'position_item_id']);
            $table->timestamps();
        });

        Schema::create('competencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('position_description_forms')->cascadeOnDelete();
            $table->enum('type', ['core', 'leadership']);
            $table->string('name');
            $table->string('level');
            $table->timestamps();
        });

        Schema::create('duties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->constrained('position_description_forms')->cascadeOnDelete();
            $table->decimal('time_percentage', 5, 2);
            $table->text('description');
            $table->string('competency_level');
            $table->timestamps();
        });
    }

    // Children first, so no foreign key is left pointing at a dropped table.
    public function down(): void
    {
        foreach (['duties', 'competencies', 'supervised_positions', 'position_description_forms', 'position_items', 'positions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
