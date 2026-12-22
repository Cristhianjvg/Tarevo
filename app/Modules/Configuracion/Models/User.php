<?php

namespace App\Modules\Configuracion\Models;

use App\Modules\Personal\PublicApi\PersonaData;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Personal\PublicApi\PersonalApi;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Cuenta para entrar al sistema. Siempre pertenece a una persona del personal,
 * de la que toma el nombre.
 */
#[UseFactory(UserFactory::class)]
#[Fillable(['personal_id', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return Attribute<PersonaData|null, never> */
    protected function personal(): Attribute
    {
        return Attribute::get(fn () => $this->relations['personal'] ?? PersonalApi::buscar($this->personal_id));
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function nombre(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->personal?->nombre);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'role_user', 'user_id', 'role_id')
            ->withTimestamps();
    }

    public function esSupervisor(): bool
    {
        return $this->roles->contains('slug', 'supervisor');
    }

    /**
     * Supervisors and operations managers can manage staff and routines.
     */
    public function puedeGestionarOperacion(): bool
    {
        return $this->roles->contains(
            fn (Rol $rol): bool => in_array($rol->slug, ['supervisor', 'encargado_operativo'], true)
        );
    }
}
