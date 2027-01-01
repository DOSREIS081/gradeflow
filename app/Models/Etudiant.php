<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Etudiant extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'matricule',
        'nom',
        'prenom',
        'date_naissance',
        'sexe',
        'telephone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    public function inscriptionActuelle(): HasOne
    {
        return $this->hasOne(Inscription::class)
            ->where('is_active', true)
            ->latestOfMany();
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function calculerMoyenne(?int $semestreId = null): float
    {
        $notes = $this->notes()
            ->with('matiere')
            ->when($semestreId, fn (Builder $q) => $q->where('semestre_id', $semestreId))
            ->get();

        $totalPoints = 0.0;
        $totalCoeffs = 0.0;

        foreach ($notes as $note) {
            if ($note->matiere) {
                $coeff = (float) $note->matiere->coefficient;
                $totalPoints += ((float) $note->valeur) * $coeff;
                $totalCoeffs += $coeff;
            }
        }

        return $totalCoeffs > 0 ? round($totalPoints / $totalCoeffs, 2) : 0.0;
    }

    public function getMention(?int $semestreId = null): string
    {
        $moyenne = $this->calculerMoyenne($semestreId);

        return match (true) {
            $moyenne >= 16 => 'Très Bien (Admis)',
            $moyenne >= 14 => 'Bien (Admis)',
            $moyenne >= 12 => 'Assez Bien (Admis)',
            $moyenne >= 10 => 'Passable (Admis)',
            default => 'Rattrapage',
        };
    }
}
