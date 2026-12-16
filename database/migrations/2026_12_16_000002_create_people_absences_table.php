<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abwesenheiten eines Mitarbeiters (V1: reine Dokumentation, kein Workflow, kein Urlaubskonto).
 * Bewusst KEIN Grundfeld für Krankheiten (Datenschutz) — nur der Typ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people_absences', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('people_employees')->cascadeOnDelete();
            $table->foreignId('absence_type_id')->constrained('people_absence_types');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('half_day_start')->default(false);
            $table->boolean('half_day_end')->default(false);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['team_id', 'starts_on', 'ends_on']);
            $table->index(['employee_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people_absences');
    }
};
