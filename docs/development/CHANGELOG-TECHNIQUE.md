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

## Intervention : Socle minimal de structure pédagogique

- Date : 2026-12-13
- Version : non publiée
- Module : M06 — Structure pédagogique
- Exigences concernées : F-M06-01 et F-M06-02; CU-22 et CU-23. Périmètre réduit aux années/semestres et au catalogue formations/classes; les salles par défaut de CU-23 sont reportées.
- Statut : socle CRUD implémenté et testé; le module M06 complet reste en cours.
- Branche Git : `develop`
- Commit associé : `96117eb` (`feat(academic-structure): manage academic catalog`)
- Tag associé : aucun.

### 1. Travail effectué

- Ajout du CRUD réservé au directeur académique pour les années académiques, leurs semestres, les formations et les classes/niveaux.
- Les semestres sont numérotés 1 ou 2, uniques par année et leurs dates doivent se trouver dans la période de l’année.
- Les formations et classes peuvent être enregistrées en brouillon ou publiées. Un niveau de classe appartient à une formation; la classe n’est pas liée à une année, conformément au modèle du cahier.
- La suppression d’une année avec semestres ou d’une formation avec classes est refusée avec un message explicite.
- Mise à jour des décisions M05 pour consigner le choix du parcours sans compte candidat préalable. Ce parcours diffère de F-M05-01/CU-15 et de RG-03/D-01 du cahier; la source fonctionnelle doit être révisée/validée avant M05.

### 2. Fichiers créés

- `app/Models/AcademicYear.php` — modèle d’année académique et relation avec les semestres.
- `app/Models/Semester.php` — modèle de semestre et relation avec l’année.
- `app/Models/Formation.php` — modèle de formation et relation avec les classes.
- `app/Models/SchoolClass.php` — modèle de classe/niveau associé à une formation.
- `app/Http/Controllers/Director/AcademicStructureController.php` — lecture et opérations CRUD du catalogue.
- `app/Http/Requests/AcademicYearRequest.php` — validation des années et conservation de la période des semestres existants.
- `app/Http/Requests/SemesterRequest.php` — validation du numéro, des dates et de l’année parente.
- `app/Http/Requests/FormationRequest.php` — validation du nom et de l’état de publication.
- `app/Http/Requests/SchoolClassRequest.php` — validation de la formation, du niveau et de l’état de publication.
- `database/migrations/2026_12_13_072145_create_academic_years_table.php` — table `academic_years`.
- `database/migrations/2026_12_13_072147_create_semesters_table.php` — table `semesters`, FK restrictive et unicité année/numéro.
- `database/migrations/2026_12_13_072150_create_formations_table.php` — table `formations`.
- `database/migrations/2026_12_13_072151_create_school_classes_table.php` — table `classes`, FK restrictive et unicité formation/niveau.
- `resources/js/Pages/Dashboard/StructurePedagogique.jsx` — formulaires et listes de gestion du catalogue.
- `tests/Feature/AcademicStructureTest.php` — tests d’autorisation, CRUD, publication et contraintes.

### 3. Fichiers modifiés

- `routes/web.php` — routes nommées CRUD protégées par `auth` et le rôle `directeur-academique`.
- `resources/js/Pages/Dashboard/Directeur.jsx` — lien vers la gestion de la structure.
- `docs/development/ARCHITECTURE.md` — architecture et schéma maintenant implémenté.
- `docs/development/DECISIONS-TECHNIQUES.md` — choix du parcours M05 et structure minimale M06.
- `docs/development/ROADMAP.md` — progression CU-22/CU-23 et fonctionnalités restantes.
- `CHANGELOG.md` — résumé non publié du socle M06.

### 4. Fichiers supprimés

Aucun.

### 5. Base de données

- Migrations additives créées; aucune migration exécutée sur une base persistante.
- `academic_years` : `label` unique, `start_date`, `end_date`.
- `semesters` : `academic_year_id`, `number`, dates; contrainte unique `(academic_year_id, number)`.
- `formations` : nom unique et booléen `is_published`.
- `classes` : `formation_id`, `level`, booléen `is_published`; contrainte unique `(formation_id, level)`.
- Les suppressions de parents référencés par les tables nouvellement créées sont restreintes.

### 6. Tests

- `php artisan test --compact tests/Feature/AcademicStructureTest.php` — réussi : 5 tests, 45 assertions.
- `php artisan test` — réussi : 34 tests, 113 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --format agent ...` — réussi sur les fichiers PHP M06 concernés.
- `composer validate --no-check-publish` — réussi.
- `php artisan route:list --name=academic-structure --no-ansi` — 13 routes CRUD/index confirmées.
- `git diff --check` — réussi; Git a signalé uniquement la conversion CRLF/LF attendue pour `Directeur.jsx`.

### 7. Sécurité

- Routes et opérations accessibles au directeur académique; CSRF fourni par le groupe de routes web.
- Validation serveur pour les dates, les clés étrangères, les doublons, les publications et les périodes semestre/année.
- Contraintes FK et refus explicite d’effacer les années/formations qui possèdent encore des enfants.
- Les pages M05 ne consomment pas encore ces catalogues; publication ne signifie pas que le parcours d’admission est disponible.

### 8. État final

Fonctionnel et vérifié : création, consultation, modification, publication et suppression contrôlée des années, semestres, formations et classes/niveaux par la direction académique.

À faire : salles par défaut, UE, matières, affectations et tableau de bord complet M06; puis M05 avec code de suivi, examen, conversion et création du compte étudiant. Aucun tag n’a été créé et aucun push n’a été effectué.
