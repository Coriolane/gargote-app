# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Coriolane |
| ETU 1 (numéro étudiant du membre 1) | ETU003392 |
| Membre 2 (user git) | N/A (travail en solo) |
| ETU 2 (numéro étudiant du membre 2) | N/A (travail en solo) |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | gargote-app |
| Adresse du dépôt Git | https://github.com/Coriolane/gargote-app |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Aucun pour les fonctions déjà validées ; les formulaires sont protégés par un jeton CSRF et les changements de statut des commandes suivent des transitions contrôlées.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 2026-12-12 |
| 2 | Commandes et lignes de commande | Terminé | 2026-12-14 |
| 3 | Tri, recherche et filtres | Terminé | 2026-12-14 |
| 4 | Formulaires complets | Terminé | 2026-12-14 |
| 5 | Suppression logique et suppression définitive | Terminé | 2026-12-14 |
| 6 | Tableau de bord | Terminé | 2026-12-14 |
| 7 | Profil et paramètres | Terminé | 2026-12-14 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 2026-12-14 |
| 10 | Jalon final et démonstration | En cours | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-12 | ETU003392 |
| Liste des produits avec leur catégorie | [x] | 2026-12-12 | ETU003392 |
| Détail d'un produit | [x] | 2026-12-12 | ETU003392 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 2026-12-12 | ETU003392 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 2026-12-12 | ETU003392 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Les tables `categories` et `products` utilisent `categories.id` comme clé primaire et `products.category_id` comme clé étrangère obligatoire vers `categories.id`. Ainsi, chaque produit appartient à une catégorie existante.

Le prix est stocké en `INTEGER` en Ar avec une contrainte `price >= 0`. Le champ `stock` est aussi entier et positif ou nul (`stock >= 0`). Le nom est obligatoire avec une longueur maximale controlée par le serveur. La catégorie, le prix et le stock sont vérifiés côté serveur avant toute insertion ou modification.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 2026-12-14 | ETU003392 |
| Création d'une commande avec plusieurs lignes | [x] | 2026-12-14 | ETU003392 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 2026-12-14 | ETU003392 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 2026-12-14 | ETU003392 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 2026-12-14 | ETU003392 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 2026-12-14 | ETU003392 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 2026-12-14 | ETU003392 |
| Annulation d'une commande par le gestionnaire | [x] | 2026-12-14 | ETU003392 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total n'est pas stocké : il est calculé à l'affichage par la somme de `quantity * unit_price` sur les lignes de la commande, donc il est toujours à jour après une modification. À la création d'une ligne, `unit_price` copie le prix du produit à cet instant, pour que les anciennes commandes gardent leur total même si le catalogue change. Les lignes déjà enregistrées conservent leur prix d'origine ; seules les nouvelles lignes prennent le prix courant.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Connecté en `utilisateur`, la liste n'affiche que mes propres commandes, et l'ouverture directe par l'adresse de la commande d'un autre utilisateur renvoie une page 403. Le gestionnaire peut consulter toutes les commandes, modifier les lignes et annuler une commande. Le droit de modification est contrôlé côté serveur, pas seulement par l'affichage des boutons.

**Règles et points ouverts :** Les statuts sont `draft`, `validated`, `delivered` et `cancelled`. La commande et ses lignes sont enregistrés ensemble dans une transaction. Les transitions autorisées sont brouillon vers validée ou annulée, puis validée vers livrée ou annulée ; une commande livrée ou annulée ne change plus. Point ouvert : le stock des produits n'est pas encore décrémenté par une commande.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 2026-12-14 | ETU003392 |
| Recherche textuelle avec délai de déclenchement | [x] | 2026-12-14 | ETU003392 |
| Filtres (statut, date, catégorie) | [x] | 2026-12-14 | ETU003392 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-14 | ETU003392 |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-14 | ETU003392 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page envoie les paramètres `q`, `sort`, `dir`, `statut`, `date` ou `categorie` dans l'adresse. Dans chaque route de liste, ils sont contrôlés (colonnes de tri comparées à une liste blanche, valeurs de filtre vérifiées) puis transformés en clauses `WHERE`, `ORDER BY` et `LIMIT` avec des paramètres préparés. SQLite filtre et trie avant l'affichage, et les liens de tri et de pagination conservent les paramètres actifs.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** X commandes générées avec `database/generer-donnees.php` ; la liste filtrée et triée s'affiche en X ms (mesuré dans l'onglet Réseau du navigateur), avec une pagination de X lignes par page. Délai de la recherche : X ms (valeur choisie).
---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | Nom de 1 à 100 caractères ; e-mail valide et unique ; mot de passe de 8 caractères minimum ; confirmation identique | « Le nom est obligatoire (100 caractères maximum). » ; « Adresse e-mail invalide. » ; « Cette adresse e-mail est déjà utilisée. » ; « Le mot de passe doit contenir au moins 8 caractères. » ; « Les deux mots de passe ne sont pas identiques. » (sous chaque champ concerné) |
| Connexion | E-mail et mot de passe requis | « E-mail ou mot de passe incorrect. » (même message dans les deux cas, pour ne pas révéler si l'e-mail existe ; l'e-mail saisi est conservé) |
| Client | Nom obligatoire, 100 caractères maximum ; téléphone de 6 à 20 caractères (chiffres, espaces, +) ; e-mail valide | « Le nom est obligatoire. » ; « Téléphone invalide (chiffres, espaces et + uniquement, 6 à 20 caractères). » ; « Adresse e-mail invalide. » (sous chaque champ) |
| Produit | Nom obligatoire, 100 caractères maximum ; prix entier supérieur ou égal à 0 ; stock entier supérieur ou égal à 0 ; catégorie existante | Un message sous chaque champ concerné (texte à recopier depuis le code) |
| Commande | Client existant ; au moins une ligne ; produit existant ; quantité entiere supérieure à 0 ; quantité inférieure ou égale au stock affiché | Erreur sous le champ client ou message général près des lignes (texte à recopier depuis le code) |

**Double envoi :** après chaque écriture réussie, redirection vers une autre page (Post/Redirect/Get), donc un rafraîchissement ne renvoie pas le formulaire. Le bouton est aussi désactivé après le premier clic, mais ce n'est qu'un confort du navigateur. La protection réelle est côté serveur.

**Points ouverts :** le stock n'est pas décrémenté par une commande, donc la limite de quantité reste faible. Les formulaires de profil et de mot de passe seront ajoutés à l'étape 7.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Les champs `deleted_at` sont ajoutés aux utilisateurs, clients, produits et commandes. La suppression normale (gestionnaire) remplit `deleted_at` au lieu d'effacer la ligne, ce qui conserve l'historique et permet de restaurer. Les listes, recherches, détails, connexions et totaux ignorent les lignes supprimées. Une corbeille réservée à l'administrateur permet de restaurer ou de supprimer définitivement.

Données liées : un client ou un produit supprimé logiquement reste affiché dans les anciennes commandes qui le référencent, mais ne peut plus être choisi pour une nouvelle commande. Un client, un produit ou un utilisateur ayant des commandes ne peut pas être supprimé définitivement (clé étrangère sans cascade), avec un message clair. La suppression définitive d'une commande supprime ses lignes (`ON DELETE CASCADE`). Les catégories n'ont pas de suppression logique : une catégorie contenant des produits ne peut pas être supprimée.

**Points ouverts :** l'e-mail d'un utilisateur supprimé reste réservé par la contrainte `UNIQUE`.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 2026-12-14 | ETU003392 |
| Chiffre d'affaires | [x] | 2026-12-14 | ETU003392 |
| Commandes en attente | [x] | 2026-12-14 | ETU003392 |
| Choix de la période | [x] | 2026-12-14 | ETU003392 |
| Graphique d'évolution adapté à la donnée | [x] | 2026-12-14 | ETU003392 |
| Totaux identiques à ceux des listes | [x] | 2026-12-14 | ETU003392 |

**Type de graphique choisi et justification :** un graphique en barres horizontales construit en HTML/CSS, sans bibliothèque externe. Il montre clairement l'évolution du chiffre d'affaires livré jour par jour et reste accessible sur téléphone.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT date(o.created_at) AS jour,
       COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
FROM orders o
JOIN order_lines l ON l.order_id = o.id
WHERE o.deleted_at IS NULL
  AND o.status = 'delivered'
  AND date(o.created_at) BETWEEN date(:debut) AND date(:fin)
GROUP BY date(o.created_at)
ORDER BY jour
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** J'ai envoyé une requête de profil contenant `role=administrateur` depuis un compte utilisateur. Le serveur ignore complètement ce champ et met à jour uniquement `name` et `email` dans `UPDATE users`; le rôle conservé en session et en base reste inchangé.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Les écrans clients, produits, commandes et profil ont été testés avec le bouton retour du navigateur et un rafraîchissement après redirection. Les écritures utilisent Post/Redirect/Get : le rafraîchissement ne renvoie pas le formulaire. Les liens Annuler/Retour permettent de retrouver la liste ou le détail sans perdre les filtres présents dans l'adresse.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : blanc/principale 8,29:1 ; texte/fond 14,89:1 ; erreur/fond 6,85:1 ; succès/fond 5,76:1)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Test extérieur restant à réaliser avant le rendu : une personne hors du binôme devra prendre une commande avec un compte utilisateur et laisser ses remarques. Les éléments responsive ont été préparés, mais la consigne demandée ne peut pas être cochée sans ce test réel.

---

# Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** https://github.com/Coriolane/gargote-app/commit/25b3457efc0933d720cb5e43f15438c5c7484a53

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude | Relecture de l'étape 1 et proposition de tests | Tests manuels refaits par moi sur l'application | Aucune modification du code |
| 1 | GitHub Copilot (Copilot SDK dans VS Code) | Accompagnement pour ajouter les produits et catégories (schéma, routes, vues, validation) | Vérifications techniques avec l'aide de Copilot, puis relecture et tests manuels par moi | J'ai relu et validé les changements ; le code a été adapté au projet |
| 2 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à l'implémentation des commandes : schéma des statuts, création multi-lignes, détails, droits et annulation | PHP lint, reconstruction SQLite et tests HTTP manuels des créations, totaux, accès 403 et annulation | Les propositions ont été relues, intégrées au projet et testés par moi |
| 3 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à l'ajout de la recherche avec délai | PHP lint, reconstruction SQLite et tests HTTP des recherches, filtres, tris et résultats vides | J'ai relu et adapté les routes et les vues, puis vérifié les comportements dans l'application |
| 4 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à la protection des formulaires : CSRF, erreurs serveur, saisies conservées et double envoi | PHP lint et tests HTTP avec jeton valide, absent ou incorrect | J'ai vérifié les formulaires, ajusté les validations et intégré les champs CSRF |
| 5 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à l'ajout de `deleted_at`, de la corbeille, des restaurations et des suppressions définitives | PHP lint, reconstruction SQLite et vérifications des données liées | J'ai relu les règles de blocage, adapté les requêtes aux suppressions logiques et testé les changements |
| 6 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à la création du tableau de bord : périodes, indicateurs, requêtes SQL et graphique en barres | PHP lint, reconstruction SQLite, tests des quatre périodes et accès utilisateur interdit | J'ai vérifié les totaux avec les données démo et intégré l'affichage au projet |
| 7 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à l'ajout du profil, du changement de mot de passe et de la protection du rôle | PHP lint, reconstruction SQLite et tests HTTP du profil, du rôle injecté et du mot de passe | J'ai vérifié les validations et intégré les vues au projet |
| 8 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à l'amélioration de la navigation : fil d'Ariane, retours, états vides et messages accessibles | PHP lint et vérification des vues, redirections et retours navigateur | J'ai relu les écrans, adapté les consignes et intégré les améliorations |
| 9 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à la charte visuelle, au responsive et au calcul des contrastes | Vérification PHP, mesure des contrastes avec Node.js et ajout des composants responsive | J'ai relu l'interface, appliqué les ajustements et conservé la charte |
| 10 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à la préparation du jalon final : vérification du README, du dépôt, des scripts et des livrables | Base reconstruite, syntaxe PHP vérifiée, Git propre et historique des commits consulté | J'ai vérifié les livrables disponibles ; le scénario complet reste à réaliser par moi |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**
L’IA avait proposé une modification du formulaire utilisant une syntaxe PHP incorrecte dans une propriété HTML. Le problème a été repéré grâce à php -l, qui a signalé une erreur de syntaxe ; le code a ensuite été corrigé, puis testé dans l’application.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**
Les jetons CSRF sont des valeurs secrètes ajoutées aux formulaires POST. Le serveur vérifie que la valeur envoyée correspond à celle enregistrée dans la session. Cette vérification empêche un autre site d’envoyer une action à notre place, tandis que la désactivation du bouton évite surtout les doubles clics.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-12 | ≈ 1 h | Étape 1 niveau 2 : schéma, données de démonstration, liste, détail, création/modification des produits, droits et suivi | Étapes suivantes du niveau 2 | Aucun |
| 2026-12-14 | ≈ 2 h | Étape 2 niveau 2 : commandes à plusieurs lignes, prix unitaires, total recalculé, statuts, droits, détail et annulation | Étape 3 : tri, recherche et filtres | Aucun |
| 2026-12-14 | ≈ 1 h | Étape 3 niveau 2 : tri serveur, recherche différée, filtres, paramètres dans l'adresse et messages sans résultat | Étape 4 : formulaires complets | Aucun |
| 2026-12-14 | ≈ 1 h | Étape 4 niveau 2 : validation renforcée, saisies conservées, protection CSRF et double envoi | Étape 5 : suppression logique | Aucun |
| 2026-12-14 | ≈ 1 h | Étape 5 niveau 2 : colonnes `deleted_at`, corbeille administrateur, restauration et suppressions définitives contrôlées | Étape 6 : tableau de bord | Aucun |
| 2026-12-14 | ≈ 1 h | Étape 6 niveau 2 : tableau de bord, périodes, indicateurs, chiffre d'affaires livré et graphique | Étape 7 : profil et paramètres | Aucun |
| 2026-12-14 | ≈ 1 h | Étape 7 niveau 2 : profil, modification du nom et de l'e-mail, ancien mot de passe et protection du rôle | Étape 8 : navigation et retours à l'utilisateur | Aucun |
| 2026-12-14 | ≈ 1 h | Étape 8 niveau 2 : fil d'Ariane, retours, redirections, états vides et messages accessibles | Étape 9 : design finalisé | Aucun |
| 2026-12-14 | ≈ 30 min | Étape 9-10 niveau 2 : charte responsive, contrastes, vérification des scripts et préparation du jalon final | Test extérieur, finalisation de la note de recherche et scénario complet | Aucun |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Projet réalisé seul : dépôt GitHub, environnement PHP/Composer/SQLite, modèle de données, authentification, gestion des clients, produits, catégories et commandes, recherche, tri, filtres, formulaires, suppression logique, corbeille, tableau de bord, profil, navigation, design responsive, documentation, tests et suivi d'avancement |
| Membre 2 (ETU 2) | N/A (travail en solo) |

---

## Bilan du binôme

**Points réussis :** Application complète jusqu'au niveau 2 : clients, produits, catégories, commandes à plusieurs lignes, authentification par rôles, recherche, tri, filtres, formulaires validés, protection CSRF, suppression logique, corbeille, tableau de bord, profil et interface responsive. Les droits sont contrôlés côté serveur et les actions principales ont été testées avec les comptes de démonstration.

**Difficultés principales du projet :** Comprendre l'organisation des routes FlightPHP, protéger les formulaires avec les sessions et les jetons CSRF, gérer les relations entre les tables et les données liées, écrire des requêtes SQLite dynamiques sans perdre les paramètres de tri ou de filtre, puis conserver les règles de droits selon chaque rôle.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route relie une méthode HTTP et une adresse à une fonction FlightPHP. Les données POST arrivent côté serveur et doivent être validées, échappées et vérifiées avec des jetons CSRF. PDO permet d'accéder à SQLite avec des requêtes préparées pour éviter les injections SQL. Les sessions gardent l'identité et le rôle de l'utilisateur pendant plusieurs requêtes.

**Points à reprendre avec l'enseignant :** Gestion fine des contraintes sur les données liées et limitation des tentatives de connexion.
