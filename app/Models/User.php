<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use BackedEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // 'role' fica fora de $fillable para impedir escalação de privilégio via mass assignment
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,

        ];
    }

    // Relação 1:1 com a ficha do estudante (null para administradores)
    public function etudiant(): HasOne
    {
        return $this->hasOne(Etudiant::class);
    }

    // Verifica o perfil pelo valor subjacente, evitando depender da capitalização do caso no enum
    public function isAdmin(): bool
    {
        $role = $this->role instanceof BackedEnum ? $this->role->value : $this->role;

        return $role === 'admin';
    }

    // Verifica se o utilizador autenticado tem perfil de estudante
    public function isEtudiant(): bool
    {
        $role = $this->role instanceof BackedEnum ? $this->role->value : $this->role;

        return $role === 'etudiant';
    }
}
