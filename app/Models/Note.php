<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Note extends Model
{
    use HasFactory;

    protected $fillable = [
        'etudiant_id',
        'matiere_id',
        'semestre_id',
        'valeur',
        'observation',
    ];

    protected function casts(): array
    {
        return [
            'valeur' => 'decimal:2',
        ];
    }

    // Segurança extra: bloqueia qualquer alteração se o semestre já estiver fechado
    protected static function booted(): void
    {
        static::saving(function (self $note) {
            if ($note->semestre && $note->semestre->is_closed) {
                throw ValidationException::withMessages([
                    'semestre_id' => 'Impossible de modifier ou ajouter une note : ce semestre est clôturé.',
                ]);
            }
        });
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function semestre(): BelongsTo
    {
        return $this->belongsTo(Semestre::class);
    }
}
