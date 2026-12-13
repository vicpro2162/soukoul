# Feuille de route — ESAG-NDE

Cette feuille de route reflète l’état vérifié au 2026-12-13. Les modules métier ne sont pas déclarés terminés sur la seule présence de routes ou de tableaux de bord.

## P1 — Socle d’accès et règles d’inscription

- [x] Confirmer le retour à l’accueil pour un utilisateur sans rôle et aligner le test de connexion.
- [x] Couvrir les accès autorisés/refusés au dashboard étudiant.
- [x] Garder les rôles disponibles en production sans créer de comptes de démonstration.
- [x] Consigner le parcours candidat → suivi par code → acceptation → compte étudiant et première connexion.
- [x] Livrer le socle M06 CU-22 et CU-23 : années/semestres et catalogue formations/classes.
- [ ] M05 P1 : implémenter la préinscription publique et le suivi par code selon le parcours choisi, après validation des règles restantes et mise à jour du cahier.
- [ ] M06 P1 : UE, matières et affectations d’étudiants/professeurs.
- [ ] Valider la matrice rôle/permission, les rôles multiples et la correspondance éditeur/communication.

## P2 — Modules fonctionnels

- [ ] M03–M04 : site public institutionnel et gestion de contenu.
- [ ] M05 : messagerie du dossier et programmation des tests/entretiens d’admission.
- [ ] M06 : salles, tableau de bord académique et fonctions avancées de structure pédagogique.
- [ ] M07–M09 : emplois du temps, espaces professeur et étudiant, notes et consultations.
- [ ] M10–M12 : finances, vie scolaire, annonces et communication.
- [ ] Ajouter à chaque module ses politiques d’accès aux ressources, validations, tests de parcours et journaux d’audit requis.

## P3 — Qualité et exploitation

- [ ] Vérifier MFA, audit des opérations sensibles, confidentialité et protection des fichiers.
- [ ] Valider WCAG 2.1 AA, sécurité de déploiement, sauvegardes/restauration, performance et disponibilité.
- [ ] Développer les scénarios d’intégration de bout en bout du cahier des charges.
