# Décisions techniques — ESAG-NDE

## DT-001 — Parcours de préinscription et création du compte étudiant

- Date : 2026-12-13
- Statut : parcours choisi et socle P1 implémenté; cahier à harmoniser
- Décision :
  - Le candidat ne crée pas de compte avant l’acceptation. Il soumet une préinscription publique et suit son dossier avec un code de suivi alphanumérique (exemple fourni : `E26RP8`) envoyé par e-mail.
  - Un compte étudiant est créé après acceptation/validation du dossier.
  - Le numéro étudiant est la référence officielle et demeure inchangé. À la première connexion avec ce numéro et un mot de passe provisoire, l’étudiant doit remplacer son identifiant de connexion par son adresse e-mail et choisir un nouveau mot de passe.
- Cette règle remplace, pour le parcours retenu, le scénario actuel du cahier qui demande un compte candidat (F-M05-01/CU-15) et la conversion du compte existant (RG-03/D-01). Le cahier devra être révisé/validé pour que l’équipe dispose d’une source fonctionnelle cohérente.
- Sécurité : ne pas réutiliser un mot de passe commun pour tous les étudiants. Le mot de passe provisoire est propre au compte, stocké haché et envoyé à l’adresse vérifiée.
- Périmètre réalisé : préinscription, vérification e-mail, suivi par code, traitement secrétariat, conversion en compte/inscription, e-mails et changement obligatoire des identifiants à la première connexion. Entretiens et messagerie de dossier restent hors de ce socle.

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
- Statut : socle appliqué; complété par DT-009 pour les salles.
- Décision :
  - Une année académique possède un libellé et des dates de début/fin.
  - Chaque année possède au plus deux semestres numérotés 1 et 2, chacun avec ses dates, incluses dans celles de l’année.
  - Une formation possède un nom et un état de publication.
  - Une classe/niveau possède un libellé, appartient à une formation et possède un état de publication. Elle n’est pas liée directement à une année; l’année est sélectionnée séparément pour les candidatures/inscriptions.
- Périmètre initial limité aux années/semestres et au catalogue formations/classes. Les salles, UE, matières, affectations et tableau de bord sont maintenant couverts par DT-009 à DT-013.

## DT-005 — Suivi et traitement des préinscriptions

- Date : 2026-12-13
- Statut : implémenté dans le socle M05 P1
- Décision :
  - Le code contient huit caractères tirés de `A-Z` et `2-9`; seule son empreinte HMAC-SHA-256 associée à `APP_KEY` est stockée. Une vérification d’adresse e-mail est obligatoire avant le suivi.
  - Le lien de vérification est signé et expire après une heure. Le code est actif pendant le traitement, puis le suivi reste ouvert douze mois après une décision finale.
  - Les états visibles sont Soumis, À compléter, En examen, Accepté et Refusé; l’état interne Inscrit est enregistré après conversion.
  - Une seule demande active est permise par adresse vérifiée et année académique. Un refus libère cette adresse pour une nouvelle demande.
  - Les pièces initiales sont facultatives. PDF, JPEG et PNG sont acceptés jusqu’à 10 Mo par pièce; les pièces demandées par le secrétariat sont stockées sur le disque privé.
- Les réponses publiques de dépôt sont identiques qu’un dossier existe ou non, afin de ne pas révéler l’existence d’une candidature.
- Les transitions et dépôts de pièces sont historisés. Le candidat ne peut pas rétablir lui-même l’état En examen après avoir fourni des documents; le secrétariat doit agir.

## DT-006 — Identifiant étudiant et première connexion

- Date : 2026-12-13
- Statut : implémenté dans le socle M05 P1
- Décision :
  - Le matricule est généré au format `AAAA-NNNN`, avec un compteur protégé par verrouillage de l’année académique.
  - Le mot de passe provisoire est généré pour chaque compte, transmis par e-mail et valable 24 heures. Il est haché en base et le middleware impose la page de première connexion.
  - L’étudiant confirme l’adresse e-mail déjà vérifiée et choisit un nouveau mot de passe; après cette opération, l’authentification n’accepte que l’e-mail.
  - Si le mot de passe provisoire expire, le lien Laravel de réinitialisation reçu à l’adresse vérifiée permet d’établir un mot de passe et termine l’état de première connexion.
- Un conflit avec un e-mail déjà utilisé bloque la conversion; aucun compte existant n’est modifié ou rattaché automatiquement.

## DT-007 — Matrice d’accès M02 P1

- Date : 2026-12-13
- Statut : appliqué pour CU-02 et les actions métier déjà disponibles
- Décision :
  - Les permissions sont enregistrées par action et module dans `config/access_control.php`; les cumuls de rôles accordent l’union des droits.
  - Le super-administrateur possède toutes les permissions du catalogue et son rôle système ne peut pas être modifié ou supprimé depuis l’interface.
  - La matrice initiale associe les droits aux acteurs et aux cas d’utilisation du cahier. Elle inclut les permissions anticipées des modules à venir, sans déclarer ces modules comme implémentés.
  - Les rôles système ne peuvent pas être renommés, car leur identifiant est référencé par les contrôles d’accès et les tableaux de bord. Les rôles personnalisés peuvent être créés, modifiés et supprimés s’ils ne sont pas attribués.
  - `communication` devient le rôle canonique de l’acteur Communication. La migration reprend les affectations et permissions de `editeur`; elle est volontairement non réversible automatiquement afin de ne pas perdre l’origine de rôles fusionnés.
- Les routes de traitement des admissions distinguent consultation, examen et inscription; la gestion du catalogue pédagogique contrôle la permission dédiée.
- Périmètre restant : gestion des utilisateurs/groupes (CU-03), MFA (CU-04), journal d’audit (CU-05) et sécurisation par ressource des prochains modules.

## DT-008 — Comptes administratifs et groupes d’accès CU-03

- Date : 2026-12-13
- Statut : appliqué et couvert par les tests fonctionnels M02 P1.
- Décision :
  - Les groupes d’accès sont stockés dans `access_groups` et ses pivots dédiés. Ils ne réutilisent pas les tables pédagogiques `teams` ni les classes.
  - Les rôles directs restent dans Spatie `model_has_roles`; les rôles des groupes s’ajoutent dynamiquement aux rôles directs et participent aux contrôles de rôles et permissions.
  - Les groupes ne peuvent pas porter le rôle `super-administrateur`; celui-ci reste une affectation directe.
  - L’administration crée des comptes avec l’adresse e-mail comme identifiant et un mot de passe provisoire aléatoire, haché et valable 24 heures. Le premier accès exige un nouveau mot de passe; le parcours étudiant par matricule ne change pas.
  - Les comptes sont désactivés/réactivés plutôt que supprimés afin de préserver les références historiques. Un compte ne peut pas se désactiver lui-même; le dernier super-administrateur actif doit être conservé.
  - Un groupe ne peut être supprimé que s’il ne contient aucun membre. Les rôles utilisés directement ou par un groupe ne peuvent pas être supprimés.
- Conséquences :
  - Les routes de gestion exigent le rôle super-administrateur et leur permission dédiée (`users.manage` ou `groups.manage`).
  - Le contrôle d’activation met fin à une session désactivée à sa prochaine requête authentifiée.
  - L’expiration des identifiants provisoires peut être résolue par un nouvel envoi administrateur ou par la réinitialisation de mot de passe.
  - L’audit des changements de comptes et de groupes demeure dans le périmètre CU-05, non implémenté.

## DT-009 — Salles et salles par défaut M06 CU-23

- Date : 2026-12-13
- Statut : appliqué et couvert par les tests fonctionnels.
- Décision :
  - Une salle est identifiée par un bâtiment, un code et un type (`salle` ou `laboratoire`); bâtiment + code forme une clé unique.
  - Une nouvelle classe ou une classe modifiée par la gestion pédagogique doit avoir une salle par défaut.
  - La clé étrangère de salle reste nullable afin de conserver les classes historiques; une salle utilisée comme salle par défaut ne peut pas être supprimée.
  - La capacité et les autres caractéristiques non définies par le cahier ne sont pas ajoutées.

## DT-010 — Portée des unités d’enseignement M06 CU-24

- Date : 2026-12-13
- Statut : appliqué après confirmation de l’utilisateur.
- Décision :
  - Une UE est liée à une classe/niveau et à un semestre du parcours numéroté de 1 à 6.
  - Une matière appartient à une UE.
  - Les crédits sont des entiers strictement positifs; le coefficient d’une matière est un décimal (4,2) strictement positif, conformément au dictionnaire de données.
  - Aucune unicité de nom ou de code n’est ajoutée, car le cahier ne fixe pas cette règle.
  - Une UE ne peut être supprimée tant qu’elle contient des matières; une classe ne peut être supprimée tant qu’elle possède des UE.

## DT-011 — Réinscription annuelle M06 CU-25

- Date : 2026-12-13
- Statut : appliqué après confirmation de l’utilisateur; règles de paiement réservées à M10.
- Décision :
  - Une inscription relie un étudiant, une classe et une année académique. La contrainte existante interdit deux inscriptions du même étudiant pour la même année.
  - Une réinscription dans une année ultérieure crée une nouvelle inscription; une inscription existante n’est ni déplacée ni supprimée dans l’interface CU-25.
  - L’admission conserve la création automatique de l’inscription initiale.
  - L’utilisateur indique 40 000 FCFA pour la première année et 20 000 FCFA pour la réinscription en deuxième année. CU-25 ne collecte ni ne comptabilise ces paiements; ils seront traités dans M10. Les tarifs des années ultérieures restent à préciser avant M10.

## DT-012 — Affectation des matières aux professeurs M06 CU-26

- Date : 2026-12-13
- Statut : appliqué après confirmation de l’utilisateur.
- Décision :
  - Une matière rattachée à une classe a un seul professeur affecté à la fois; une affectation existante peut être modifiée ou retirée.
  - Un professeur peut recevoir plusieurs matières.
  - Seuls les comptes actifs ayant le rôle `professeur`, directement ou par héritage d’un groupe, peuvent être affectés.
  - L’affectation pointe vers la matière; la classe est déterminée par l’UE à laquelle la matière appartient. Aucun historique de changements n’est stocké dans cette tranche.

## DT-013 — Indicateurs du tableau de bord directeur M06 CU-27

- Date : 2026-12-13
- Statut : appliqué après confirmation de l’utilisateur.
- Décision :
  - Le tableau affiche l’effectif inscrit par année académique et sa répartition par classe, ainsi que le nombre global de formations, classes et professeurs actifs.
  - Il affiche également le nombre global de matières affectées et non affectées à un professeur.
  - L’utilisateur sélectionne explicitement l’année; aucune année active ou valeur par défaut n’est déduite.
  - Les indicateurs de structure et d’affectation sont globaux, car le catalogue des classes, matières et affectations n’est pas lié à une année académique dans le modèle actuel.

## DT-014 — Planification hebdomadaire des séances M07 CU-28

- Date : 2026-12-13
- Statut : appliqué et couvert par les tests fonctionnels locaux.
- Décision :
  - Une séance est un créneau récurrent chaque semaine pendant le semestre académique sélectionné; les jours permis vont du lundi au samedi.
  - Les types de séance sont cours, TD et TP. Chaque séance associe une classe, une matière avec professeur actif affecté, une salle, un jour et des heures de début/fin.
  - La salle par défaut de la classe est présélectionnée, mais peut être remplacée.
  - Les chevauchements sont refusés pour une même classe, un même professeur ou une même salle, dans le semestre et le jour concernés. Deux séances adjacentes sont permises.
  - La matière doit appartenir à la classe retenue. Aucun lien n’est déduit entre le semestre académique (1–2) et le semestre de parcours des UE (1–6), car le cahier ne définit pas cette correspondance.
  - Une matière déjà liée à une séance ne peut pas être déplacée vers une autre UE; un professeur affecté à une séance ne peut pas être modifié ou retiré. Les semestres et salles utilisés ne peuvent pas être supprimés.

## DT-015 — Portée de consultation des emplois du temps M07 CU-31

- Date : 2026-12-13
- Statut : appliqué et couvert par les tests fonctionnels locaux.
- Décision :
  - L’étudiant ne consulte que les séances des classes auxquelles il est inscrit pour l’année académique du semestre choisi.
  - Le professeur ne consulte que les séances de ses affectations pédagogiques.
  - Le directeur académique consulte toutes les séances du semestre choisi.
  - Le semestre est sélectionné explicitement; aucune période active n’est déduite.
  - Les trois parcours utilisent la même grille hebdomadaire et la même représentation des séances.

## DT-016 — Report du regroupement de classes M07 CU-29

- Date : 2026-12-13
- Statut : reporté à la demande de l’utilisateur.
- Décision : le regroupement de plusieurs classes dans une séance n’est pas implémenté dans cette tranche. Le cahier ne définit pas les critères d’éligibilité des classes; la fonctionnalité restera en attente d’une reprise explicite.

## Points différés

- Les affectations de fonctions/services administratifs ne sont pas modélisées comme des rôles. Une fois leur besoin détaillé dans le cahier, elles devront rester distinctes des rôles et permissions.
- Les permissions attachées à des fonctions/services administratifs ne doivent pas être confondues avec les rôles; leur modélisation sera traitée dans la gestion des utilisateurs/groupes.
