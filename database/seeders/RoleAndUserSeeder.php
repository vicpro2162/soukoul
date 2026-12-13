<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        // Création des rôles
        $roles = [
            'super-administrateur',
            'directeur-academique',
            'professeur',
            'etudiant',
            'candidat',
            'secretariat',
            'comptabilite',
            'surveillance',
            'editeur',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        if (app()->isProduction()) {
            return;
        }

        // Comptes de démonstration
        $users = [
            ['name' => 'Super Admin', 'email' => 'admin@esagnde.test', 'password' => 'password', 'role' => 'super-administrateur'],
            ['name' => 'Directeur Académique', 'email' => 'directeur@esagnde.test', 'password' => 'password', 'role' => 'directeur-academique'],
            ['name' => 'Professeur Demo', 'email' => 'professeur@esagnde.test', 'password' => 'password', 'role' => 'professeur'],
            ['name' => 'Étudiant Demo', 'email' => 'etudiant@esagnde.test', 'password' => 'password', 'role' => 'etudiant'],
            ['name' => 'Candidat Demo', 'email' => 'candidat@esagnde.test', 'password' => 'password', 'role' => 'candidat'],
            ['name' => 'Secrétariat', 'email' => 'secretariat@esagnde.test', 'password' => 'password', 'role' => 'secretariat'],
            ['name' => 'Comptabilité', 'email' => 'compta@esagnde.test', 'password' => 'password', 'role' => 'comptabilite'],
            ['name' => 'Surveillance', 'email' => 'surveillance@esagnde.test', 'password' => 'password', 'role' => 'surveillance'],
            ['name' => 'Éditeur', 'email' => 'editeur@esagnde.test', 'password' => 'password', 'role' => 'editeur'],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                ['name' => $userData['name'], 'password' => Hash::make($userData['password'])]
            );
            $user->syncRoles([$userData['role']]);
        }
    }
}
