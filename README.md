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

## Vérification et réinitialisation en démonstration

La vérification d'adresse et la réinitialisation du mot de passe utilisent des jetons aléatoires hachés en SHA-256.
Aucun e-mail réel n'est envoyé : chaque lien est écrit dans `database/outbox.log` (fichier ignoré par Git) et, **en mode démonstration seulement**, affiché dans la page pour pouvoir montrer le parcours.

Attention : en mode démonstration, n'importe qui peut obtenir le lien de réinitialisation d'un compte existant. Pour ne plus afficher les liens, lancer le serveur avec la variable `GARGOTE_MODE_DEMO=0` :

```powershell
$env:GARGOTE_MODE_DEMO = "0"; php -S localhost:8000
```

En production, ces liens devront être envoyés par un vrai service d'e-mail.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@gargote.mg | admin123 |
| Gestionnaire | gerant@gargote.mg | gerant123 |
| Utilisateur | serveur@gargote.mg | serveur123 |

## Structure

- `index.php` : routes et fonctions utilitaires
- `views/` : pages (layout, clients, produits, commandes, authentification, profil, erreurs)
- `lang/` : textes en français et en malgache
- `webservice/` : sujet et suivi du TP webservice
- `database/` : schéma, données de démonstration, script d'initialisation
- `docs/` : schéma du modèle de données et maquettes

## État d'avancement

Niveau 3 : la partie 1 (sécurité du compte) est implémentée en démonstration. Les étapes 1 à 6 de la partie 2 sont en cours de finalisation avec le dépôt Git.

## Fonctions et vérifications restantes

- L'envoi réel des e-mails n'est pas configuré : les liens de vérification et de réinitialisation sont affichés localement pour la démonstration.
- Les tests de sécurité automatisés ne sont pas présents.
- La reprise après perte de connexion protège les créations de clients, produits, commandes et comptes ; elle ne couvre pas encore les formulaires de modification et de suppression.
- L'interface a été vérifiée aux tailles desktop et mobile émulées dans un navigateur. Une vérification sur téléphone réel reste à effectuer.
- Le stock des produits n'est pas décrémenté par une commande : les alertes de stock bas ne réagissent donc pas aux ventes.
- Les comptes et mots de passe de démonstration (tableau plus haut) sont publics et réservés au développement ; ne pas les réutiliser en production.

## Fonctionnalités principales

- Gestion des clients, produits et catégories
- Création de commandes avec plusieurs lignes et prix unitaires enregistrés (un produit déjà dans la commande garde son prix à la modification)
- Statuts de commande avec transitions contrôlées (brouillon, validée, livrée, annulée) et historique dans le détail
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
- Réinitialisation du mot de passe par jeton expirant, à usage unique et limité à 3 demandes par 15 minutes
- Vérification d'adresse simulée à l'inscription, avec lien expirant après 24 heures
- Journal administrateur filtrable par action, utilisateur et date, avec pagination
- Gestion des rôles réservée à l'administrateur

Voir `Flightphp-Avancement-20261208.md` pour le suivi.