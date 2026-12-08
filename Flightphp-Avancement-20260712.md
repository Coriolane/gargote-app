# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | ZAFISON Coriolane |
| ETU 1 (numéro étudiant du membre 1) | ETU003392 |
| Membre 2 (nom, prénom) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | gargote-app |
| Adresse du dépôt Git | https://github.com/Coriolane/gargote-app |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | À faire | … |
| 2 | Environnement installé | À faire | … |
| 3 | Premier « Hello » avec Flight | À faire | … |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | … |
| 5 | Modèle de données et base SQLite | À faire | … |
| 6 | Première entité de bout en bout (clients) | À faire | … |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [X] Contexte et nom du projet choisis
- [X] Dépôt Git partagé créé, les deux membres y ont accès
- [X] `.gitignore` en place (au minimum `vendor/`)
- [X] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [X] PHP installé (version : 8.2.35 )
- [X] Composer installé (version : 2.10.3)
- [X] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [X] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** pdo_sqlite était désactivé alors j'ai retiré le ';' devant extension=pdo_sqlite dans php.ini

---

## Étape 3 : Premier « Hello » avec Flight

- [X] FlightPHP installé
- [X] Une première route répond dans le navigateur
- [X] Choix de départ : minimal / ~~squelette~~ 
- [ ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
Le navigateur envoie une requête vers une adresse au serveur PHP.
Flight compare l'adresse avec les routes définies dans index.php et exécute la fonction correspondante.
La fonction produit la réponse qui est renvoyée au navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [X] Cahier des charges lu par les deux membres
- [X] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| S'inscrire / se connecter | Oui | Non | Non | Non |
| Voir son profil, changer son mot de passe | Non | Oui | Oui | Oui |
| Voir la liste des clients | Non | Oui | Oui | Oui |
| Créer / modifier un client | Non | Oui | Oui | Non |
| Supprimer un client | Non | Non | Oui | Non |
| Voir les produits (plats) | Non | Oui | Oui | Non |
| Créer / modifier / supprimer un produit | Non | Non | Oui | Non |
| Créer une commande | Non | Oui | Oui | Non |
| Modifier / annuler une commande | Non | Non | Oui | Non |
| Voir le tableau de bord | Non | Non | Oui | Oui |
| Gérer les comptes et les rôles | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? | On ne stocke jamais le mot de passe en clair : si la base fuit, tous les comptes sont exposés. On stocke un hash, qui ne peut pas être inversé. En PHP, `password_hash()` le crée (avec un sel aléatoire ajouté automatiquement) et `password_verify()` compare le mot de passe saisi au hash enregistré. | https://www.php.net/manual/fr/function.password-hash.php ; https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html |
---

## Étape 5 : Modèle de données et base SQLite

- [X] Attributs, types, clés et contraintes définis pour chaque entité
- [X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [X] Fichier `schema.sql` écrit
- [X] Fichier `seed.sql` avec des données de démonstration
- [X] Base SQLite créée à partir des scripts
- [X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Six entités : `users`, `customers`, `categories`, `products`, `orders`, `order_lines`. 

- **Clés primaires :** `id INTEGER PRIMARY KEY AUTOINCREMENT` pour chaque table.
- **Clés étrangères :** `products.category_id`, `orders.customer_id`, `orders.user_id`, `order_lines.order_id` et `order_lines.product_id`. Elles sont activées avec `PRAGMA foreign_keys = ON`, car SQLite ne les applique pas par défaut.
- **Contraintes :** `email` unique et `NOT NULL` pour les utilisateurs ; `role` limité à trois valeurs par un `CHECK` (le visiteur n'est pas stocké, car il n'est pas connecté) ; prix et quantités vérifiés par `CHECK` (prix >= 0, quantité > 0) ; statut de commande limité à `en_cours`, `servie`, `annulee`.
- **Mot de passe :** stocké uniquement sous forme de hash (`password_hash`), jamais en clair.
- **Prix en entiers :** l'ariary n'a pas de centimes, donc `INTEGER` évite les erreurs d'arrondi des nombres décimaux.
- **Prix unitaire copié :** `order_lines.unit_price` copie le prix du produit au moment de la commande, pour que les anciennes commandes restent justes si le prix change (principe vu dans le jeu de données fourni en cours).
- **Suppression :** pas de suppression logique pour l'instant. Un client ayant des commandes ne peut pas être supprimé (clé étrangère sans cascade), ce qui protège l'historique. Seule la suppression d'une commande supprime ses lignes (`ON DELETE CASCADE`). Point ouvert : une corbeille (suppression logique) pourrait être ajoutée au niveau 3.
- **Base reconstruite par script :** `php database/init.php` supprime et recrée `gargote.sqlite` à partir de `schema.sql` et `seed.sql`, et crée trois comptes de démonstration (mots de passe hachés par PHP). Le fichier `.sqlite` n'est pas versionné (`.gitignore`).
- **Jeu de données :** inspiré du fichier fourni en cours (PostgreSQL), adapté à SQLite et complété avec des clients et des utilisateurs.

**Difficultés rencontrées :**Erreur `PDO::exec(): Argument #1 cannot be empty` : `seed.sql` était vide, donc `init.php` essayait d'exécuter une requête vide. Corrigé en ignorant le fichier seed s'il est vide. Le jeu de données fourni était en PostgreSQL (`SERIAL`, `now()`), il a fallu l'adapter à la syntaxe SQLite.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [X] | 2026-12-08 | ETU003392 |
| Pagination | [X] | 2026-12-08 | ETU003392 |
| Détail | [ X] | 2026-12-08 | ETU003392 |
| Page 404 pour un identifiant inexistant | [X] | 2026-12-08 | ETU003392 |
| Formulaire de création avec validation côté serveur | [X] | 2026-12-08 | ETU003392 |
| Modification | [x] | 2026-12-08 | ETU003392 |
| Suppression avec confirmation | [X] | 2026-12-08 | ETU003392 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**
Une vue par écran dans `views/`, avec une page commune (`layout.php`). Toutes les requêtes utilisent des requêtes préparées. La pagination est faite coté serveur avec `LIMIT` et `OFFSET`, et le numéro de page est borné. Les sorties sont échappées avec `htmlspecialchars` (fonction `e()`) pour éviter l'injection de HTML. L'identifiant dans l'adresse est limité aux nombres par la route, et un identifiant absent en base renvoie un 404. Les commandes d'un client sont chargés en une seule requête avec jointure, pour éviter le probleme N+1.
**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

- **Organisation :** une vue par écran dans `views/`, avec une page commune (`layout.php`). Les routes sont dans `index.php`, et les fonctions utilitaires (`e()`, `afficher()`, `validerClient()`) évitent de répéter du code.
- **Requêtes préparées :** toutes les requêtes SQL utilisent des paramètres liés, pour empêcher l'injection SQL.
- **Échappement :** les sorties passent par `htmlspecialchars` (fonction `e()`) pour empêcher l'injection de HTML/JavaScript.
- **Pagination :** côté serveur, avec `LIMIT` et `OFFSET`. Le numéro de page est borné entre 1 et le nombre de pages.
- **Gestion des erreurs :** l'identifiant dans l'adresse est limité aux nombres par la route (`@id:[0-9]+`), et un identifiant absent en base renvoie une page 404. La suppression d'un client ayant des commandes est refusée par la clé étrangère, et l'application affiche un message clair sans détail technique.
- **Validation :** côté serveur dans `validerClient()` (nom obligatoire et limité à 100 caractères, téléphone et e-mail vérifiés s'ils sont remplis). Le formulaire est réaffiché avec les erreurs et les valeurs saisies. La validation HTML (`required`) n'est qu'un confort, elle ne remplace pas le serveur.
- **Double envoi :** après chaque écriture réussie, redirection (Post/Redirect/Get), donc un rafraîchissement ne renvoie pas le formulaire.
- **Suppression :** en deux temps (page de confirmation, puis requête POST), car une suppression ne doit jamais se faire par un simple lien.
- **Messages de succès :** stockés en session le temps d'une redirection (message « flash »).
- **Point ouvert :** les pages ne sont pas encore protégées par rôle (étape 7), et il n'y a pas encore de protection CSRF sur les formulaires.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
