<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteStudentCredentialsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FirstLoginController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasRole('etudiant') || ! $user->must_change_credentials) {
            return to_route('dashboard');
        }

        if ($user->temporary_credentials_expires_at?->isPast()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with(
                'status',
                'Le mot de passe provisoire a expiré. Utilisez « Mot de passe oublié » pour en définir un nouveau.',
            );
        }

        return Inertia::render('Etudiant/FirstLogin', [
            'email' => $user->email,
        ]);
    }

    public function update(CompleteStudentCredentialsRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'must_change_credentials' => false,
            'temporary_credentials_expires_at' => null,
        ])->save();

        return to_route('etudiant.dashboard')->with(
            'status',
            'Vos identifiants sont mis à jour. Utilisez désormais votre adresse e-mail pour vous connecter.',
        );
    }
}
