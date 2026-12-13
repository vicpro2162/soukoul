# Feuille de route — ESAG-NDE

Cette feuille de route reflète l’état vérifié au 2026-12-13. Les modules métier ne sont pas déclarés terminés sur la seule présence de routes ou de tableaux de bord.

## P1 — Socle d’accès et règles d’inscription

- [x] Confirmer le retour à l’accueil pour un utilisateur sans rôle et aligner le test de connexion.
- [x] Couvrir les accès autorisés/refusés au dashboard étudiant.
- [x] Garder les rôles disponibles en production sans créer de comptes de démonstration.
- [x] Consigner le parcours candidat → suivi par code → acceptation → compte étudiant et première connexion.
- [x] M05 P1 : préinscription publique avec vérification d’e-mail, code de suivi, examen par le secrétariat, dépôt privé de pièces, conversion en étudiant et première connexion obligatoire.
- [x] M06 CU-22 et CU-23 / F-M06-01–02 : gérer les années, semestres, formations, classes et salles par défaut.
- [x] M06 P1 CU-24 / F-M06-03–04 : gérer les UE par classe et semestre, ainsi que leurs matières, crédits et coefficients.
- [x] M06 P1 CU-25 / F-M06-05 : inscrire un étudiant dans une classe pour une année académique, sans doublon annuel.
- [x] M06 P1 CU-26 / F-M06-06 : affecter un professeur par matière et par classe.
- [x] M07 P1 CU-31 / F-M07-05 : consulter l’emploi du temps en grille hebdomadaire selon le rôle.
- [x] M09 P1 F-M09-01 / CU-35 : tableau de bord étudiant avec matricule et inscriptions liées au compte connecté.
- [x] M02 P1 CU-02 / F-M02-02–03 : administration des rôles et permissions, catalogue d’accès et protections sur les actions existantes.
- [x] Valider la matrice rôle/permission, les rôles multiples et la correspondance éditeur/communication.
- [x] M02 P1 CU-03 / F-M02-04 : gestion des utilisateurs et groupes, héritage cumulatif des rôles, comptes désactivables et changement obligatoire du mot de passe provisoire.
## P2 — Modules fonctionnels

- [ ] M02 P2 CU-04 / F-M02-05 : double authentification obligatoire pour les rôles administratifs.
- [ ] M02 P2 CU-05 / F-M02-06 : consultation du journal d’audit.
- [ ] M03–M04 : site public institutionnel et gestion de contenu.
- [ ] M05 : messagerie du dossier, programmation des tests/entretiens d’admission et harmonisation du cahier avec le parcours sans compte candidat.
- [ ] M06 : fonctions avancées de structure pédagogique.
- [x] M07 CU-28 : planification hebdomadaire des séances de cours, TD et TP par semestre.
- [ ] M07 CU-29 / F-M07-02 : regrouper plusieurs classes dans une séance (mis en attente à la demande de l’utilisateur).
- [x] M07 P2 CU-30 / F-M07-04 : détecter et refuser les conflits de professeur, salle et classe lors de la planification.
- [ ] M07 CU-32 / F-M07-06 : annoncer un changement d’emploi du temps.
- [ ] M08–M09 : fonctions restantes des espaces professeur et étudiant, notes et consultations.
- [ ] M10–M12 : finances, vie scolaire, annonces et communication.
- [ ] Ajouter à chaque module ses politiques d’accès aux ressources, validations, tests de parcours et journaux d’audit requis.

## P3 — Qualité et exploitation

- [x] M06 P3 CU-27 / F-M06-07 : tableau de bord du directeur avec effectifs annuels, répartition par classe et indicateurs de structure.
- [ ] Vérifier MFA, audit des opérations sensibles, confidentialité et protection des fichiers.
- [ ] Valider WCAG 2.1 AA, sécurité de déploiement, sauvegardes/restauration, performance et disponibilité.
- [ ] Développer les scénarios d’intégration de bout en bout du cahier des charges.
