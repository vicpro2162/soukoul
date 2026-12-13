<?php

namespace App\Support;

use App\Models\User;

class RedirectByRole
{
    /**
     * Retourne la route du tableau de bord selon le rôle principal de l'utilisateur.
     */
    public static function routeFor(User $user): string
    {
        if ($user->hasRole('super-administrateur')) {
            return '/admin/dashboard';
        }
        if ($user->hasRole('directeur-academique')) {
            return '/directeur/dashboard';
        }
        if ($user->hasRole('professeur')) {
            return '/professeur/dashboard';
        }
        if ($user->hasRole('etudiant')) {
            return '/etudiant/dashboard';
        }
        if ($user->hasRole('candidat')) {
            return '/candidat/dashboard';
        }
        if ($user->hasRole('secretariat')) {
            return '/secretariat/dashboard';
        }
        if ($user->hasRole('comptabilite')) {
            return '/comptabilite/dashboard';
        }
        if ($user->hasRole('surveillance')) {
            return '/surveillance/dashboard';
        }
        if ($user->hasRole('communication')) {
            return '/communication/dashboard';
        }

        return '/';
    }
}
