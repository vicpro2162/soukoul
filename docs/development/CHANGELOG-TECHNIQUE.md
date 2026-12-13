# Changelog technique — ESAG-NDE

## Intervention : Administration des utilisateurs et groupes d’accès M02 P1

- Date : 2026-12-13
- Version : non publiée
- Module : M02 — Accès et sécurité
- Exigences concernées : F-M02-04; CU-03; règle de gestion : rôles de groupe cumulés avec les rôles directs, comptes désactivés sans suppression.
- Statut : implémenté et validé par la suite automatisée locale.
- Branche Git : `develop`
- Commit associé : `d172acd` (`feat(admin): manage users and access groups`).
- Tag associé : aucun.

### 1. Travail effectué

- Création de comptes par le super-administrateur, affectation de rôles directs et de groupes, modification des comptes, réémission des identifiants provisoires et activation/désactivation réversible.
- Création, modification et suppression des groupes vides. Les rôles de groupe s’ajoutent dynamiquement aux rôles directs pour les contrôles de rôles et permissions; une synchronisation de groupe n’écrase jamais les affectations directes.
- Ajout de la première connexion administrative par e-mail et mot de passe provisoire expirant après 24 heures; le changement de mot de passe est obligatoire. Le parcours étudiant reste distinct.
- Protection du dernier super-administrateur actif, interdiction d’auto-désactivation, interdiction d’attribuer le super-administrateur à un groupe et conservation des groupes/roles utilisés.

### 2. Fichiers créés

- `app/Models/AccessGroup.php` — modèle du groupe d’accès et relations vers les utilisateurs et rôles.
- `app/Http/Controllers/Admin/UserManagementController.php` — liste paginée, création/modification, activation et renvoi d’identifiants.
- `app/Http/Controllers/Admin/AccessGroupController.php` — gestion des groupes et de leurs rôles hérités.
- `app/Http/Controllers/Admin/FirstLoginController.php` — première connexion et changement du mot de passe provisoire des comptes non étudiants.
- `app/Http/Requests/SaveManagedUserRequest.php` et `SaveAccessGroupRequest.php` — autorisation et validation des comptes, groupes et rôles sélectionnés.
- `app/Http/Middleware/EnsureUserIsActive.php` — fermeture des sessions de comptes désactivés à leur prochaine requête.
- `app/Mail/TemporaryAccountCredentials.php` et `resources/views/emails/accounts/temporary-credentials.blade.php` — envoi échappé des identifiants provisoires.
- `database/migrations/2026_12_13_155712_create_access_groups_tables_and_add_user_activation.php` — schéma des groupes, pivots et état actif des comptes.
- `resources/js/Pages/Admin/Users/Index.jsx`, `Admin/Groups/Index.jsx` et `Admin/FirstLogin.jsx` — interfaces Inertia des comptes, groupes et première connexion administrative.
- `tests/Feature/Admin/UserManagementTest.php`, `AccessGroupManagementTest.php`, `tests/Feature/Authorization/GroupRoleInheritanceTest.php` et `tests/Feature/Auth/AdministrativeFirstLoginTest.php` — tests des parcours et règles de CU-03.

### 3. Fichiers modifiés

- `app/Models/User.php` — rôle effectif, permissions héritées des groupes et attribut d’activation.
- `app/Http/Requests/Auth/LoginRequest.php` et `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — authentification provisoire des comptes administratifs sans altérer la connexion initiale étudiante.
- `app/Http/Middleware/RequireStudentFirstLoginCompletion.php` — aiguillage vers le bon parcours de première connexion.
- `app/Http/Controllers/Auth/NewPasswordController.php` — confirmation de l’e-mail lors d’une réinitialisation réussie.
- `app/Http/Controllers/Admin/RolePermissionController.php` — protection des rôles utilisés par les groupes et compte des utilisateurs héritant d’un rôle.
- `bootstrap/app.php` et `routes/web.php` — alias activation, routes et protections d’accès par rôle et permission.
- `resources/js/Pages/Dashboard/Admin.jsx` — liens d’accès aux interfaces de gestion.
- `tests/Feature/Authorization/RolePermissionManagementTest.php` — non-suppression d’un rôle encore affecté à un groupe.
- `docs/development/ARCHITECTURE.md`, `ROADMAP.md`, `DECISIONS-TECHNIQUES.md`, `CHANGELOG.md` — état M02 CU-03 et décisions documentés.

### 4. Fichiers supprimés

- Aucun.

### 5. Base de données

- Migration ajoutée : `access_groups` (nom unique, description), `access_group_user` (utilisateurs-groupes), `access_group_role` (groupes-rôles), `users.is_active` (actif par défaut).
- Les tables d’accès de groupe possèdent des clés étrangères avec suppression en cascade et des clés/index de pivot.
- Aucune suppression définitive de compte ni modification de données historiques n’est effectuée.

### 6. Tests

- `php artisan test --compact` — réussi : 70 tests, 432 assertions.
- `npm run build` — réussi.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `git diff --check` — réussi; routes d’administration vérifiées avec `php artisan route:list --path=admin --except-vendor`.

### 7. Sécurité

- Les opérations de gestion exigent la combinaison du rôle super-administrateur et de la permission dédiée.
- Les requêtes valident les rôles du garde `web`; les groupes ne peuvent hériter du rôle super-administrateur.
- Les comptes désactivés ne peuvent pas ouvrir une session et les sessions existantes sont interrompues à la prochaine requête protégée.
- Les mots de passe temporaires ne sont jamais renvoyés dans l’interface; seul le courriel les contient. Les contenus du courriel sont échappés par Blade.
- L’audit des opérations sensibles et la MFA restent hors périmètre.

### 8. État final

- Le CU-03 permet la gestion des comptes et groupes d’accès avec héritage cumulatif des rôles, désactivation réversible et changement obligatoire des identifiants temporaires.
- Aucune suppression de compte n’est proposée; la suppression d’un groupe est bloquée tant qu’il a des membres.
- Validation effectuée dans l’environnement de tests SQLite; la migration reste à exécuter dans la base locale MySQL après vérification/sauvegarde habituelle.
- Aucun tag n’est applicable à cette tranche. Le commit local sera indiqué après sa création; aucun push n’est effectué.

## Intervention : Administration des rôles et permissions M02 P1

- Date : 2026-12-14
- Version : non publiée
- Module : M02 — Accès et sécurité
- Exigences concernées : F-M02-02, F-M02-03; CU-02; contrôles d’accès des parcours M05 et M06 déjà implémentés.
- Statut : implémenté et testé sur SQLite; migration de données locale à exécuter après sauvegarde habituelle.
- Branche Git : `develop`
- Commit associé : `9266631` (`feat(admin): manage roles and permissions`).
- Tag associé : aucun.

### 1. Travail effectué

- Ajout d’une interface super-administrateur pour créer des rôles personnalisés, modifier leurs permissions et supprimer les rôles personnalisés non attribués.
- Mise en place d’un catalogue central de permissions par module, avec des attributions initiales alignées sur les acteurs et cas d’utilisation connus.
- Protection du rôle super-administrateur et des identifiants des rôles système; validation stricte des permissions choisies.
- Les routes d’admission séparent consultation, examen et inscription; la gestion de la structure pédagogique exige sa permission de gestion.
- Migration des affectations et permissions de `editeur` vers le rôle canonique `communication`. Si les deux rôles existent, leurs affectations et permissions sont réunies.
- La migration de renommage est volontairement non réversible automatiquement, car une fusion de rôles ne permet pas de reconstituer sans ambiguïté les affectations antérieures.

### 2. Fichiers créés

- `config/access_control.php` — catalogue canonique des rôles, permissions, libellés et droits initiaux.
- `app/Http/Controllers/Admin/RolePermissionController.php` — lecture et opérations de gestion des rôles.
- `resources/js/Pages/Admin/Roles/Index.jsx` — interface de gestion et d’affectation des permissions.
- `resources/js/Pages/Dashboard/Communication.jsx` — page d’accueil minimale pour le rôle Communication canonique.
- `database/seeders/AccessControlSeeder.php` — création idempotente du catalogue et des droits initiaux.
- `database/migrations/2026_12_14_000000_migrate_editeur_role_to_communication.php` — migration préservant les affectations lors du renommage/fusion.
- `tests/Feature/Authorization/RolePermissionManagementTest.php` — contrôle d’accès, cycle de vie des rôles et catalogue.
- `tests/Feature/Authorization/CommunicationRoleMigrationTest.php` — vérification de la fusion d’affectations et permissions.

### 3. Fichiers modifiés

- `bootstrap/app.php` — enregistrement du middleware Spatie `permission`.
- `routes/web.php` — routes admin protégées et permissions appliquées aux admissions/structure pédagogique; route de compatibilité éditeur.
- `app/Support/RedirectByRole.php` — redirection vers le dashboard Communication avec le nom canonique.
- `database/seeders/RoleAndUserSeeder.php` et `DatabaseSeeder.php` — remplacement du rôle éditeur et ajout du seeder d’accès.
- `resources/js/Pages/Dashboard/Admin.jsx` — lien vers la gestion des rôles.
- `routes/web.php` — route de dashboard Communication servie par le nouveau composant.
- `tests/Feature/AcademicStructureTest.php` et `AdmissionWorkflowTest.php` — attribution des permissions nécessaires aux scénarios autorisés.
- `tests/Feature/Authorization/RoleAndUserSeederTest.php` — vérification du rôle canonique.
- `tests/Feature/Authorization/RoleAccessTest.php` — vérification du dashboard Communication et de sa route de compatibilité.
- `docs/development/ARCHITECTURE.md`, `ROADMAP.md`, `DECISIONS-TECHNIQUES.md` et `CHANGELOG.md` — documentation du modèle et de l’avancement.

### 4. Fichiers supprimés

- Aucun.

### 5. Base de données

- Migration de données : `editeur` → `communication`, avec fusion des tables Spatie `model_has_roles` et `role_has_permissions` en cas de doublon.
- Aucun changement structurel du schéma.
- Le seeder `AccessControlSeeder` crée les permissions du catalogue et les droits initiaux; il doit être exécuté après le déploiement.

### 6. Tests

- `php artisan test` — réussi : 55 tests, 346 assertions.
- `npm run build` — réussi.
- Pint et `git diff --check` — réussis.

### 7. Sécurité

- Seul un super-administrateur possédant `roles.manage` accède à l’interface.
- Les rôles système ne peuvent être supprimés; le rôle super-administrateur ne peut être modifié; les rôles personnalisés attribués à un utilisateur ne peuvent pas être supprimés.
- Les permissions reçues par requête sont limitées au catalogue connu.
- Les contrôles de permission complètent les contrôles de rôle sur les opérations concernées. L’isolation par ressource des futurs modules reste requise.

### 8. État final

- Le super-administrateur peut administrer les rôles et permissions dans l’interface, et les contrôles d’accès des admissions et du catalogue pédagogique utilisent la matrice.
- La gestion des utilisateurs/groupes (CU-03), les mots de passe provisoires, la MFA et le journal d’audit ne sont pas inclus dans cette tranche.
- Pour activer les permissions et convertir les anciennes affectations en base : exécuter `php artisan migrate`, puis `php artisan db:seed --class=AccessControlSeeder`.

## Intervention : Tableau de bord étudiant M09 P1

- Date : 2026-12-13
- Version : non publiée
- Module : M09 — Espace étudiant
- Exigences concernées : F-M09-01; CU-35.
- Statut : implémenté et testé.
- Branche Git : `develop`
- Commit associé : `e86f2a1` (`feat(student): implement student dashboard`).
- Tag associé : aucun.

### 1. Travail effectué

- Le tableau de bord affiche le matricule et l’adresse du compte étudiant connecté, ainsi que ses inscriptions, leur formation, niveau, année académique et date.
- Les inscriptions sont chargées depuis la fiche liée au compte authentifié; aucun identifiant fourni par le navigateur ne sert à choisir l’étudiant.
- Un état explicatif s’affiche si le compte a le rôle étudiant mais qu’aucune fiche étudiant n’y est associée.
- Les notes, emplois du temps, soldes et annonces ne sont pas inclus, car leurs données métier ne sont pas encore implémentées.

### 2. Fichiers créés

- `app/Http/Controllers/Student/StudentDashboardController.php` — charge la fiche et les inscriptions du compte étudiant courant.
- `tests/Feature/StudentDashboardTest.php` — vérifie l’isolation des données par compte et l’état sans fiche.

### 3. Fichiers modifiés

- `routes/web.php` — relie la route protégée du dashboard au contrôleur étudiant.
- `resources/js/Pages/Dashboard/Etudiant.jsx` — affiche l’identité étudiante et les inscriptions.
- `docs/development/ARCHITECTURE.md` — décrit le flux et les données affichées.
- `docs/development/ROADMAP.md` — marque CU-35/F-M09-01 terminé sans déclarer M09 complet.
- `CHANGELOG.md` — résume l’évolution fonctionnelle.
- `docs/development/CHANGELOG-TECHNIQUE.md` — consigne l’intervention et ses validations.

### 4. Fichiers supprimés

- Aucun.

### 5. Base de données

- Aucune migration; les tables `students`, `student_enrollments`, `academic_years`, `classes` et `formations` existantes sont lues en lecture seule.

### 6. Tests

- `php artisan test --compact tests/Feature/StudentDashboardTest.php tests/Feature/Authorization/RoleAccessTest.php` — réussi, 5 tests et 39 assertions.
- `npm run build` — réussi.
- Pint et `git diff --check` — réussis.

### 7. Sécurité

- L’accès reste limité au rôle `etudiant`; la fiche est obtenue via le compte authentifié. Les tests vérifient qu’un étudiant ne reçoit pas les inscriptions d’un autre.

### 8. État final

- Le dashboard affiche les données d’inscription existantes et gère explicitement l’absence de fiche.
- Les notes, moyennes, décisions, emploi du temps, solde et annonces restent à développer dans leurs modules respectifs.

## Intervention : Correction du rendu du courriel de statut d’admission

- Date : 2026-12-13
- Version : non publiée
- Module : M05 — Admissions
- Exigences concernées : notification du candidat lors d’un changement de statut.
- Statut : corrigé et testé.
- Branche Git : `develop`
- Commit associé : `aa9eae4` (`fix(admissions): render status emails safely`).
- Tag associé : aucun.

### 1. Travail effectué

- Le modèle du courriel exposait le message public sous le nom `$message`, déjà réservé par Laravel dans le rendu des vues e-mail. La collision provoquait une erreur `htmlspecialchars()` au moment d’enregistrer un statut.
- Le champ a été renommé `publicMessage` dans le mailable et dans le template Blade.
- Les tests rendent désormais les courriels avec et sans message public afin de détecter cette régression.

### 2. Fichiers créés

- Aucun.

### 3. Fichiers modifiés

- `app/Mail/AdmissionStatusUpdated.php` — expose le texte facultatif sous le nom `publicMessage`.
- `resources/views/emails/admissions/status-updated.blade.php` — rend le nouveau nom de variable.
- `tests/Feature/AdmissionWorkflowTest.php` — vérifie le rendu du statut et du message public.
- `docs/development/CHANGELOG-TECHNIQUE.md` — consigne le correctif et sa validation.

### 4. Fichiers supprimés

- Aucun.

### 5. Base de données

- Aucune migration ni modification du schéma.
- Lors de l’erreur signalée, le changement de statut vers « En examen » et son historique avaient déjà été enregistrés; le rendu du courriel avait échoué ensuite.

### 6. Tests

- `php artisan test --compact tests/Feature/AdmissionWorkflowTest.php` — réussi, 9 tests et 105 assertions.
- Pint et `git diff --check` — réussis.

### 7. Sécurité

- Les permissions et validations existantes ne changent pas. Le message public continue d’être échappé par Blade.

### 8. État final

- Les courriels de changement de statut se rendent correctement, avec ou sans message public.
- La notification de la transition qui avait échoué avant ce correctif n’a pas été envoyée; le dossier concerné est déjà à l’état « En examen ».

## Intervention : Données de démonstration locales pour les admissions

- Date : 2026-12-13
- Version : non publiée
- Module : M05 — Admissions et M06 — Structure pédagogique
- Exigences concernées : vérification locale du formulaire, du suivi de candidature et de l’espace secrétariat.
- Statut : implémenté et testé; données de démonstration ajoutées à la base locale.
- Branche Git : `develop`
- Commit associé : `4299c2f` (`feat(admissions): add local demo seeder`).
- Tag associé : aucun.

### 1. Travail effectué

- Ajout d’un seeder local idempotent pour une année académique, une formation et un niveau publiés, ainsi qu’un dossier fictif déjà vérifié et soumis.
- Le dossier de démonstration utilise un e-mail réservé au domaine `.test` et un code de suivi de démonstration; le code est stocké uniquement sous forme d’empreinte HMAC.
- Le seeder quitte sans créer de catalogue ni de candidature en production. Les enregistrements existants ne sont pas écrasés.
- Le seeder est appelé par `DatabaseSeeder`; exécution possible avec `php artisan db:seed --no-interaction`.

### 2. Fichiers créés

- `database/seeders/AdmissionDemoSeeder.php` — crée le catalogue publié et un dossier de préinscription testable par le candidat et le secrétariat.
- `tests/Feature/AdmissionDemoSeederTest.php` — vérifie le suivi, l’accès au secrétariat, l’idempotence et l’absence de données en production.

### 3. Fichiers modifiés

- `database/seeders/DatabaseSeeder.php` — ajoute le seeder de démonstration après la création des rôles et comptes locaux.
- `docs/development/CHANGELOG-TECHNIQUE.md` — consigne l’intervention et son périmètre.

### 4. Fichiers supprimés

- Aucun.

### 5. Base de données

- Aucune migration; les données sont créées dans les tables existantes `academic_years`, `formations`, `classes`, `admission_applications` et `admission_application_histories`.

### 6. Tests

- `php artisan test --compact tests/Feature/AdmissionDemoSeederTest.php` — réussi, 2 tests et 38 assertions.
- `php artisan test --compact tests/Feature/AdmissionWorkflowTest.php` — réussi, 9 tests et 104 assertions.
- Pint et `git diff --check` — réussis.

### 7. Sécurité

- Le seeder refuse de créer les données de démonstration en production.
- Le code de suivi de démonstration est haché avec le service de suivi existant; seuls les noms et adresses fictifs `.test` sont utilisés.

### 8. État final

- Le catalogue local et un dossier vérifié sont disponibles pour tester le formulaire, le suivi public et l’examen par le secrétariat.
- Les données de démonstration ne réalisent pas l’étape de confirmation e-mail réelle; le test de cette étape reste le dépôt d’une nouvelle candidature avec un service e-mail configuré.

## Intervention : Socle P1 de préinscription et d’admission

- Date : 2026-12-13
- Version : non publiée
- Module : M05 — Admissions; intégration avec M02 — Accès et sécurité et M06 — Structure pédagogique
- Exigences concernées : parcours P1 demandé; divergence assumée avec F-M05-01/CU-15 et RG-03/D-01 du cahier, qui prévoient un compte candidat préalable. Les autres références détaillées sont à rapprocher du cahier complet.
- Statut : implémenté et testé; validation finale réussie.
- Branche Git : `develop`
- Commit associé : `65e555c` (`feat(admissions): implement pre-registration workflow`) et `7407b9e` (`fix(admissions): shorten history index for MySQL`).
- Tag associé : aucun.

### 1. Travail effectué

- Ajout du dépôt public de préinscription sans compte candidat, avec choix de l’année et d’une formation/niveau publiés.
- Les réponses publiques de dépôt restent identiques qu’une candidature active ou clôturée existe ou non, afin de ne pas divulguer son existence.
- Vérification obligatoire de l’adresse par lien signé d’une heure; renvoi générique et limité pour les confirmations en attente.
- Ajout d’un code de suivi de huit caractères (`A-Z`, `2-9`), remis par e-mail. La base conserve une empreinte HMAC-SHA-256 liée à `APP_KEY`, et non le code en clair.
- Ajout de la consultation privée du statut par code, de l’historique des transitions et du dépôt de pièces complémentaires demandé par le secrétariat.
- Implémentation des états Soumis, À compléter, En examen, Accepté et Refusé, avec état interne Inscrit après conversion. Les changements et messages sont historisés; le candidat ne peut pas reprendre lui-même l’examen.
- Ajout des pages de traitement du secrétariat, des notifications e-mail et du téléchargement de pièces réservé au rôle `secretariat`.
- Après acceptation, conversion transactionnelle du dossier en compte, rôle étudiant, fiche et inscription. Matricule `AAAA-NNNN`, compteur verrouillé par année académique.
- Ajout d’un mot de passe provisoire unique, transmis par e-mail et valable 24 heures. Première connexion forcée : confirmation de l’adresse vérifiée et choix d’un nouveau mot de passe; ensuite, connexion par e-mail. La réinitialisation par lien permet aussi de terminer la première connexion après expiration.
- Ajout de commentaires courts en français pour les règles métier non évidentes; organisation des contrôleurs et pages par rôle pour les espaces concernés.
- Les pièces sont facultatives au dépôt initial; PDF/JPEG/PNG, 10 Mo maximum par fichier, sur le disque privé Laravel. Le suivi expire 12 mois après une décision finale; un refus libère l’adresse pour une nouvelle demande sur la même année.
- Les choix métier et l’écart au cahier sont documentés dans `DECISIONS-TECHNIQUES.md`. Après autorisation, les migrations ont été appliquées à la base locale `esag_nde`; aucune table ou donnée n’a été supprimée.
- Le nom de l’index de l’historique a été raccourci pour respecter la limite MySQL de 64 caractères. Une exécution partielle a été réparée en ajoutant l’index manquant et en enregistrant la migration, sans supprimer la table.

### 2. Fichiers créés

**Contrôleurs, validation, modèles et services**

- `app/Http/Controllers/Admissions/PublicAdmissionController.php` — affichage, dépôt, confirmation d’adresse et renvoi de vérification.
- `app/Http/Controllers/Admissions/AdmissionTrackingController.php` — vérification du code, consultation et dépôt des pièces demandées.
- `app/Http/Controllers/Secretariat/AdmissionApplicationController.php` — liste, examen, téléchargements, conversion et renvoi d’identifiants.
- `app/Http/Controllers/Student/FirstLoginController.php` — confirmation des identifiants étudiants à la première connexion.
- `app/Http/Middleware/RequireStudentFirstLoginCompletion.php` — bloque les routes métier tant que les identifiants provisoires ne sont pas remplacés.
- `app/Http/Requests/StoreAdmissionApplicationRequest.php` — validation des préinscriptions et pièces initiales.
- `app/Http/Requests/UploadAdmissionAttachmentsRequest.php` — autorisation par session/code et validation des pièces demandées.
- `app/Http/Requests/ReviewAdmissionApplicationRequest.php` — validation du statut et du message du secrétariat.
- `app/Http/Requests/CompleteStudentCredentialsRequest.php` — validation de l’e-mail confirmé et du nouveau mot de passe.
- `app/Models/AdmissionApplication.php` — dossier et états de candidature.
- `app/Models/AdmissionApplicationHistory.php` — historique des statuts.
- `app/Models/AdmissionAttachment.php` — métadonnées des pièces privées.
- `app/Models/Student.php` — fiche étudiant et matricule.
- `app/Models/StudentEnrollment.php` — inscription d’un étudiant à une classe et année.
- `app/Services/Admissions/AdmissionWorkflow.php` — transitions autorisées, historique et durée de suivi.
- `app/Services/Admissions/TrackingCodeService.php` — génération et empreinte des codes.
- `app/Services/Admissions/StudentEnrollmentService.php` — conversion transactionnelle, compteur annuel et identifiants provisoires.
- `app/Services/Admissions/AttachmentStorageService.php` — stockage privé et nettoyage si l’écriture en base échoue.

**Courriels, interfaces, migrations et tests**

- `app/Mail/AdmissionTrackingCode.php` — confirmation d’adresse et code de suivi.
- `app/Mail/AdmissionStatusUpdated.php` — notification de changement de statut.
- `app/Mail/StudentTemporaryCredentials.php` — transmission des identifiants provisoires.
- `resources/views/emails/admissions/tracking-code.blade.php` — courriel de vérification et de suivi.
- `resources/views/emails/admissions/status-updated.blade.php` — courriel d’évolution du dossier.
- `resources/views/emails/students/temporary-credentials.blade.php` — courriel d’accès initial étudiant.
- `resources/js/Pages/Admissions/PreRegister.jsx` — formulaire public et renvoi de confirmation.
- `resources/js/Pages/Admissions/Track.jsx` — consultation par code et dépôt de pièces.
- `resources/js/Pages/Secretariat/Admissions/Index.jsx` — liste des dossiers pour le secrétariat.
- `resources/js/Pages/Secretariat/Admissions/Show.jsx` — examen, décision et conversion d’un dossier.
- `resources/js/Pages/Etudiant/FirstLogin.jsx` — confirmation de l’e-mail et remplacement du mot de passe provisoire.
- `resources/js/Pages/Dashboard/Secretariat.jsx` — accès du secrétariat à ses dossiers.
- `database/migrations/2026_12_13_125017_create_admission_applications_table.php` — table des dossiers et unicité année/adresse active.
- `database/migrations/2026_12_13_125028_create_admission_application_histories_table.php` — journal des changements.
- `database/migrations/2026_12_13_125036_create_admission_attachments_table.php` — métadonnées des pièces.
- `database/migrations/2026_12_13_125041_create_students_table.php` — fiches et matricules étudiants.
- `database/migrations/2026_12_13_125046_create_student_enrollments_table.php` — inscriptions annuelles.
- `database/migrations/2026_12_13_125110_add_student_credentials_to_users_table.php` — état et expiration des identifiants provisoires.
- `database/migrations/2026_12_13_125117_add_student_number_sequence_to_academic_years_table.php` — compteur annuel des matricules.
- `database/factories/AdmissionApplicationFactory.php` — dossiers d’admission pour les tests.
- `database/factories/AcademicYearFactory.php`, `FormationFactory.php`, `SchoolClassFactory.php` — données pédagogiques de test.
- `tests/Feature/AdmissionWorkflowTest.php` — tests du parcours, des rôles, des transitions, des pièces et de la première connexion.

### 3. Fichiers modifiés

- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — redirection immédiate vers la première connexion étudiant.
- `app/Http/Controllers/Auth/NewPasswordController.php` — finalise aussi l’état de première connexion après une réinitialisation autorisée.
- `app/Http/Requests/Auth/LoginRequest.php` et `resources/js/Pages/Auth/Login.jsx` — connexion provisoire par matricule, puis par e-mail.
- `app/Models/User.php` — relation étudiant, casts et masquage des marqueurs de première connexion.
- `app/Models/AcademicYear.php` — cast entier du compteur de matricules.
- `app/Models/Formation.php` et `app/Models/SchoolClass.php` — support des factories utilisées dans les tests.
- `app/Providers/AppServiceProvider.php` — limitation des dépôts/renvois par IP et adresse.
- `bootstrap/app.php` — alias du middleware de première connexion.
- `routes/auth.php` — permet la déconnexion pendant la première connexion, tout en protégeant les autres routes d’authentification.
- `routes/web.php` — routes publiques, étudiant et secrétariat, avec middlewares et limitation de débit.
- `resources/js/Pages/Welcome.jsx` — liens vers préinscription et suivi.
- `CHANGELOG.md`, `docs/development/ARCHITECTURE.md`, `ROADMAP.md` et `DECISIONS-TECHNIQUES.md` — état réel, architecture, décisions et périmètre restant.

### 4. Fichiers supprimés

Aucun fichier du projet n’a été supprimé. Les fichiers temporaires générés par l’installation de Laravel Boost ont été nettoyés et la dépendance temporaire retirée; les manifestes Composer ont retrouvé leur état initial.

### 5. Base de données

- Sept migrations additives ont été créées; aucune migration destructive.
- Après inspection du schéma, la migration Spatie déjà présente a été marquée comme exécutée (batch 2); les autres migrations M06/M05 ont ensuite été appliquées à la base locale.
- La migration `admission_application_histories` a échoué une première fois sur un nom d’index trop long. L’index raccourci a été ajouté à la table partielle et la migration a été enregistrée (batch 4); les migrations restantes se sont terminées (batch 5).
- `admission_applications` : année, classe, coordonnées, statut, empreinte du code, vérification e-mail, dates et message public; unicité de l’adresse active par année.
- `admission_application_histories` : états précédent/suivant, message, auteur et date.
- `admission_attachments` : disque/chemin privé, nom nettoyé, type MIME, taille et indicateur de pièce demandée.
- `students` : relation unique au compte et au dossier, matricule unique.
- `student_enrollments` : étudiant, classe, année; unicité étudiant/année.
- `users` : indicateur de changement obligatoire et expiration des identifiants provisoires.
- `academic_years` : compteur séquentiel des matricules.

### 6. Tests

- `php artisan test --compact tests/Feature/AdmissionWorkflowTest.php` — réussi : 9 tests, 104 assertions.
- `php artisan test --compact` — réussi : 43 tests, 217 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --format agent ...` — réussi sur les fichiers PHP M05 concernés.
- `composer validate --no-check-publish` — réussi.
- `php artisan route:list --name=admissions --no-ansi` — 13 routes d’admission et de secrétariat enregistrées.
- `php artisan migrate:status --no-ansi` — toutes les migrations marquées `Ran` après la réparation.
- `git diff --check` — réussi.
- Un lancement parallèle des deux suites a exposé une collision du répertoire de stockage factice; l’assertion globale concernée a été retirée, puis les deux suites ont passé séquentiellement.
- Les premiers essais ont aussi révélé un environnement sans GD et un état d’authentification de test; ceux-ci ont été corrigés sans ajouter de dépendance.

### 7. Sécurité

- Contrôle d’accès secrétariat au niveau des routes; les tests couvrent les refus aux invités et utilisateurs sans rôle, y compris le téléchargement.
- Réponse de dépôt générique pour limiter l’énumération des candidatures à partir d’une adresse e-mail.
- Code de suivi non stocké en clair; vérification e-mail signée; limitations de débit pour les demandes, téléchargements de code et consultations.
- Contrôles serveur des transitions, des formats/MIME/tailles, de l’adresse et du mot de passe; fichiers hors du disque public.
- Conversion et attribution de matricule transactionnelles; conflit d’adresse utilisateur bloqué; mots de passe hachés et temporaires expirables.
- Le canal de messagerie réel n’a pas été vérifié en environnement d’exploitation; les tests utilisent `Mail::fake()`.

### 8. État final

Fonctionnel et couvert par les tests ciblés : dépôt, confirmation e-mail, suivi par code, traitement du secrétariat, dépôt privé des pièces demandées, inscription après acceptation et première connexion étudiant.

Restant : valider le parcours sans compte candidat dans le cahier; réaliser les entretiens/tests de sélection et la messagerie de dossier; valider la matrice complète rôles/permissions; vérifier la configuration e-mail de déploiement. Le formulaire s’ouvre, mais le catalogue de la base locale est vide; ajouter une année et une formation/classe publiée pour pouvoir soumettre une préinscription. Aucun tag ni push n’est effectué.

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

## Intervention : Salles et salles par défaut des classes

- Date : 2026-12-13
- Version : non publiée
- Module : M06 — Structure pédagogique
- Exigences concernées : F-M06-02 / CU-23.
- Statut : gestion des salles et salle par défaut des classes implémentées et vérifiées; le module M06 reste en cours.
- Branche Git : `develop`
- Commit associé : aucun.
- Tag associé : aucun.

### 1. Travail effectué

- Ajout du catalogue de salles avec bâtiment, code et type (`salle` ou `laboratoire`); le couple bâtiment/code est unique.
- Ajout de la gestion des salles à la page de structure pédagogique et d’un sélecteur de salle par défaut lors de la création ou modification d’une classe.
- Protection contre la suppression d’une salle encore utilisée; vérification transactionnelle avant de l’associer à une classe.
- Mise à jour du seeder de démonstration pour fournir une salle à sa classe.

### 2. Fichiers créés

- `app/Models/Room.php` — modèle des salles et relation avec les classes qui l’utilisent par défaut.
- `app/Http/Requests/RoomRequest.php` — validation des champs et de l’unicité bâtiment/code.
- `database/migrations/2026_12_13_162643_create_rooms_table.php` — table `rooms` et contrainte unique bâtiment/code.
- `database/migrations/2026_12_13_162648_add_default_room_id_to_classes_table.php` — FK nullable et restrictive sur les classes existantes.

### 3. Fichiers modifiés

- `app/Models/SchoolClass.php` et `app/Http/Requests/SchoolClassRequest.php` — relation avec la salle par défaut et validation obligatoire dans l’interface.
- `app/Http/Controllers/Director/AcademicStructureController.php` et `routes/web.php` — partage des salles, opérations CRUD et protection des références.
- `resources/js/Pages/Dashboard/StructurePedagogique.jsx` — formulaires et listes des salles et salles par défaut.
- `database/seeders/AdmissionDemoSeeder.php` — création/réutilisation d’une salle de démonstration.
- `tests/Feature/AcademicStructureTest.php` — unicité bâtiment/code, types valides, salle obligatoire, et protection contre la suppression.
- `docs/development/ARCHITECTURE.md`, `DECISIONS-TECHNIQUES.md`, `ROADMAP.md` et `CHANGELOG.md` — état et décision M06 mis à jour.

### 4. Base de données

- La migration rend la FK nullable pour conserver les classes historiques; les formulaires de création et de modification exigent une salle.
- Les tests ont utilisé la base isolée du jeu de tests. Aucune migration n’a été lancée sur la base MySQL persistante.

### 5. Tests et vérifications

- `php artisan test --compact` — réussi : 71 tests, 455 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `php artisan route:list --name=academic-structure --no-ansi` — 16 routes index/CRUD confirmées.
- `git diff --check` — réussi.

### 6. État final

Fonctionnel et vérifié : CU-23 couvre les années, semestres, formations, classes et salles par défaut.

À faire ensuite : M06 CU-24, gestion des unités d’enseignement et des matières. Aucun commit, tag ou push n’a été réalisé pour cette intervention.

## Intervention : Unités d’enseignement et matières

- Date : 2026-12-13
- Version : non publiée
- Module : M06 — Structure pédagogique
- Exigences concernées : F-M06-03–04 / CU-24.
- Statut : gestion des UE et matières implémentée et vérifiée; le module M06 reste en cours.
- Décision métier : UE rattachées à une classe/niveau et à un semestre de parcours, confirmée par l’utilisateur (DT-010).
- Branche Git : `develop`
- Tag associé : aucun.

### 1. Travail effectué

- Ajout du CRUD des unités d’enseignement et des matières dans la page de structure pédagogique.
- Rattachement de chaque UE à une classe/niveau; semestre de parcours borné de 1 à 6.
- Validation des crédits comme entiers strictement positifs et des coefficients de matière comme décimaux (4,2) strictement positifs.
- Préservation de l’intégrité lors des suppressions : une classe avec UE et une UE avec matières ne peuvent pas être supprimées.
- Ajout d’UE et matière de démonstration au seeder local existant, sans exécution en production.

### 2. Fichiers créés

- `app/Models/TeachingUnit.php` et `app/Models/Subject.php` — modèles et relations des UE et matières.
- `app/Http/Requests/TeachingUnitRequest.php` et `SubjectRequest.php` — validation des champs et règles de CU-24.
- `app/Http/Controllers/Director/TeachingUnitController.php` et `SubjectController.php` — opérations CRUD.
- `database/migrations/2026_12_13_163948_create_teaching_units_table.php` et `2026_12_13_163953_create_subjects_table.php` — tables et clés étrangères restrictives.
- `tests/Feature/Director/TeachingUnitControllerTest.php` et `SubjectControllerTest.php` — règles, CRUD et suppression protégée.

### 3. Fichiers modifiés

- `app/Models/SchoolClass.php` — relation avec les UE.
- `app/Http/Controllers/Director/AcademicStructureController.php` — chargement groupé des UE/matières et protection de la suppression d’une classe.
- `routes/web.php` — routes protégées par `academic_structure.manage`.
- `resources/js/Pages/Dashboard/StructurePedagogique.jsx` — formulaires/listes UE et matières.
- `database/seeders/AdmissionDemoSeeder.php` et `tests/Feature/AdmissionDemoSeederTest.php` — données de démonstration et vérification de leur isolation en production.
- `tests/Feature/AcademicStructureTest.php` — affichage des données liées et protection des classes avec UE.
- Documentation d’architecture, décisions, feuille de route et changelogs.

### 4. Base de données

- Les migrations ajoutent `teaching_units` et `subjects`, avec des clés étrangères restrictives.
- Les tests ont utilisé la base isolée du jeu de tests. Aucune migration n’a été exécutée sur la base MySQL persistante.

### 5. Tests et vérifications

- `php artisan test --compact` — réussi : 78 tests, 515 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `php artisan route:list --name=academic-structure --no-ansi` — 22 routes de structure confirmées.
- `git diff --check` — réussi.

### 6. État final

Fonctionnel et vérifié : CU-24 permet de créer, modifier et supprimer les UE et matières, avec les règles de crédits, semestre et coefficient du cahier.

À faire ensuite : M06 CU-25, affectation des étudiants aux classes. Aucun tag ni push n’a été effectué pour cette intervention.

## Intervention : Inscriptions annuelles des étudiants aux classes

- Date : 2026-12-13
- Version : non publiée
- Module : M06 — Structure pédagogique
- Exigence concernée : F-M06-05 / CU-25.
- Statut : création et consultation des inscriptions annuelles implémentées et vérifiées.
- Décision métier : une affectation par étudiant/année, sans déplacement ni suppression; réinscription l’année suivante crée une ligne distincte (DT-011).
- Branche Git : `develop`
- Tag associé : aucun.

### 1. Travail effectué

- Ajout du formulaire de réinscription annuelle des étudiants à une classe et de la liste des affectations existantes.
- Réutilisation de `student_enrollments` et de son unicité étudiant/année; aucune migration n’a été nécessaire.
- Le flux d’admission conserve l’inscription initiale; la structure pédagogique ajoute les inscriptions des années ultérieures.
- Les données de paiement ne sont pas collectées dans ce module. Les montants indiqués par l’utilisateur (40 000 FCFA en première année, 20 000 FCFA pour la réinscription en deuxième année) sont réservés au module M10; les règles des années ultérieures devront être confirmées.

### 2. Fichiers créés

- `app/Http/Controllers/Director/StudentEnrollmentController.php` — création transactionnelle d’une inscription annuelle avec verrouillage de l’étudiant.
- `app/Http/Requests/StudentEnrollmentRequest.php` — validation des identifiants et refus d’un doublon annuel.
- `tests/Feature/Director/StudentEnrollmentControllerTest.php` — réinscription d’une année ultérieure, blocage du doublon et affichage des inscriptions.

### 3. Fichiers modifiés

- `app/Http/Controllers/Director/AcademicStructureController.php` — partage des étudiants et inscriptions avec projections limitées aux données nécessaires.
- `routes/web.php` — route de création protégée par `academic_structure.manage`.
- `resources/js/Pages/Dashboard/StructurePedagogique.jsx` — formulaire et historique non modifiable/supprimable des inscriptions.
- `docs/development/ARCHITECTURE.md`, `DECISIONS-TECHNIQUES.md`, `ROADMAP.md`, `CHANGELOG.md` — documentation CU-25 et règle de réinscription.

### 4. Tests et vérifications

- `php artisan test --compact` — réussi : 80 tests, 539 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `php artisan route:list --name=academic-structure --no-ansi` — 23 routes de structure confirmées.
- `git diff --check` — réussi.

### 5. État final

Fonctionnel et vérifié : un étudiant peut être inscrit dans une classe pour une nouvelle année, sans doublon et sans modifier les années précédentes.

À faire ensuite : M06 CU-26, affectation des matières aux professeurs par classe. Aucun tag ni push n’a été effectué pour cette intervention.

## Intervention : Affectation des matières aux professeurs

- Date : 2026-12-13
- Version : non publiée
- Module : M06 — Structure pédagogique
- Exigence concernée : F-M06-06 / CU-26.
- Statut : affectation modifiable d’un professeur par matière implémentée et vérifiée.
- Décision métier : un professeur par matière/classe à la fois; un professeur peut recevoir plusieurs matières (DT-012).
- Branche Git : `develop`
- Tag associé : aucun.

### 1. Travail effectué

- Ajout du catalogue des affectations dans la page de structure pédagogique.
- Ajout d’une table d’affectation avec une contrainte unique sur la matière; la classe est déterminée par l’UE parente.
- Validation que le professeur sélectionné est un compte actif avec rôle direct ou hérité de professeur.
- Modification et retrait de l’affectation; suppression d’une matière affectée refusée tant que son affectation existe.

### 2. Fichiers créés

- `app/Models/TeachingAssignment.php` — relation entre matière et compte professeur.
- `app/Http/Requests/TeachingAssignmentRequest.php` — validation de l’unicité et du statut/rôle du compte.
- `app/Http/Controllers/Director/TeachingAssignmentController.php` — création, modification et retrait d’une affectation.
- `database/migrations/2026_12_13_171106_create_teaching_assignments_table.php` — clés étrangères restrictives et unicité matière.
- `tests/Feature/Director/TeachingAssignmentControllerTest.php` — CRUD, unicité, compte actif, rôle direct ou hérité.

### 3. Fichiers modifiés

- `app/Models/Subject.php` et `app/Models/User.php` — relations vers l’affectation.
- `app/Http/Controllers/Director/AcademicStructureController.php` — chargement groupé des professeurs et affectations.
- `app/Http/Controllers/Director/SubjectController.php` — protection des matières affectées.
- `routes/web.php` et `resources/js/Pages/Dashboard/StructurePedagogique.jsx` — routes protégées et interface.
- `tests/Feature/Director/SubjectControllerTest.php` — protection contre la suppression d’une matière affectée.
- Documentation d’architecture, décisions, feuille de route et changelogs.

### 4. Tests et vérifications

- `php artisan test --compact` — réussi : 84 tests, 592 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `php artisan route:list --name=academic-structure --no-ansi` — 26 routes de structure confirmées.
- `git diff --check` — réussi.

### 5. État final

Fonctionnel et vérifié : les matières d’une classe peuvent être affectées à un professeur actif, puis réaffectées ou désaffectées par la direction.

À faire ensuite : fonctions avancées de structure pédagogique M06, puis les modules M07–M12. Aucun tag ni push n’a été effectué pour cette intervention.

## Intervention : Tableau de bord du directeur M06 CU-27

- Date : 2026-12-13
- Version : non publiée
- Module : M06 — Structure pédagogique
- Exigence concernée : F-M06-07 / CU-27.
- Statut : implémenté et validé par la suite automatisée locale.
- Branche Git : `develop`
- Tag associé : aucun.

### 1. Travail effectué

- Remplacement de la page d’accueil statique du directeur par un tableau de bord pédagogique.
- Ajout du sélecteur d’année académique; l’effectif et sa répartition sont filtrés selon l’année explicitement choisie.
- Affichage des formations, classes, professeurs actifs (rôle direct ou hérité) et matières affectées/non affectées.
- Protection du paramètre d’année par validation serveur et maintien de l’accès réservé au rôle directeur.

### 2. Fichiers créés

- `app/Http/Controllers/Director/DirectorDashboardController.php` — validation du filtre et calcul des indicateurs.
- `tests/Feature/Director/DirectorDashboardControllerTest.php` — résultats filtrés, état initial, année invalide et contrôle du rôle.

### 3. Fichiers modifiés

- `app/Models/SchoolClass.php` — relation aux inscriptions annuelles pour agréger les effectifs sans charger les inscriptions.
- `routes/web.php` — raccordement du dashboard au contrôleur dédié, en conservant le middleware de rôle.
- `resources/js/Pages/Dashboard/Directeur.jsx` — sélecteur d’année, indicateurs, tableau de répartition et lien vers la structure pédagogique.
- `docs/development/ARCHITECTURE.md`, `DECISIONS-TECHNIQUES.md`, `ROADMAP.md`, `CHANGELOG.md` — architecture, choix utilisateur et avancement.

### 4. Tests et vérifications

- `php artisan test --compact tests/Feature/Director/DirectorDashboardControllerTest.php` — réussi : 4 tests, 59 assertions.
- `php artisan test --compact` — réussi : 88 tests, 651 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `php artisan route:list --name=directeur.dashboard --no-ansi` — route dédiée confirmée.
- `git diff --check` — réussi.

### 5. État final

Fonctionnel et vérifié : les effectifs sont filtrés par année sélectionnée et les indicateurs transversaux respectent les rôles directs/hérités et l’état actif. Aucune migration n’est nécessaire pour cette tranche; la base MySQL persistante n’a pas été modifiée.

## Intervention : Planification hebdomadaire des séances M07 CU-28

- Date : 2026-12-13
- Version : non publiée
- Module : M07 — Emploi du temps
- Exigences concernées : CU-28; planifier une séance de cours, TD ou TP avec classe, matière/professeur, jour, heures et salle.
- Statut : implémenté et validé par les tests fonctionnels ciblés et le build frontend.
- Branche Git : `develop`
- Tag associé : aucun.

### 1. Travail effectué

- Ajout du planning par semestre académique, avec création de séances répétées chaque semaine du lundi au samedi.
- Validation du professeur actif affecté à une matière de la classe choisie; la salle par défaut est proposée et peut être remplacée.
- Refus des chevauchements de classe, professeur ou salle, tout en permettant les séances adjacentes.
- Protection des séances par rôle directeur académique et permission `timetable.manage`; les opérations concurrentes de planification verrouillent le semestre et les ressources concernées.
- Protection des séances déjà planifiées contre la suppression des ressources et le déplacement de leur matière vers une autre UE.

### 2. Fichiers créés

- `app/Http/Controllers/Director/TeachingSessionController.php` — consultation et création transactionnelle des séances.
- `app/Http/Requests/StoreTeachingSessionRequest.php` — validation des données et cohérence classe/matière/professeur.
- `app/Models/TeachingSession.php` — modèle du créneau récurrent et ses relations.
- `database/migrations/2026_12_13_175023_create_teaching_sessions_table.php` — stockage des séances et index de recherche/conflit.
- `resources/js/Pages/Director/Timetable/Index.jsx` — filtre par semestre, formulaire et liste des séances.
- `tests/Feature/Director/TeachingSessionControllerTest.php` — création, validation, conflits, permissions et protection des ressources planifiées.

### 3. Fichiers modifiés

- `app/Models/Semester.php`, `Room.php`, `SchoolClass.php` et `TeachingAssignment.php` — relations vers les séances.
- `app/Http/Controllers/Director/AcademicStructureController.php` et `TeachingAssignmentController.php` — protection des ressources utilisées.
- `app/Http/Controllers/Director/SubjectController.php` — empêche le déplacement d’une matière ayant des séances planifiées.
- `routes/web.php` et `resources/js/Pages/Dashboard/Directeur.jsx` — routes protégées et accès au planning depuis le dashboard.
- `docs/development/ARCHITECTURE.md`, `DECISIONS-TECHNIQUES.md` et `ROADMAP.md` — architecture, règles décidées et état d’avancement.

### 4. Tests et vérifications

- `php artisan test --compact tests/Feature/Director/TeachingSessionControllerTest.php` — réussi : 10 tests, 70 assertions.
- `php artisan test --compact` — réussi : 98 tests, 721 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `php artisan route:list --name=timetable --no-ansi` — routes de consultation et création confirmées.
- `git diff --check` — réussi.

### 5. État final

Le planning hebdomadaire M07 CU-28 est fonctionnel et vérifié sur SQLite. La migration a été créée mais n’a pas été exécutée sur la base MySQL locale. Le regroupement de classes et les autres fonctions du module M07 restent à réaliser. Aucun tag ni push n’a été effectué.

## Intervention : Consultation des emplois du temps en grille hebdomadaire M07 CU-31

- Date : 2026-12-13
- Version : non publiée
- Module : M07 — Emploi du temps
- Exigence concernée : F-M07-05 / CU-31; consultation par l’étudiant, le professeur et le directeur académique.
- Statut : implémenté et validé par la suite automatisée locale.
- Branche Git : `develop`
- Tag associé : aucun.

### 1. Travail effectué

- Ajout d’une grille hebdomadaire commune avec séances regroupées du lundi au samedi.
- Création de parcours en lecture seule pour étudiant et professeur, avec sélection d’un semestre disponible.
- Restriction des données : l’étudiant voit uniquement les classes de ses inscriptions pour l’année du semestre; le professeur voit uniquement ses propres affectations; le directeur voit toutes les séances.
- Remplacement de la liste de séances du directeur par la grille partagée et ajout d’un accès depuis les dashboards étudiant et professeur.
- Le composant de dashboard professeur manquant pour la route existante a été ajouté avec un accès au planning; les autres fonctions M08 restent à faire.
- CU-29 (regroupement de classes) est reporté à la demande de l’utilisateur faute de critères métier dans le cahier. La détection des conflits CU-30 est déjà appliquée à la création des séances CU-28.

### 2. Fichiers créés

- `app/Http/Controllers/Student/TimetableController.php` et `Professor/TimetableController.php` — consultation filtrée selon le compte connecté.
- `app/Support/WeeklyTimetablePresenter.php` — requête ordonnée et structure de données partagée.
- `resources/js/Components/WeeklyTimetable.jsx` et `ReadOnlyWeeklyTimetable.jsx` — grille et page de consultation réutilisables.
- `resources/js/Pages/Etudiant/Timetable/Index.jsx`, `Professeur/Timetable/Index.jsx` et `Dashboard/Professeur.jsx` — pages par acteur et accès au planning.
- `tests/Feature/Timetable/WeeklyTimetableTest.php` — isolation étudiant/professeur, accès directeur et rôles requis.

### 3. Fichiers modifiés

- `app/Http/Controllers/Director/TeachingSessionController.php` — réutilisation de la représentation des séances et ajout du jour ISO pour la grille.
- `routes/web.php` — routes de consultation protégées par rôle pour les espaces étudiant et professeur.
- `resources/js/Pages/Director/Timetable/Index.jsx` et `Dashboard/Etudiant.jsx` — affichage de la grille et liens de navigation.
- `docs/development/ARCHITECTURE.md`, `DECISIONS-TECHNIQUES.md` et `ROADMAP.md` — portées d’accès, report CU-29 et avancement.

### 4. Tests et vérifications

- `php artisan test --compact tests/Feature/Timetable/WeeklyTimetableTest.php tests/Feature/Director/TeachingSessionControllerTest.php` — réussi : 14 tests, 131 assertions.
- `php artisan test --compact` — réussi : 102 tests, 782 assertions.
- `npm run build` — réussi avec Vite 8.4.2.
- `vendor/bin/pint --dirty --format agent` — réussi.
- `php artisan route:list --name=timetable --no-ansi` — routes de consultation directeur, étudiant et professeur confirmées.
- `git diff --check` — réussi.

### 5. État final

La consultation hebdomadaire est disponible dans les trois espaces et les requêtes sont filtrées par inscription ou affectation. Aucune migration n’est nécessaire. CU-29 demeure reporté; CU-32, les autres fonctions M07 et les fonctions restantes M08–M12 restent à développer. Aucun tag ni push n’a été effectué.
