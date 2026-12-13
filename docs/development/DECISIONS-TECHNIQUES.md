# Décisions techniques — ESAG-NDE

## DT-001 — Parcours de préinscription et création du compte étudiant

- Date : 2026-12-13
- Statut : parcours choisi par le demandeur; flux à implémenter dans M05
- Décision :
  - Le candidat ne crée pas de compte avant l’acceptation. Il soumet une préinscription publique et suit son dossier avec un code de suivi alphanumérique (exemple fourni : `E26RP8`), affiché sur le site et envoyé par e-mail.
  - Un compte étudiant est créé après acceptation/validation du dossier.
  - Le numéro étudiant est la référence officielle et demeure inchangé. À la première connexion avec ce numéro et un mot de passe provisoire, l’étudiant doit remplacer son identifiant de connexion par son adresse e-mail et choisir un nouveau mot de passe.
- Cette règle remplace, pour le parcours retenu, le scénario actuel du cahier qui demande un compte candidat (F-M05-01/CU-15) et la conversion du compte existant (RG-03/D-01). Le cahier devra être révisé/validé pour que l’équipe dispose d’une source fonctionnelle cohérente.
- À préciser avant l’implémentation M05 : longueur et alphabet exacts du code, unicité/expiration et limitation des consultations, états et transitions détaillés du dossier, vérification de l’adresse e-mail, mode de remise du mot de passe provisoire, durée de validité de ce mot de passe et procédure de récupération.
- Sécurité : ne pas réutiliser un mot de passe commun pour tous les étudiants. Le mot de passe provisoire doit être propre au compte, stocké haché et remplacé dès la première connexion; le canal de remise reste à confirmer.
- Périmètre : cette décision documente le parcours; elle ne signifie pas que le formulaire, le suivi, l’envoi e-mail ou le compte étudiant sont déjà implémentés.

## DT-002 — Utilisateur sans rôle

- Date : 2026-12-13
- Statut : appliqué au comportement de redirection et couvert par un test de connexion
- Décision : après connexion, un utilisateur auquel aucun rôle n’est attribué retourne à `/` et reste authentifié; il ne reçoit pas d’accès à un dashboard protégé.
- Justification : les visiteurs et candidats suivent le parcours public; l’accès à l’espace étudiant ne commence qu’après acceptation et création du compte étudiant.

## DT-003 — Seeder des rôles et comptes de démonstration

- Date : 2026-12-13
- Statut : appliqué
- Décision : le seeder crée les rôles en production, mais ne crée jamais les comptes de démonstration en production.
- Justification : empêcher la création de comptes partageant un mot de passe de démonstration connu.

## DT-004 — Socle initial de structure pédagogique

- Date : 2026-12-13
- Statut : appliqué pour les années/semestres et le catalogue formations/classes
- Décision :
  - Une année académique possède un libellé et des dates de début/fin.
  - Chaque année possède au plus deux semestres numérotés 1 et 2, chacun avec ses dates, incluses dans celles de l’année.
  - Une formation possède un nom et un état de publication.
  - Une classe/niveau possède un libellé, appartient à une formation et possède un état de publication. Elle n’est pas liée directement à une année; l’année est sélectionnée séparément pour les candidatures/inscriptions.
- Périmètre limité : salles, unités d’enseignement, matières, affectations et tableau de bord académique restent à réaliser.

## Points différés

- La correspondance ou séparation entre les rôles « éditeur » et « communication » est reportée à la validation de la matrice des rôles.
- La politique d’attribution de plusieurs rôles à une même personne, ainsi que les permissions associées à chaque fonction/service, reste à définir.
