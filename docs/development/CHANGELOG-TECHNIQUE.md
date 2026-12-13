# Changelog technique — ESAG-NDE

## Intervention : Stabilisation P1 des accès et des comptes de démonstration

- Date : 2026-12-13
- Version : non publiée
- Module : M02 — Accès et sécurité; règles préalables au M05 — Admissions
- Exigences concernées : comportement des utilisateurs sans rôle, contrôle d’accès par rôle, sécurité des comptes de démonstration et parcours de préinscription décrit par le demandeur. Les identifiants F-Mxx/CU-xx/RG-xx exacts restent à recouper au cahier complet avant l’implémentation M05.
- Statut : complété pour les protections et tests P1; parcours d’admission documenté uniquement, non implémenté.
- Branche Git : `develop`
- Commit associé : `81409c8` (`fix(auth): secure P1 role access and demo seeding`)
- Tag associé : aucun.

### 1. Travail effectué

- Le comportement validé pour un utilisateur connecté sans rôle est le retour à l’accueil public, sans accès à un dashboard métier.
- Le test de connexion existant a été aligné sur cette règle.
- Des tests vérifient l’accès étudiant autorisé, le refus aux utilisateurs sans rôle ou avec un autre rôle, ainsi que la redirection des visiteurs non authentifiés vers la connexion.
- Le seeder continue de créer les rôles en production, mais n’y crée plus les comptes de démonstration qui utilisent des mots de passe connus.
- Le parcours communiqué pour les admissions a été consigné : code de suivi alphanumérique affiché à l’écran et envoyé par e-mail; compte étudiant créé après acceptation; numéro étudiant permanent; remplacement de l’identifiant de connexion par l’e-mail et changement du mot de passe provisoire lors de la première connexion.
- Aucune page, migration ou fonctionnalité du module M05 n’a été développée dans cette intervention.

### 2. Fichiers créés

- `tests/Feature/Authorization/RoleAccessTest.php` — tests d’accès aux routes protégées par rôle.
- `tests/Feature/Authorization/RoleAndUserSeederTest.php` — vérifie qu’en production les rôles existent et qu’aucun compte de démonstration n’est créé.
- `docs/development/ARCHITECTURE.md` — décrit l’architecture actuellement observée et distingue le parcours admissions prévu de ce qui est implémenté.
- `docs/development/DECISIONS-TECHNIQUES.md` — consigne les règles de redirection et le parcours candidat/étudiant, ainsi que les décisions encore ouvertes.
- `docs/development/ROADMAP.md` — suit les résultats P1 et les étapes non réalisées.
- `CHANGELOG.md` — résumé non publié de l’intervention.
- `docs/development/CHANGELOG-TECHNIQUE.md` — présent rapport technique.

### 3. Fichiers modifiés

- `tests/Feature/Auth/AuthenticationTest.php` — attend maintenant la redirection `/` pour un utilisateur sans rôle, conformément au comportement choisi.
- `database/seeders/RoleAndUserSeeder.php` — conserve la création des rôles et saute les comptes de démonstration lorsque l’environnement est en production.

### 4. Fichiers supprimés

Aucun.

### 5. Base de données

- Aucune migration créée ou modifiée.
- Aucun changement de schéma.
- Les tests utilisent les tables existantes `users`, `roles` et `model_has_roles`.

### 6. Tests

- `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php` — réussi : 4 tests, 8 assertions.
- `php artisan test --compact tests/Feature/Authorization` — réussi : 4 tests, 7 assertions.
- `vendor/bin/pint --format agent database/seeders/RoleAndUserSeeder.php tests/Feature/Auth/AuthenticationTest.php tests/Feature/Authorization/RoleAccessTest.php tests/Feature/Authorization/RoleAndUserSeederTest.php` — réussi.
- `php artisan test` — réussi : 29 tests, 68 assertions.
- `composer validate --no-check-publish` — réussi.
- `git diff --check` — réussi.
- Une première exécution du test du seeder a rencontré la confirmation interactive de Laravel en environnement de production. Le test a été corrigé pour appeler directement le seeder; les exécutions ciblée et complète suivantes passent.

### 7. Sécurité

- Le seeder ne crée plus de comptes de démonstration partageant un mot de passe connu en production; les rôles restent disponibles.
- Les tests couvrent les refus d’accès à un dashboard étudiant pour un utilisateur non autorisé.
- Le flux futur devra utiliser un mot de passe provisoire propre au compte, stocké haché et changé dès la première connexion. Son canal de remise, sa durée de validité et sa récupération restent à définir.
- La matrice de permissions, les accès aux ressources individuelles, le MFA et les journaux d’audit ne font pas partie de cette implémentation P1.

### 8. État final

Fonctionnel et vérifié : redirection des utilisateurs sans rôle vers l’accueil, contrôles d’accès de la route étudiant couverts par tests, protection du seeder de démonstration en production.

À faire : arbitrer les rôles multiples, les permissions et la correspondance « éditeur/communication »; préciser les règles restantes du code de suivi et des comptes étudiants; implémenter ensuite M05 avec ses migrations, notifications, suivi de statut, validation de candidature et changement obligatoire du mot de passe.
