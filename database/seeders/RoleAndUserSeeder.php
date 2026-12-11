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
            'Super Administrateur',
            'Directeur académique',
            'Professeur',
            'Étudiant',
            'Candidat',
            'Secrétariat',
            'Comptabilité',
            'Surveillance',
            'Éditeur',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // Comptes de démonstration
        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'admin@esagnde.test',
                'password' => 'password',
                'role' => 'Super Administrateur',
            ],
            [
                'name' => 'Directeur Académique',
                'email' => 'directeur@esagnde.test',
                'password' => 'password',
                'role' => 'Directeur académique',
            ],
            [
                'name' => 'Professeur Demo',
                'email' => 'professeur@esagnde.test',
                'password' => 'password',
                'role' => 'Professeur',
            ],
            [
                'name' => 'Étudiant Demo',
                'email' => 'etudiant@esagnde.test',
                'password' => 'password',
                'role' => 'Étudiant',
            ],
            [
                'name' => 'Candidat Demo',
                'email' => 'candidat@esagnde.test',
                'password' => 'password',
                'role' => 'Candidat',
            ],
            [
                'name' => 'Secrétariat',
                'email' => 'secretariat@esagnde.test',
                'password' => 'password',
                'role' => 'Secrétariat',
            ],
            [
                'name' => 'Comptabilité',
                'email' => 'compta@esagnde.test',
                'password' => 'password',
                'role' => 'Comptabilité',
            ],
            [
                'name' => 'Surveillance',
                'email' => 'surveillance@esagnde.test',
                'password' => 'password',
                'role' => 'Surveillance',
            ],
            [
                'name' => 'Éditeur',
                'email' => 'editeur@esagnde.test',
                'password' => 'password',
                'role' => 'Éditeur',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make($userData['password']),
                ]
            );

            $user->syncRoles([$userData['role']]);
        }
    }
}