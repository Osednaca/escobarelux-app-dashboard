<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
            'remember' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'email.max' => 'El correo electrónico es demasiado largo.',
            'password.required' => 'Escribe tu contraseña.',
            'password.max' => 'La contraseña es demasiado larga.',
            'remember.prohibited' => 'Accede sin la opción de recordar sesión.',
        ];
    }

    public function authenticate(): void
    {
        $key = 'dashboard-login:'.hash('sha256', Str::lower(trim($this->string('email')->toString())).'|'.$this->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Inténtalo de nuevo en '.RateLimiter::availableIn($key).' segundos.',
            ]);
        }

        if (! Auth::guard('dashboard')->attempt($this->only('email', 'password'), false)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'No se pudo iniciar sesión con estas credenciales.']);
        }

        RateLimiter::clear($key);
    }
}
