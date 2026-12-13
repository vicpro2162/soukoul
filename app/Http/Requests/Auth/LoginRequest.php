<?php

namespace App\Http\Requests\Auth;

use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Clé de limitation des tentatives pour l’utilisateur ou l’adresse IP. */
    protected ?string $throttleKey = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('login') && is_string($this->input('email'))) {
            $this->merge(['login' => $this->input('email')]);
        }

        if (is_string($this->input('login'))) {
            $this->merge(['login' => trim($this->input('login'))]);
        }
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $login = $this->string('login')->toString();
        $user = null;
        $credentials = null;

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $user = User::query()->where('email', Str::lower($login))->first();

            if ($user?->is_active) {
                if (! $user->must_change_credentials) {
                    $credentials = ['email' => $user->email, 'password' => $this->input('password')];
                } elseif (
                    ! $user->hasRole('etudiant')
                    && ! $user->temporary_credentials_expires_at?->isPast()
                ) {
                    $credentials = ['email' => $user->email, 'password' => $this->input('password')];
                }
            }
        } else {
            // Le matricule sert uniquement à utiliser les identifiants provisoires lors de la première connexion.
            $student = Student::query()
                ->with('user')
                ->where('student_number', Str::upper($login))
                ->first();

            if (
                $student?->user
                && $student->user->is_active
                && $student->user->must_change_credentials
                && ! $student->user->temporary_credentials_expires_at?->isPast()
            ) {
                $user = $student->user;
                $credentials = ['email' => $user->email, 'password' => $this->input('password')];
            }
        }

        if (! $credentials || ! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        if ($this->throttleKey !== null) {
            return $this->throttleKey;
        }

        $login = $this->input('login');

        $user = is_string($login) && $login !== ''
            ? User::query()->where('email', Str::lower($login))->first()
            : null;

        $student = is_string($login) && $login !== '' && ! $user
            ? Student::query()->with('user')->where('student_number', Str::upper($login))->first()
            : null;

        $user ??= $student?->user;

        return $this->throttleKey = $user
            ? 'user:'.$user->getAuthIdentifier().'|'.$this->ip()
            : Str::transliterate(Str::lower((string) $login).'|'.$this->ip());
    }
}
