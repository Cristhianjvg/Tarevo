<?php

namespace App\Modules\Configuracion\Http\Requests;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Intentos fallidos permitidos antes de bloquear temporalmente el acceso.
     */
    public const MAX_INTENTOS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'password.required' => 'Ingresa tu contraseña.',
        ];
    }

    /**
     * Intenta autenticar al usuario, limitando los intentos fallidos por correo e IP.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->asegurarQueNoEstaBloqueado();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->claveDeLimite());
            RateLimiter::hit($this->claveDeCuenta());

            throw ValidationException::withMessages([
                'email' => 'El correo o la contraseña no son correctos.',
            ]);
        }

        RateLimiter::clear($this->claveDeLimite());
        RateLimiter::clear($this->claveDeCuenta());
    }

    /**
     * @throws ValidationException
     */
    private function asegurarQueNoEstaBloqueado(): void
    {
        $clave = RateLimiter::tooManyAttempts($this->claveDeCuenta(), 20) ? $this->claveDeCuenta() : $this->claveDeLimite();

        if (! RateLimiter::tooManyAttempts($clave, $clave === $this->claveDeCuenta() ? 20 : self::MAX_INTENTOS)) {
            return;
        }

        event(new Lockout($this));

        $segundos = RateLimiter::availableIn($clave);

        throw ValidationException::withMessages([
            'email' => 'Demasiados intentos fallidos. Inténtalo de nuevo en '.ceil($segundos / 60).' minuto(s).',
        ]);
    }

    private function claveDeCuenta(): string
    {
        return 'login-cuenta:'.hash('sha256', Str::lower(trim((string) $this->string('email'))));
    }

    private function claveDeLimite(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
