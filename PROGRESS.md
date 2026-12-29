# Avancement

À relire au début de chaque phase et à mettre à jour à la fin.

| Phase | Statut |
| --- | --- |
| 1. Socle | Terminée, en attente de validation |
| 2. Référentiels | À faire |
| 3. Planning | À faire |
| 4. Règles métier | À faire |
| 5. Exports et impression | À faire |
| 6. Tableau de bord et audit | À faire |
| 7. Import | À faire |
| 8. Recette | À faire |

## Phase 1 : ce qui est fait

- Configuration MySQL, français, fuseau UTC en base ; outils Node.js du squelette Laravel retirés.
- Toutes les tables du schéma, avec clés étrangères explicites, composites et en `restrict`.
- Modèles, relations, enums, factories.
- Isolation par entreprise : `BusinessContext`, `BelongsToBusiness`, `SetCurrentBusiness`.
- Rôles par entreprise, `config/permissions.php`, policies.
- Connexion, blocage après 5 échecs, choix et changement d'entreprise, déconnexion.
- Réglages par entreprise, création d'une entreprise avec ses valeurs de départ.
- Garde-fou `business_id` des formulaires, en-têtes de sécurité, pages d'erreur en français.
- Compte propriétaire et deux entreprises de démonstration.

## Décisions prises pendant la phase 1

- Blocage de la connexion : 5 minutes après 5 échecs (`config/planning.php`). Le cahier dit seulement « temporairement ».
- `import_id` (sites, employés) est aussi une clé composite avec `business_id`, comme les autres liens entre données d'entreprise.
- Un formulaire d'entreprise envoyé sans le champ `business_id` est refusé, comme un champ erroné.
- Réglages nommés ici, car absents des documents : `phone_prefix`, `matricule_format`, `import_max_size_mb`, `import_max_rows`, `invitation_hours`.
- Troisième compte de démonstration, rattaché aux deux entreprises, pour essayer le changement d'entreprise.
- `WorkingTimeCalculator::minutes()` et l'écriture du journal d'audit existent déjà, car les données de démonstration et la création d'entreprise en ont besoin.

## Écarts temporaires avec le cahier

- Le propriétaire arrive sur le choix de l'entreprise : la vue consolidée est en phase 6.
- Le tableau de bord n'affiche que l'entreprise active et le rôle : les indicateurs sont en phase 6.
- Pas de lien « Mot de passe oublié » ni de menu latéral : phase 2.

## À faire plus tard

- Phase 2 : masquer les téléphones dans les journaux d'erreurs, dès que l'application en enregistre (une erreur SQL peut contenir les valeurs envoyées).
- Phase 7 : `import_rows.employee_id` est en `restrict` ; l'annulation d'un import doit vider ce lien avant de supprimer l'employé.

## Questions ouvertes

- Quota mensuel : 22 jours de Matin font 154 h, au-dessus des 151,67 h du contrat. Un mois long normal s'affichera en dépassement.
