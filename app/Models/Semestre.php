<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Semestre extends Model
{
    use HasFactory;

    protected $fillable = ['annee_scolaire', 'libelle', 'debut', 'fin'];

    protected function casts(): array
    {
        return [
            'debut' => 'date',
            'fin' => 'date',
            'is_closed' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $semestre) {
            if (! $semestre->isDirty(['annee_scolaire', 'debut', 'fin'])) {
                return;
            }

            if (! $semestre->debut || ! $semestre->fin) {
                return;
            }

            if ($semestre->debut->gt($semestre->fin)) {
                throw ValidationException::withMessages([
                    'debut' => 'La date de début doit être antérieure à la date de fin.',
                ]);
            }

            $chevauchement = static::query()
                ->when($semestre->exists, fn (Builder $q) => $q->whereKeyNot($semestre->getKey()))
                ->where('annee_scolaire', $semestre->annee_scolaire)
                ->whereDate('debut', '<=', $semestre->fin)
                ->whereDate('fin', '>=', $semestre->debut)
                ->exists();

            if ($chevauchement) {
                throw ValidationException::withMessages([
                    'debut' => 'Ce semestre chevauche un semestre existant de la même année scolaire.',
                ]);
            }
        });
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_closed', false);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereDate('debut', '<=', today())
                     ->whereDate('fin', '>=', today());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->open()->current();
    }

    public function isOpen(): bool
    {
        return ! $this->is_closed;
    }

    public function close(): bool
    {
        if ($this->is_closed) {
            return true;
        }

        $this->is_closed = true;

        return $this->save();
    }

    public function reopen(): bool
    {
        if (! $this->is_closed) {
            return true;
        }

        $this->is_closed = false;

        return $this->save();
    }
}