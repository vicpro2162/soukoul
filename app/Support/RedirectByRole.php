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
        if ($user->hasRole('Super Administrateur')) {
            return '/admin/dashboard';
        }

        if ($user->hasRole('Directeur académique')) {
            return '/directeur/dashboard';
        }

        if ($user->hasRole('Professeur')) {
            return '/professeur/dashboard';
        }

        if ($user->hasRole('Étudiant')) {
            return '/etudiant/dashboard';
        }

        if ($user->hasRole('Candidat')) {
            return '/candidat/dashboard';
        }

        if ($user->hasRole('Secrétariat')) {
            return '/secretariat/dashboard';
        }

        if ($user->hasRole('Comptabilité')) {
            return '/comptabilite/dashboard';
        }

        if ($user->hasRole('Surveillance')) {
            return '/surveillance/dashboard';
        }

        if ($user->hasRole('Éditeur')) {
            return '/editeur/dashboard';
        }

        // Rôle inconnu : on renvoie vers l'accueil public.
        return '/';
    }
}