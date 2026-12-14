# Gargote App

Application web de gestion pour une gargote : clients, produits et commandes.
Projet réalisé seul dans le cadre du cahier des charges ITUniversity (FlightPHP + SQLite).

## Prérequis

- PHP 8.2 ou plus, avec les extensions `pdo_sqlite` et `sqlite3` (vérifier avec `php -m`)
- Composer

## Installation

```bash
git clone https://github.com/Coriolane/gargote-app.git
cd gargote-app
composer install
php database/init.php
```

`php database/init.php` crée la base `database/gargote.sqlite` à partir de `database/schema.sql` et `database/seed.sql`, ainsi que les comptes de démonstration. Il supprime et recrée la base à chaque exécution.

## Lancement

```bash
php -S localhost:8000
```

Puis ouvrir http://localhost:8000

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@gargote.mg | admin123 |
| Gestionnaire | gerant@gargote.mg | gerant123 |
| Utilisateur | serveur@gargote.mg | serveur123 |

## Structure

- `index.php` : routes et fonctions utilitaires
- `views/` : pages (layout, clients, authentification, erreurs)
- `database/` : schéma, données de démonstration, script d'initialisation
- `docs/` : schéma du modèle de données et maquettes

## État d'avancement

Niveau 2 en cours : gestion des produits, catégories, commandes, recherche, tri, filtres et formulaires validés côté serveur avec protection CSRF.
Voir `Flightphp-Avancement-20261208.md` pour le suivi.