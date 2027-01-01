<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Etudiant = 'etudiant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Etudiant => 'Étudiant',
        };
    }
}

