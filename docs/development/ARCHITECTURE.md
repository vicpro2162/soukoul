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
- Les migrations sous `database/migrations` définissent le socle Laravel, les tables Spatie et le début du domaine pédagogique.
- Inertia transmet les pages Laravel vers React/JSX sous `resources/js/Pages`; Vite construit les ressources frontend.

Le dépôt ne possède pas encore de routes API ni de politiques d’accès aux ressources scolaires. Le rôle de directeur académique protège la gestion du catalogue, mais le contrôle de rôle ne remplace pas les autorisations par ressource qui devront protéger les dossiers personnels.

## Catalogue pédagogique implémenté

- Une année académique possède un libellé et une période.
- Les semestres 1 et 2 sont liés à une année et leurs dates doivent se trouver dans cette période.
- Les formations possèdent un nom et un état publié/brouillon.
- Les classes/niveaux sont liés à une formation, sans année portée par la classe, et possèdent un état publié/brouillon.
- La gestion se fait dans `Dashboard/StructurePedagogique`, réservée au rôle directeur académique.
- Les salles, UE, matières, affectations, inscriptions et données d’admission ne sont pas incluses dans cette tranche.

## Parcours de préinscription retenu (non implémenté)

1. Le candidat soumettra une préinscription publique sans compte préalable.
2. Le système remettra un code alphanumérique de suivi à l’écran et par e-mail.
3. Le candidat utilisera ce code pour consulter le statut de son dossier.
4. Après acceptation, le système créera le compte étudiant et son matricule officiel.
5. À la première connexion avec le matricule et un mot de passe provisoire, l’étudiant remplacera son identifiant de connexion par son adresse e-mail et changera son mot de passe.

Ce parcours choisi diffère du scénario M05 et de D-01 actuellement écrits dans le cahier; cette divergence est consignée dans `DECISIONS-TECHNIQUES.md`. Les contrôles de confidentialité, l’expiration/limitation du code, les transitions détaillées de statut et les modalités de remise du mot de passe restent à concevoir avant la réalisation de M05.
