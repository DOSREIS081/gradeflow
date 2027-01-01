<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('filiere_id')->constrained()->restrictOnDelete();
            $table->foreignId('niveau_id')->constrained('niveaux')->restrictOnDelete();
            $table->string('annee_scolaire', 9);   // ex: 2025-2026
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['etudiant_id', 'annee_scolaire']);
            $table->index(['filiere_id', 'niveau_id', 'annee_scolaire']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
