# Avancement

À relire au début de chaque phase et à mettre à jour à la fin.

| Phase | Statut |
| --- | --- |
| 1. Socle | Terminée |
| 2. Référentiels | Terminée |
| 3. Planning | Terminée |
| 4. Règles métier | Terminée |
| 5. Exports et impression | Terminée |
| 6. Tableau de bord et audit | Terminée |
| 7. Import | Terminée |
| 8. Recette | Terminée |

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

## Phase 2 : ce qui est fait

- Mise en page complète : menu latéral par rôle, sélecteur d'entreprise, composants Blade, tables interactives.
- Entreprises, sites, types de contrat, modèles de créneaux et employés : liste, création, modification, désactivation. Aucune suppression.
- Comptes : invitation, acceptation, mot de passe oublié, lien généré par un responsable, rôles, désactivation, retrait.
- Paramètres de l'entreprise, avec la valeur de départ rappelée sous chaque règle.
- Audit écrit à chaque création, modification et désactivation.
- Téléphones masqués dans les journaux d'erreurs.

## Décisions prises pendant la phase 2

- `maatwebsite/excel` en version 3.1 : la version 4 exige PHP 8.3.
- Réglage ajouté : `phone_strip_leading_zero` (retirer ou garder le 0 d'un numéro local). L'usage dépend du pays, et aucun pays n'est supposé.
- Une personne invitée n'est rattachée à l'entreprise qu'au moment où elle accepte. Accepter un lien rend inutilisables ses autres invitations : l'autre entreprise la réinvite, elle est alors rattachée directement.
- Durée du lien « mot de passe oublié » : la plus courte des entreprises de la personne.
- Le changement de son propre rôle est refusé, pour qu'un administrateur ne se bloque pas lui-même.
- CSP : seuls les attributs `style` sont permis en ligne (hauteur des barres et jauges). Aucun script en ligne.

## Phases 3 et 4 : ce qui est fait

- Semaine par employé (table interactive) et mois en calendrier, filtres site, employé, contrat, statut et alerte, gardés d'une période à l'autre.
- Page d'affectation pleine largeur : modèles, plusieurs jours, durée, total et alertes recalculés par le serveur pendant la saisie.
- Validation, modification, annulation, retour en brouillon, avec audit avant et après.
- Copie d'une affectation, d'une journée, d'une semaine d'un site ou de tous : résumé, confirmation, compte rendu des refus.
- Contrôles bloquants sous verrou de l'employé. Le test de concurrence lance quatre vrais processus : sans les verrous il échoue.
- Quotas semaine et mois, blocage optionnel, alertes Durée, Repos, Trajet et Pause, limites exactes testées.

## Décisions prises pendant les phases 3 et 4

- Repos : mesuré entre deux affectations qui se suivent et commencent des jours différents ; le badge est sur la seconde.
- Durée du jour : la somme du jour, avec le badge sur chaque affectation du jour.
- Conflit après coup : un site ou un employé désactivé ne signale que les affectations à venir. Une affectation en conflit ne peut pas être validée tant qu'elle n'est pas corrigée.
- Une copie garde l'heure locale (08:00 reste 08:00) même si l'heure change entre les deux dates.
- Entreprise désactivée : tout le planning est en lecture seule, annulation comprise.

## Phases 5 et 6 : ce qui est fait

- Rapport semaine ou mois pour l'entreprise, un site ou un employé ; mêmes chiffres à l'écran, en PDF, en Excel et à l'impression.
- Textes écrits comme du texte dans Excel (apostrophe devant `=`, `+`, `-`, `@`) ; chaque export est dans l'audit.
- Tableau de bord par semaine : indicateurs, heures par jour, à traiter, planning du jour, « Pour démarrer ».
- Vue consolidée du propriétaire (choix de l'entreprise et tableau de bord), lue entreprise par entreprise.
- Journal d'audit en lecture seule, table traitée par le serveur, libellés en français.

## Décisions prises pendant les phases 5 et 6

- Le PDF d'un employé est en hauteur, les autres en paysage. Le commentaire d'une affectation n'est que dans Excel.
- L'indicateur « Conflits et dépassements » additionne les affectations en conflit et les employés au-dessus d'un quota ; les alertes de temps de travail sont listées à part.
- Les actions sur l'entreprise elle-même (création, renommage) ne sont visibles que du propriétaire.

## Phase 7 : ce qui est fait

- Import en cinq étapes (.xlsx et .csv) : dépôt, colonnes, valeurs, aperçu, confirmation. Rien n'est écrit dans les employés avant la confirmation, puis tout ou rien.
- Correspondance proposée par un dictionnaire, corrigeable, enregistrable sous un nom.
- Doublons du fichier et de l'entreprise, fichier CSV des erreurs, modèle Excel, historique, annulation, purge.
- Plus de 500 lignes : file d'attente avec suivi. Un job porte l'entreprise et l'utilisateur, sans session.

## Décisions prises pendant la phase 7

- Le choix « ignorer ou mettre à jour » les employés déjà enregistrés est à la confirmation, comme prévu, et aussi sur l'aperçu, pour voir les compteurs changer.
- Une mise à jour ne vide jamais une donnée (cellule vide) et ne change pas le matricule.
- Même nom mais téléphone différent : la ligne est créée, avec un avertissement.
- La première feuille qui contient des données est proposée ; une page de garde n'arrête pas l'import.
- Une formule n'est pas calculée : son texte est importé tel quel.
- L'annulation supprime vraiment les employés et sites créés (seule suppression de l'application). Un employé déjà planifié est conservé.
- `retry_after` de la file passe à 660 secondes : il doit dépasser la durée maximale d'un import (600).

## Phase 8 : ce qui est fait

- Sauvegarde quotidienne compressée, copie hors du serveur si `BACKUP_COPY_PATH` est renseigné, 14 jours gardés.
- Tâches planifiées : file d'attente, sauvegarde, purge des imports.
- Mise en production, sauvegarde et restauration décrites dans le README.

## Après la phase 8

- Formulaires courts (contrat, modèle de créneau, invitation) dans une fenêtre, demandé par Randy : un lien `data-modal` ouvre la page du formulaire, qui reste utilisable seule. Plein écran sur téléphone. Le modèle a cinq champs mais suit la même règle ; les formulaires plus longs restent en pleine page.

## Questions ouvertes

- Quota mensuel : 22 jours de Matin font 154 h, au-dessus des 151,67 h du contrat. Un mois long normal s'affichera en dépassement.
