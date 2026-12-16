<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abwesenheitstypen (Urlaub, krank, Kind krank …) — Lookup-Tabelle je Root-Team,
 * über die Settings pflegbar. Nicht fest verdrahtet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people_absence_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['team_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people_absence_types');
    }
};
