# Architecture — ESAG-NDE

## État actuel

L’application suit la structure conventionnelle Laravel :

- `routes/web.php` déclare les routes web et applique les middlewares `auth` et `role`.
- `app/Http/Controllers` traite les requêtes; `app/Http/Requests` valide notamment l’authentification.
- `app/Models/User.php` représente le compte et utilise Spatie Laravel Permission pour les rôles.
- `app/Http/Middleware/EnsureUserHasRole.php` protège les dashboards par rôle.
- `app/Support/RedirectByRole.php` choisit le tableau de bord correspondant; sans rôle, la destination est l’accueil public.
- `app/Models/AcademicYear.php`, `Semester.php`, `Formation.php` et `SchoolClass.php` modélisent le premier catalogue pédagogique.
- `app/Http/Controllers/Director/AcademicStructureController.php` et les routes `academic-structure.*` donnent à la direction académique les opérations de gestion du catalogue.
- `app/Http/Controllers/Admissions` gère les préinscriptions publiques et le suivi par code; `app/Http/Controllers/Secretariat` gère l’examen et l’inscription; `app/Http/Controllers/Student` gère la première connexion et le tableau de bord étudiant.
- `app/Http/Controllers/Admin/RolePermissionController.php` et `resources/js/Pages/Admin/Roles/Index.jsx` administrent les rôles et les permissions, sous les contrôles super-administrateur et permission `roles.manage`.
- `config/access_control.php` est le catalogue central des rôles, permissions, libellés et attributions initiales; `AccessControlSeeder` l’installe sans supprimer les permissions ajoutées manuellement aux rôles.
- `app/Services/Admissions` contient le workflow partagé, le stockage privé des pièces, la génération des codes et la conversion en compte étudiant.
- Les pages Inertia sont regroupées par parcours dans `resources/js/Pages/Admissions`, `Secretariat/Admissions` et `Etudiant`; les vues d’e-mails sont dans `resources/views/emails`.
- Les migrations sous `database/migrations` définissent le socle Laravel, les tables Spatie et le début du domaine pédagogique.
- Inertia transmet les pages Laravel vers React/JSX sous `resources/js/Pages`; Vite construit les ressources frontend.

Les dashboards restent contrôlés par rôle. Les actions implémentées de gestion des admissions et de la structure pédagogique vérifient également leurs permissions dédiées; les futurs modules devront ajouter leurs propres permissions et politiques d’accès aux ressources scolaires. Les contrôles de rôle ne remplacent pas les autorisations par ressource qui doivent protéger les dossiers personnels.

## Accès et sécurité M02 — rôles et permissions P1

- Spatie Laravel Permission gère les rôles, permissions et affectations cumulatives; un utilisateur peut conserver plusieurs rôles directs.
- Le catalogue de permissions s’appuie sur CU-02/CU-03 et prévoit aussi les actions attendues des modules futurs. Les droits initiaux sont limités aux cas d’usage de chaque acteur; le super-administrateur reçoit l’ensemble des permissions du catalogue.
- Les routes de traitement des admissions distinguent consultation, examen et inscription. La gestion de la structure pédagogique requiert `academic_structure.manage`.
- Le rôle système `editeur` est migré vers `communication`; les affectations et permissions existantes sont conservées.
- La gestion des utilisateurs/groupes, l’héritage des rôles de groupe, la MFA et le journal d’audit restent à implémenter.

## Catalogue pédagogique implémenté

- Une année académique possède un libellé et une période.
- Les semestres 1 et 2 sont liés à une année et leurs dates doivent se trouver dans cette période.
- Les formations possèdent un nom et un état publié/brouillon.
- Les classes/niveaux sont liés à une formation, sans année portée par la classe, et possèdent un état publié/brouillon.
- La gestion se fait dans `Dashboard/StructurePedagogique`, réservée au rôle directeur académique.
- Les salles, UE, matières, affectations, inscriptions et données d’admission ne sont pas incluses dans cette tranche.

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
