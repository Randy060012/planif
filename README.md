# Planning RH

Application interne de planning RH, multi-entreprises et multi-sites. Laravel 12, Blade, MySQL. Aucun Node.js.

L'avancement, les décisions et les questions ouvertes sont dans [PROGRESS.md](PROGRESS.md).

## Prérequis

- PHP 8.2 ou plus, avec l'extension `pdo_mysql`
- Composer
- MySQL 8.0.16 ou plus, ou une version récente de MariaDB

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

## Tests

`php artisan test`, sur la base `planif_rh_test`, avec les identifiants `DB_*` du fichier `.env`.

## Règles pour ajouter du code

- Une page qui touche aux données d'une entreprise va dans le groupe `business` de `routes/web.php`.
- Un modèle qui porte `business_id` utilise le trait `BelongsToBusiness`.
- Chaque formulaire d'écriture de ce groupe contient `<x-business-field />` ; sans lui, l'envoi est refusé.
- Les droits se modifient dans `config/permissions.php`.
- Un job ou une commande travaille dans `BusinessContext::runAs($business, ...)`.
