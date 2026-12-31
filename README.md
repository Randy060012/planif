# Planning RH

Application interne de planning RH, multi-entreprises et multi-sites. Laravel 12, Blade, MySQL. Aucun Node.js.

L'avancement, les décisions et les questions ouvertes sont dans [PROGRESS.md](PROGRESS.md).

## Prérequis

- PHP 8.2 ou plus, avec les extensions `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `xml` et `fileinfo`
- Composer
- MySQL 8.0.16 ou plus, avec `mysqldump` pour les sauvegardes. MariaDB récente devrait convenir (`DB_CONNECTION=mariadb`), mais n'a pas été essayée.

## Installation

1. Créer deux bases vides : `planif_rh` et `planif_rh_test` (la seconde sert uniquement aux tests).
2. Installer les dépendances : `composer install`
3. Copier `.env.example` vers `.env`, puis lancer `php artisan key:generate`.
4. Dans `.env`, renseigner la connexion `DB_*`, puis `OWNER_EMAIL`, `OWNER_PASSWORD` et `DEMO_PASSWORD` (10 caractères minimum chacun).
5. Créer les tables et les données de démonstration : `php artisan migrate:fresh --seed`. Attention, cette commande efface la base.
6. Lancer l'application : `php artisan serve`, puis ouvrir http://localhost:8000

Un fichier `.env` créé avant cette version doit être complété avec les nouvelles variables de `.env.example`.

## Comptes de démonstration

| Compte | Accès | Mot de passe |
| --- | --- | --- |
| `OWNER_EMAIL` | Propriétaire, toutes les entreprises | `OWNER_PASSWORD` |
| admin.hotel@example.com | Administrateur de Hôtel Exemple | `DEMO_PASSWORD` |
| admin.securite@example.com | Administrateur de Sécurité Exemple | `DEMO_PASSWORD` |
| rh.partage@example.com | GRH de Hôtel Exemple et planificateur de Sécurité Exemple | `DEMO_PASSWORD` |

## Tâches de fond

Les imports de plus de 500 lignes, la purge des imports et la sauvegarde passent par le planificateur de Laravel.

- En développement : laisser `php artisan schedule:work` ouvert dans un deuxième terminal. Pour traiter un import sans attendre : `php artisan queue:work --stop-when-empty`.
- En production, une seule ligne de cron :

```
* * * * * cd /chemin/planif && php artisan schedule:run >> /dev/null 2>&1
```

| Tâche | Quand |
| --- | --- |
| File d'attente (imports) | Chaque minute |
| `db:backup` : sauvegarde de la base | 01:30 UTC |
| `imports:purge` : fichiers et lignes d'import trop anciens | 02:30 UTC |

## Mise en production

1. Installer sans les outils de développement : `composer install --no-dev --optimize-autoloader`
2. Dans `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en `https://`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`, un utilisateur MySQL dédié (pas `root`), `OWNER_EMAIL` et `OWNER_PASSWORD`. Laisser `DEMO_PASSWORD` vide.
3. `php artisan key:generate` à la première installation seulement. Garder une copie de `APP_KEY` hors du serveur.
4. `php artisan migrate --force`, puis `php artisan db:seed --force` à la première installation : seul le compte propriétaire est créé.
5. `php artisan optimize` (à relancer après chaque mise à jour, ou après un changement de `.env`).
6. Faire pointer le serveur web sur le dossier `public`, et lui seul. Rendre `storage` et `bootstrap/cache` accessibles en écriture.
7. Installer la ligne de cron ci-dessus.
8. Dans `php.ini`, `upload_max_filesize` et `post_max_size` doivent dépasser la taille d'import autorisée (5 Mo par défaut, donc au moins `6M` et `8M`).

Derrière un proxy ou un répartiteur de charge, déclarer son adresse avec `trustProxies` dans `bootstrap/app.php`. Sinon, le journal d'audit garde l'adresse du proxy.

## E-mails

Avec `MAIL_MAILER=log`, aucun e-mail ne part : l'application affiche le lien d'invitation ou de mot de passe à la personne qui l'a créé, pour qu'elle le transmette. Pour envoyer de vrais e-mails, mettre `MAIL_MAILER=smtp` et renseigner `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` et `MAIL_FROM_ADDRESS`.

## Sauvegarde et restauration

Chaque nuit, `db:backup` crée `storage/app/backups/planning-AAAA-MM-JJ-HHMMSS.sql.gz` et garde 14 jours. Renseigner `BACKUP_COPY_PATH` avec un dossier monté depuis une autre machine : sans lui, une panne du serveur emporte aussi les sauvegardes. Ces fichiers contiennent toutes les données personnelles et doivent rester privés.

Restaurer sur une machine de test ou après une panne :

1. Installer l'application (étapes 1 à 4 de l'installation), sans lancer `migrate`.
2. Créer une base vide, par exemple `planif_restauration`, et la mettre dans `DB_DATABASE`.
3. Charger la sauvegarde : `gunzip -c planning-….sql.gz | mysql -u utilisateur -p planif_restauration`
4. `php artisan migrate:status` doit indiquer que toutes les migrations sont faites.
5. Se connecter et vérifier la dernière semaine du planning.

Ne jamais charger une sauvegarde dans une base en service : elle remplace toutes les tables. Avec un autre `APP_KEY`, les données restent lisibles ; seules les sessions ouvertes sont perdues.

## Réglages

- Par entreprise, dans la page Paramètres : fuseau horaire, préfixe téléphonique, règles de temps de travail, blocage au dépassement du quota, format des matricules, limites et durée de conservation des imports, durée des liens.
- Valeurs de départ d'une nouvelle entreprise : `config/planning.php`.
- Droits de chaque rôle : `config/permissions.php`.
- Noms de colonnes reconnus à l'import : `config/import_synonyms.php`.

## Tests

`php artisan test`, sur la base `planif_rh_test`, avec les identifiants `DB_*` du fichier `.env`.

## Règles pour ajouter du code

- Une page qui touche aux données d'une entreprise va dans le groupe `business` de `routes/web.php`.
- Un modèle qui porte `business_id` utilise le trait `BelongsToBusiness`.
- Chaque formulaire d'écriture de ce groupe contient `<x-business-field />` ; sans lui, l'envoi est refusé.
- Les droits se modifient dans `config/permissions.php`.
- Un job ou une commande travaille dans `BusinessContext::runAs($business, ...)`.
