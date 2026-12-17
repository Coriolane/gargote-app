# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 2026-12-15 |
| 2 | Vérification de l'adresse e-mail | Terminé | 2026-12-15 |
| 3 | Journal des actions sensibles | Terminé | 2026-12-15 |
| 4 | Historique des changements de statut des commandes | Terminé | 2026-12-15 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 2026-12-15 |
| 6 | Jalon de la partie 1 | En cours | 2026-12-15 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-12-15 | ETU003392 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-12-15 | ETU003392 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-12-15 | ETU003392 |
| Page de saisie du nouveau mot de passe | [x] | 2026-12-15 | ETU003392 |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-12-15 | ETU003392 |
| Message identique que le compte existe ou non | [x] | 2026-12-15 | ETU003392 |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-12-15 | ETU003392 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes, assez de temps pour terminer la procédure tout en limitant la durée d'exposition.
- Jeton stocké en clair ou haché, avec la raison : uniquement son empreinte SHA-256 est enregistrée ; la valeur aléatoire reste dans le lien de démonstration.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé : chaque lien est écrit dans `database/outbox.log` (fichier ignoré par Git) et n'est affiché dans l'application qu'en mode démonstration (désactivable avec `GARGOTE_MODE_DEMO=0`), sans SMTP ni identifiant de messagerie.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien doit expirer pour que l'accès de récupération ne reste pas valable indéfiniment après une fuite.
Il ne doit servir qu'une fois afin qu'une personne ne puisse pas rejouer le même lien après une réinitialisation.
Le serveur vérifie l'expiration, l'usage précédent et le jeton haché avant de modifier le mot de passe.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-12-15 | ETU003392 |
| Lien de vérification envoyé à l'inscription | [x] | 2026-12-15 | ETU003392 |
| Renvoi possible du lien | [x] | 2026-12-15 | ETU003392 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-12-15 | ETU003392 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Dans cette démonstration, un compte nouvellement inscrit reste bloqué à la connexion tant que `email_verified_at` est vide.
Le lien est simulé dans l'application, utilisable une fois pendant 24 heures, puis invalide après usage ou expiration.
Le changement d'adresse e-mail après inscription n'est pas traité par une confirmation séparée ; l'ancienne adresse reste donc celle du profil jusqu'à une évolution ultérieure.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-12-15 | ETU003392 |
| Connexions échouées enregistrées | [x] | 2026-12-15 | ETU003392 |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-12-15 | ETU003392 |
| Changements de rôle enregistrés | [x] | 2026-12-15 | ETU003392 |
| Écran `/journal` réservé à l'administrateur | [x] | 2026-12-15 | ETU003392 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 2026-12-15 | ETU003392 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-12-15 | ETU003392 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `connexion_echec` | Détecter les tentatives d'identification incorrectes sans enregistrer le mot de passe |
| `suppression_logique` | Conserver une trace des éléments déplacés dans la corbeille |
| `suppression_definitive` | Tracer les suppressions irréversibles |
| `restauration` | Prouver qu'un élément supprimé est revenu dans l'application |
| `changement_role` | Tracer les changements d'autorisation entre rôles |
| `changement_statut` | Tracer chaque changement de statut de commande |
| `verification_email` | Prouver qu'une adresse a été vérifiée |
| `mot_de_passe_reinitialise` | Tracer une modification sensible du mot de passe |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-12-15 | ETU003392 |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-12-15 | ETU003392 |
| Affichage chronologique dans le détail d'une commande | [x] | 2026-12-15 | ETU003392 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-12-15 | ETU003392 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Brouillon | Validée, Livrée, Annulée | Gestionnaire ou administrateur |
| Brouillon | Validée | Propriétaire utilisateur |
| Validée | Livrée, Annulée | Gestionnaire ou administrateur |
| Livrée | Aucune | Aucun changement autorisé |
| Annulée | Aucune | Aucun changement autorisé |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | À vérifier après création d'un jeton expiré dans la base |
| Jeton de réinitialisation déjà utilisé | Refusé | Testé : le lien affiche « expiré, invalide ou déjà utilisé » |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Testé avec `GARGOTE_MODE_DEMO=0` : seul le même texte général est affiché. En mode démonstration, le lien n'est montré que pour un compte existant : limite connue, réservée à la démonstration |
| Plusieurs demandes rapprochées | Limite appliquée | Implémentée : maximum 3 demandes en 15 minutes |
| Accès au journal avec un compte non administrateur | Refus (403) | Implémenté côté serveur avec `exiger(['administrateur'])` |
| Changement de statut non autorisé par un utilisateur | Refus | Implémenté avec les rôles et le contrôle du propriétaire |

**Autres tests réalisés :** création d'un compte avec adresse bloquée avant vérification ; vérification avec le lien ; rejeu du lien refusé ; connexion après vérification ; mot de passe réinitialisé puis connexion réussie ; filtre et pagination du journal disponibles.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration simulée

**Adresse du dernier commit connu :** https://github.com/Coriolane/gargote-app/commit/3cb77ac

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | GitHub Copilot (Copilot SDK dans VS Code) | Ajouter mot de passe oublié et vérification d'adresse avec jetons | PHP lint, reconstruction SQLite, tests navigateur de vérification et réinitialisation | J'ai vérifié les liens à usage unique, les blocages et les limites |
| 2 | GitHub Copilot (Copilot SDK dans VS Code) | Ajouter la gestion des rôles et compléter le journal | PHP lint, contrôle des routes administrateur et revue des écritures de journal | J'ai vérifié les droits côté serveur et les données excluant les mots de passe et jetons |
| 3 | GitHub Copilot (Copilot SDK dans VS Code) | Compléter le suivi niveau 3 partie 1 | Lecture des fichiers implémentés et mise à jour honnête des cases | J'ai distingué l'envoi réel de l'envoi simulé |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une réponse peut sembler sûre sans être complète. Ici, une proposition initiale aurait pu simplement créer les jetons sans vérifier leur expiration ou leur usage unique. Le test du rejeu du lien permet de repérer cette omission.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-15 | ≈ 2 h | Implémentation des jetons, de la vérification, de la réinitialisation, du journal filtré et des rôles | Vérifications finales, commit et démonstration | Aucun |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Coriolane (ETU003392) — travail en solo : authentification sécurisée, jetons, journal, rôles, historique des statuts et tests |
| Membre 2 (ETU 2) | N/A — projet réalisé seul |

---

## Bilan de la partie 1

**Points réussis :** Le projet possède maintenant une vérification d'adresse simulée, une réinitialisation par jeton, des protections contre le rejeu et une durée de vie limitée, un journal paginé et filtrable, la gestion des rôles administrateur et l'historique des statuts.

**Difficultés principales :** Comprendre les jetons à usage unique, distinguer hachage et stockage en clair, conserver une réponse identique pour une adresse connue ou inconnue, protéger les routes administrateur et rendre le journal utile sans exposer de données sensibles.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Une sécurité fiable se vérifie côté serveur. Les jetons ne sont pas conservés en clair, doivent expirer et devenir inutilisables après usage. Les droits ne dépendent pas d'un bouton caché : une adresse tapée directement doit quand même être refusée selon le rôle.

**Points à reprendre avec l'enseignant :** Choisir un fournisseur SMTP autorisé, tester les liens avec de vrais e-mails, renforcer les limites de demandes et décider si une vérification complète doit bloquer toutes les routes ou uniquement les actions sensibles.
