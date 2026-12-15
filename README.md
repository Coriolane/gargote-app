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

Niveau 3, partie 2 : étapes 1 à 4 terminées. Le contrôle qualité et la démonstration finale restent à faire.

## Fonctions et vérifications restantes

- La réinitialisation de mot de passe par jeton et la vérification d'adresse e-mail ne sont pas implémentées.
- L'historique des changements de statut d'une commande est enregistré en base, mais n'est pas encore affiché dans son détail.
- Les tests de sécurité automatisés ne sont pas présents.
- La reprise après perte de connexion protège les créations de clients, produits, commandes et comptes ; elle ne couvre pas encore les formulaires de modification et de suppression.
- L'interface a été vérifiée aux tailles desktop et mobile émulées dans un navigateur. Une vérification sur téléphone réel reste à effectuer.
- Les comptes et mots de passe de démonstration ci-dessous sont publics et réservés au développement ; ne pas les réutiliser en production.

## Fonctionnalités principales

- Gestion des clients, produits et catégories
- Création de commandes avec plusieurs lignes et prix unitaires enregistrés
- Calcul du total à partir des lignes
- Recherche, tri et filtres avec paramètres conservés dans l'adresse
- Rôles utilisateur, gestionnaire et administrateur
- Validation serveur et jetons CSRF sur les formulaires
- Suppression logique avec champ `deleted_at`
- Corbeille réservée à l'administrateur
- Restauration des éléments supprimés
- Suppression définitive avec blocage des données liées
- Tableau de bord réservé au gestionnaire et à l'administrateur
- Commandes du jour, commandes en attente et chiffre d'affaires livré
- Alertes du tableau de bord : stock inférieur à 5 unités et commandes ouvertes depuis plus de 24 heures
- Périodes jour, 7 jours, 30 jours et mois
- Graphique d'évolution du chiffre d'affaires sans bibliothèque externe
- Profil utilisateur pour modifier le nom et l'e-mail
- Changement de mot de passe avec vérification de l'ancien mot de passe
- Le rôle reste protégé côté serveur et ne peut pas être modifié depuis le profil
- Fil d'Ariane, retours de navigation, états vides explicites et messages accessibles
- Charte visuelle documentée dans `docs/charte.md`
- Journal des actions sensibles consultable par l'administrateur
- Préférences persistantes par utilisateur : interface en français ou malgache et alertes activables/désactivables
- Envoi récupérable après une perte de connexion pour les créations de clients, produits, commandes et comptes, avec protection contre les doublons

Voir `Flightphp-Avancement-20261208.md` pour le suivi.