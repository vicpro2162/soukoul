# Architecture — ESAG-NDE

## État actuel

L’application suit la structure conventionnelle Laravel :

- `routes/web.php` déclare les routes web et applique les middlewares `auth` et `role`.
- `app/Http/Controllers` traite les requêtes; `app/Http/Requests` valide notamment l’authentification.
- `app/Models/User.php` représente le compte et utilise Spatie Laravel Permission pour les rôles.
- `app/Http/Middleware/EnsureUserHasRole.php` protège les dashboards par rôle.
- `app/Support/RedirectByRole.php` choisit le tableau de bord correspondant; sans rôle, la destination est l’accueil public.
- `app/Models/AcademicYear.php`, `Semester.php`, `Formation.php`, `SchoolClass.php`, `Room.php`, `TeachingUnit.php` et `Subject.php` modélisent le catalogue pédagogique.
- `app/Http/Controllers/Director/AcademicStructureController.php` et les routes `academic-structure.*` donnent à la direction académique les opérations de gestion du catalogue.
- `app/Http/Controllers/Director/DirectorDashboardController.php` alimente le tableau de bord de direction avec les indicateurs M06 et la répartition des inscriptions pour l’année sélectionnée.
- `app/Http/Controllers/Admissions` gère les préinscriptions publiques et le suivi par code; `app/Http/Controllers/Secretariat` gère l’examen et l’inscription; `app/Http/Controllers/Student` gère la première connexion et le tableau de bord étudiant.
- `app/Http/Controllers/Admin/RolePermissionController.php` et `resources/js/Pages/Admin/Roles/Index.jsx` administrent les rôles et les permissions, sous les contrôles super-administrateur et permission `roles.manage`.
- `app/Http/Controllers/Admin/UserManagementController.php` et `AccessGroupController.php` administrent les comptes et les groupes d’accès; les routes exigent le rôle super-administrateur ainsi que `users.manage` ou `groups.manage`.
- `app/Models/AccessGroup.php` représente les groupes d’accès, distincts des groupes/classes pédagogiques; `User::effectiveRoles()` cumule les rôles directs et ceux hérités des groupes sans réécrire les affectations directes.
- `resources/js/Pages/Admin/Users/Index.jsx` et `Admin/Groups/Index.jsx` fournissent les interfaces de gestion; le compte administrateur créé reçoit un identifiant e-mail et un mot de passe provisoire transmis par courriel.
- `app/Http/Controllers/Admin/FirstLoginController.php` et `RequireStudentFirstLoginCompletion` imposent aux comptes administratifs de changer leur mot de passe provisoire; le parcours étudiant conserve sa page et sa confirmation d’adresse distinctes.
- `EnsureUserIsActive` vérifie l’activation à chaque requête authentifiée protégée et ferme la session d’un compte désactivé.
- `config/access_control.php` est le catalogue central des rôles, permissions, libellés et attributions initiales; `AccessControlSeeder` l’installe sans supprimer les permissions ajoutées manuellement aux rôles.
- `app/Services/Admissions` contient le workflow partagé, le stockage privé des pièces, la génération des codes et la conversion en compte étudiant.
- Les pages Inertia sont regroupées par parcours dans `resources/js/Pages/Admissions`, `Secretariat/Admissions` et `Etudiant`; les vues d’e-mails sont dans `resources/views/emails`.
- Les migrations sous `database/migrations` définissent le socle Laravel, les tables Spatie et le début du domaine pédagogique.
- Inertia transmet les pages Laravel vers React/JSX sous `resources/js/Pages`; Vite construit les ressources frontend.

Les dashboards restent contrôlés par rôle. Les actions implémentées de gestion des admissions et de la structure pédagogique vérifient également leurs permissions dédiées; les futurs modules devront ajouter leurs propres permissions et politiques d’accès aux ressources scolaires. Les contrôles de rôle ne remplacent pas les autorisations par ressource qui doivent protéger les dossiers personnels.

## Accès et sécurité M02 — P1

- Spatie Laravel Permission gère les rôles, permissions et affectations cumulatives; un utilisateur peut conserver plusieurs rôles directs.
- Le catalogue de permissions s’appuie sur CU-02/CU-03 et prévoit aussi les actions attendues des modules futurs. Les droits initiaux sont limités aux cas d’usage de chaque acteur; le super-administrateur reçoit l’ensemble des permissions du catalogue.
- Les routes de traitement des admissions distinguent consultation, examen et inscription. La gestion de la structure pédagogique requiert `academic_structure.manage`.
- Le rôle système `editeur` est migré vers `communication`; les affectations et permissions existantes sont conservées.
- CU-03 permet au super-administrateur de créer et modifier les comptes, de leur attribuer des rôles directs et des groupes, de créer/modifier des groupes et d’activer ou désactiver les comptes.
- Les rôles attribués à un groupe s’ajoutent aux rôles directs pour les contrôles d’accès; un rôle super-administrateur ne peut pas être hérité d’un groupe.
- La désactivation est réversible; la suppression de compte n’est pas proposée. Un groupe ne peut être supprimé que lorsqu’il n’a plus de membres.
- Un compte créé par l’administration utilise son adresse e-mail et reçoit un mot de passe provisoire de 24 heures à remplacer à la première connexion. Le parcours des étudiants reste distinct.
- La MFA (CU-04) et le journal d’audit (CU-05) restent à implémenter.

## Catalogue pédagogique implémenté

- Une année académique possède un libellé et une période.
- Les semestres 1 et 2 sont liés à une année et leurs dates doivent se trouver dans cette période.
- Les formations possèdent un nom et un état publié/brouillon.
- Les classes/niveaux sont liés à une formation, sans année portée par la classe, et possèdent un état publié/brouillon.
- Les salles ont un bâtiment, un code et un type (`salle` ou `laboratoire`); le couple bâtiment/code est unique.
- Chaque nouvelle classe ou classe modifiée dans l’interface doit avoir une salle par défaut. La FK demeure nullable pour les classes historiques, et une salle référencée ne peut pas être supprimée.
- Une UE est rattachée à une classe/niveau et au numéro de semestre de parcours (1 à 6); elle porte des crédits entiers strictement positifs.
- Les matières appartiennent à une UE et portent un coefficient décimal (4,2) strictement positif. Les suppressions d’UE utilisées par des matières et de classes ayant des UE sont refusées.
- Chaque matière possède au plus un professeur affecté; l’affectation est modifiable et le professeur peut recevoir plusieurs matières. Seuls les comptes actifs ayant le rôle professeur, directement ou via un groupe, sont proposés.
- `StudentEnrollment` associe un étudiant à une classe et à une année académique; la contrainte unique étudiant/année permet une nouvelle inscription lors d’une année ultérieure, sans modifier l’affectation historique.
- La direction peut ajouter une inscription annuelle, mais pas la déplacer ou la supprimer depuis cette interface. La conversion d’admission conserve son inscription initiale.
- La gestion se fait dans `Dashboard/StructurePedagogique`, réservée au rôle directeur académique.
- Le tableau de bord directeur (`Dashboard/Directeur`) affiche les effectifs par année sélectionnée, les classes, formations, professeurs actifs et l’état global des affectations de matières. Une année doit être choisie explicitement; les indicateurs de structure non liés à une année restent globaux.
- Le planning directeur (`Director/Timetable/Index`) crée et liste les séances hebdomadaires du semestre sélectionné. `TeachingSessionController` vérifie la cohérence classe/matière/professeur et les conflits de classe, professeur et salle; les routes exigent le rôle directeur académique et `timetable.manage`.
- `Student/TimetableController` et `Professor/TimetableController` exposent la consultation des séances; l’étudiant est limité à ses classes inscrites pour l’année du semestre, le professeur à ses affectations. `WeeklyTimetablePresenter` fournit la représentation partagée et `WeeklyTimetable` rend la grille commune.
- Les opérations financières et les autres éléments M06/M08 restent à réaliser.

## Espace étudiant M09 — tableau de bord P1

- La route `etudiant.dashboard` est réservée au rôle étudiant et rend la page `Dashboard/Etudiant`.
- `StudentDashboardController` récupère la fiche étudiant à partir du compte authentifié, puis ses inscriptions liées, triées par date.
- Le tableau affiche le matricule, l’adresse du compte, la formation, le niveau, l’année académique et la date d’inscription.
- Les données d’un autre compte ne sont pas consultées; un compte étudiant sans fiche associée reçoit un état explicatif.
- Les notes, l’emploi du temps, le solde, les annonces et les autres éléments M09 ne sont pas fournis par les modules actuels.

## Admissions M05 — socle P1 implémenté

1. Le candidat dépose une préinscription publique sans compte préalable et confirme son adresse par un lien signé envoyé par e-mail.
2. Après confirmation, un code de suivi de huit caractères (A–Z et 2–9) permet de consulter le statut et l’historique du dossier. Seule son empreinte HMAC est conservée.
3. Le secrétariat traite les dossiers avec les états Soumis, À compléter, En examen, Accepté et Refusé. Les transitions et messages publics sont historisés; le candidat peut déposer les pièces demandées.
4. Les pièces PDF/JPEG/PNG (10 Mo maximum chacune) sont conservées sur le disque privé et leur téléchargement est réservé au secrétariat.
5. Après acceptation, la conversion crée transactionnellement le compte, le rôle étudiant, la fiche étudiant et l’inscription. Le matricule suit le format `AAAA-NNNN`.
6. Le mot de passe provisoire est unique et expire après 24 heures. À la première connexion, l’étudiant confirme l’adresse e-mail déjà vérifiée et choisit un nouveau mot de passe; ensuite, la connexion utilise l’e-mail.

Après une décision finale, le suivi reste disponible pendant 12 mois. Un dossier refusé libère l’adresse pour une nouvelle préinscription dans la même année. Les règles et la divergence avec F-M05-01/CU-15 et RG-03/D-01 du cahier sont consignées dans `DECISIONS-TECHNIQUES.md`; le cahier reste à harmoniser. Les entretiens, la messagerie de dossier et les autres éléments M05 non inclus dans ce socle demeurent à réaliser.
