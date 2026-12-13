# Journal des modifications

## Non publié

- M02 P1 CU-03 (F-M02-04) : administration des comptes et groupes d’accès, héritage cumulatif des rôles, désactivation réversible et première connexion par mot de passe provisoire.
- M02 P1 CU-02 : interface super-administrateur de gestion des rôles et permissions, droits par module pour les actions existantes et migration du rôle `editeur` vers `communication`.
- Socle M05 P1 : préinscription publique, vérification d’e-mail, suivi par code, examen secrétariat, pièces privées, conversion en étudiant et première connexion obligatoire.
- Clarification du parcours de préinscription, suivi par code et création du compte étudiant après acceptation.
- Redirection des utilisateurs sans rôle vers l’accueil public.
- Protection du seeder contre la création de comptes de démonstration en production.
- Ajout de tests de contrôle d’accès par rôle.
- Ajout du socle de gestion des années académiques, semestres, formations et classes/niveaux par la direction académique.
- M06 CU-23 : gestion des salles (bâtiment, code, type), affectation d’une salle par défaut aux classes et protection des salles utilisées.
- M06 CU-24 : gestion des unités d’enseignement par classe et semestre, avec matières, crédits positifs et coefficients décimaux validés.
- M06 CU-25 : réinscription annuelle d’un étudiant dans une classe, sans doublon par année et sans écraser les affectations historiques.
- M06 CU-26 : affectation modifiable d’un professeur actif à chaque matière de classe.
- M06 CU-27 : tableau de bord directeur avec sélection d’année, effectifs par classe et indicateurs de structure pédagogique.
- M09 P1 (F-M09-01 / CU-35) : tableau de bord étudiant affichant le matricule et ses inscriptions.

Les détails techniques et les résultats de validation sont consignés dans `docs/development/CHANGELOG-TECHNIQUE.md`.
