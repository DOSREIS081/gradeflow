<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained()->restrictOnDelete();
            $table->foreignId('semestre_id')->constrained()->restrictOnDelete();
            $table->decimal('valeur', 4, 2); // 0.00 a 20.00
            $table->string('observation')->nullable();
            $table->timestamps();

            $table->unique(['etudiant_id', 'matiere_id', 'semestre_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
