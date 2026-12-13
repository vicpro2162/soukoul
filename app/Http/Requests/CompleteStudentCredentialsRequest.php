<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Validator;

class CompleteStudentCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) (
            $this->user()?->hasRole('etudiant')
            && $this->user()?->must_change_credentials
        );
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:150',
                Rule::in([$this->user()->email]),
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                $password = $this->input('password');

                if (
                    is_string($password)
                    && $user
                    && Hash::check($password, $user->password)
                ) {
                    $validator->errors()->add('password', 'Choisissez un mot de passe différent du mot de passe provisoire.');
                }

                if (
                    $user?->temporary_credentials_expires_at
                    && $user->temporary_credentials_expires_at->isPast()
                ) {
                    $validator->errors()->add(
                        'email',
                        'Le mot de passe provisoire a expiré. Déconnectez-vous et utilisez « Mot de passe oublié ».',
                    );
                }
            },
        ];
    }
}
