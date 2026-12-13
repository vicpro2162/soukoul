<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FirstLoginController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->must_change_credentials || $user->hasRole('etudiant')) {
            return to_route('dashboard');
        }

        if ($user->temporary_credentials_expires_at?->isPast()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with(
                'status',
                'Le mot de passe provisoire a expiré. Utilisez « Mot de passe oublié » pour en définir un nouveau.',
            );
        }

        return Inertia::render('Admin/FirstLogin', [
            'email' => $user->email,
            'name' => $user->name,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->must_change_credentials && ! $user->hasRole('etudiant'), 403);

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Choisissez un mot de passe différent du mot de passe provisoire.',
            ]);
        }

        if ($user->temporary_credentials_expires_at?->isPast()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with(
                'status',
                'Le mot de passe provisoire a expiré. Utilisez « Mot de passe oublié » pour en définir un nouveau.',
            );
        }

        $user->forceFill([
            'password' => $validated['password'],
            'email_verified_at' => $user->email_verified_at ?? now(),
            'must_change_credentials' => false,
            'temporary_credentials_expires_at' => null,
        ])->save();

        return to_route('dashboard')->with('status', 'Votre mot de passe a été modifié. Bienvenue sur ESAG-NDE.');
    }
}
