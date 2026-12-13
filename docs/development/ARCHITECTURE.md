# Architecture — ESAG-NDE

## État actuel

L’application suit la structure conventionnelle Laravel :

- `routes/web.php` déclare les routes web et applique les middlewares `auth` et `role`.
- `app/Http/Controllers` traite les requêtes; `app/Http/Requests` valide notamment l’authentification.
- `app/Models/User.php` représente le compte et utilise Spatie Laravel Permission pour les rôles.
- `app/Http/Middleware/EnsureUserHasRole.php` protège les dashboards par rôle.
- `app/Support/RedirectByRole.php` choisit le tableau de bord correspondant; sans rôle, la destination est l’accueil public.
- Les migrations sous `database/migrations` définissent actuellement le socle Laravel et les tables Spatie.
- Inertia transmet les pages Laravel vers React/JSX sous `resources/js/Pages`; Vite construit les ressources frontend.

Le dépôt ne possède pas encore de domaine métier, de services/politiques dédiés, ni de routes API pour les modules scolaires. Le rôle d’accès aux dashboards ne remplace pas les autorisations par ressource qui devront protéger les dossiers personnels.

## Parcours prévu pour la préinscription (non implémenté)

1. Le visiteur accède au site public et soumettra une préinscription.
2. Le système remettra un code alphanumérique de suivi à l’écran et par e-mail.
3. Le candidat utilisera ce code pour consulter le statut de son dossier.
4. Après acceptation, le système créera le compte étudiant et son numéro étudiant officiel.
5. À la première connexion, l’étudiant remplacera son identifiant de connexion par son adresse e-mail et changera son mot de passe provisoire.

Les contrôles de confidentialité, l’expiration/limitation du code, les transitions détaillées de statut et les modalités de remise du mot de passe restent à concevoir avant la réalisation du module M05.
