<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semestres', function (Blueprint $table) {
            $table->id();
            $table->string('annee_scolaire', 9);   // ex: 2025-2026
            $table->string('libelle', 2);          // S1 | S2
            $table->date('debut');
            $table->date('fin');
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['annee_scolaire', 'libelle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semestres');
    }
};
