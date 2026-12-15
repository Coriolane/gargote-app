# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Coriolane |
| ETU 1 (numéro étudiant du membre 1) | ETU003392 |
| Membre 2 (nom, prénom) | N/A (travail en solo) |
| ETU 2 (numéro étudiant du membre 2) | N/A (travail en solo) |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | gargote-app |
| Adresse du dépôt Git | https://github.com/Coriolane/gargote-app |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [ ] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [ ] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** La réinitialisation de mot de passe avec jeton à usage unique, la vérification d'e-mail, l'historique des statuts et les tests de sécurité automatisés restent à compléter. Le journal des actions sensibles est désormais disponible pour l'administrateur.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 2026-12-14 |
| 2 | Alertes du tableau de bord | Terminé | 2026-12-14 |
| 3 | Préférences de l'utilisateur | Terminé | 2026-12-14 |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 2026-12-14 | ETU003392 |
| Restauration d'un élément | [x] | 2026-12-14 | ETU003392 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 2026-12-14 | ETU003392 |
| Restauration et suppression définitive écrites dans le journal | [x] | 2026-12-14 | ETU003392 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 2026-12-14 | ETU003392 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La restauration ne restaure que l'élément lui-même. Elle remet `deleted_at` à NULL sans restaurer automatiquement des commandes ou lignes liées. Ainsi, un client restauré redevient visible mais ses anciennes commandes restent indépendantes ; un produit restauré redevient disponible dans le formulaire de commande. Cette règle évite de réactiver involontairement des données supprimées avec l'élément principal.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non, la corbeille ne doit pas être vidée automatiquement. Une suppression automatique pourrait effacer définitivement un élément avant qu'un utilisateur autorisé ait vérifié les données liées. L'administrateur décide manuellement de restaurer ou supprimer définitivement depuis la corbeille.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 2026-12-14 | ETU003392 |
| Alerte de commandes en retard | [x] | 2026-12-14 | ETU003392 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 2026-12-14 | ETU003392 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 2026-12-14 | ETU003392 |
| Calcul des alertes réalisé côté base de données | [x] | 2026-12-14 | ETU003392 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 5 unités ; un produit déclenche l'alerte si son stock est strictement inférieur à 5.
- Critère d'une commande en retard : commande non supprimée, au statut `draft` ou `validated`, crée il y a plus de 24 heures.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM products
WHERE deleted_at IS NULL
  AND stock < 5;
```

Le tableau de bord utilise ce même prédicat pour compter les produits. Le lien ouvre `/produits?stock_bas=1`, qui applique le filtre côté SQL.

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 2026-12-14 | ETU003392 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 2026-12-14 | ETU003392 |
| Activation et désactivation des notifications | [x] | 2026-12-14 | ETU003392 |
| Préférences enregistrées côté serveur | [x] | 2026-12-14 | ETU003392 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 2026-12-14 | ETU003392 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les libellés principaux (menus, titres, boutons, messages de succès et d'erreur) sont regroupés dans `lang/fr.php` et `lang/mg.php`, puis rendus par la fonction `t()`. Les fichiers de langue gardent les textes séparés des routes et des vues, et facilitent l'ajout ou la correction d'une traduction. Si une clé manque dans une langue, `t()` retombe sur le français. Les textes passent par l'échappement HTML avant affichage.

**Stockage des préférences :** table `user_preferences` (`user_id` unique, clé étrangère vers `users`, `language`, `notifications`). À la connexion, la langue enregistrée est mise en session. Seules les valeurs `fr` et `mg` sont acceptées ; toute autre valeur retombe sur le français.

**Points ouverts :** les traductions malgaches n'ont pas été relues par un locuteur ; la préférence « notifications » est enregistree mais aucune notification n'est encore envoye.
---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 2026-12-14 | ETU003392 |
| Saisie du formulaire conservée après l'échec | [x] | 2026-12-14 | ETU003392 |
| Bouton pour réessayer | [x] | 2026-12-14 | ETU003392 |
| Détection de l'état en ligne ou hors ligne | [x] | 2026-12-14 | ETU003392 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 2026-12-14 | ETU003392 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Le mode hors ligne du navigateur affiche le message dédié sans effacer le formulaire. Un échec réseau simulé conserve les champs et propose « Réessayer l’envoi ». Le rejeu des mêmes envois client et commande redirige vers leur enregistrement existant ; aucun doublon n'est créé.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si le serveur enregistre la demande mais que la réponse se perd, l'utilisateur peut penser que l'envoi a échoué.
Le formulaire renvoie alors la même clé, stockée avec la création dans une transaction SQLite.
Une clé déjà utilisée renvoie vers l’objet existant au lieu de créer un second objet.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret réel (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux vérifiés dans un navigateur aux tailles mobile (390 px) et ordinateur (1280 px)
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :**

- La réinitialisation par e-mail et la vérification d'adresse ne sont pas implémentées : les tables existent, mais il manque les routes, la livraison du lien et les tests complets.
- L'historique des changements de statut est maintenant enregistré et affiché dans le détail des commandes.
- Les tests automatisés ne sont pas présents ; les parcours ont été vérifiés manuellement avec des requêtes HTTP et un navigateur émulant mobile et ordinateur.
- La reprise hors ligne couvre les créations mais pas les modifications ou suppressions. Le navigateur réel sur un téléphone n'a pas encore été testé physiquement.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit connu :** https://github.com/Coriolane/gargote-app/commit/f44fec21e2cd503b99f5085d97dd51d365f3d81b

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | GitHub Copilot (Copilot SDK dans VS Code) | Ajouter le journal des actions liées à la corbeille et relier restauration/suppression aux éléments | PHP lint, reconstruction SQLite, test HTTP de restauration, vérification du journal administrateur et test du blocage des données liées | J'ai relu les règles, intégré les requêtes préparées et vérifié les actions avec l'administrateur |
| 2 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à l'ajout des alertes de stock bas et de commande en retard au tableau de bord | PHP lint, base reconstruite, alertes comptées dans SQLite et liens HTTP vérifiés sur les listes | J'ai vérifié les critères, le seuil et les résultats affichés puis intégré les changements |
| 3 | GitHub Copilot (Copilot SDK dans VS Code) | Aide à relier la table des préférences aux libellés français/malgaches et aux alertes | PHP lint, test de persistance entre sessions et test d'activation/désactivation des alertes | J'ai vérifié les deux langues et les préférences récupérées depuis la base |
| 4 | GitHub Copilot (Copilot SDK dans VS Code) | Ajouter la reprise après une perte de connexion et empêcher les créations en double lors d'un nouvel essai | PHP lint, schéma exécuté en mémoire, mode hors ligne et échec réseau testés dans le navigateur, rejeu des créations client et commande vérifié | J'ai contrôlé les champs conservés et les destinations de rejeu ; les données de test ont été supprimées |
| 5 | GitHub Copilot (Copilot SDK dans VS Code) | Vérifier les droits, les secrets, la reconstruction SQLite, le responsive et documenter les limites | Requêtes HTTP avec deux rôles, reconstruction SQLite et tailles d'écran 390 px/1280 px testées | J'ai conservé les limites non terminées dans le README |
| 6 | GitHub Copilot (Copilot SDK dans VS Code) | Afficher et enregistrer l'historique des statuts de commande pour préparer le jalon final | PHP lint, reconstruction SQLite et test navigateur du changement brouillon vers validée | J'ai vérifié que l'ancien statut, le nouveau statut et l'utilisateur responsable sont affichés |


**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors du premier essai, l’IA avait proposé de déduire la case « notifications activées » avec `isset()`. Le formulaire envoie pourtant la valeur `"0"` quand les notifications sont décochées : `isset()` la considère présente, donc le réglage restait activé. Je l’ai repéré en enregistrant la préférence désactivée puis en la relisant dans une autre session ; j’ai corrigé le contrôle en comparant explicitement la valeur à `"1"`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une clé d’idempotence identifie une soumission précise. Si le serveur a bien enregistré une création mais que la réponse se perd, le navigateur renvoie la même clé lors du nouvel essai ; la base reconnaît alors la demande et renvoie vers l’objet existant au lieu de le créer une deuxième fois. La clé et la création sont enregistrées ensemble dans une transaction pour éviter un état partiel.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-14 | ≈ 1h | Étape 1 niveau 3 partie 2 : journal des actions, corbeille, restauration, suppression définitive contrôlée et règle des données liées | Étape 2 : alertes du tableau de bord | Aucun |
| 2026-12-14 | ≈ 1h | Étape 2 niveau 3 partie 2 : alertes de stock bas et commandes en retard, liens vers filtres adaptés | Étape 3 : préférences de l'utilisateur | Aucun |
| 2026-12-14 | ≈ 1h | Étape 3 niveau 3 partie 2 : choix français/malgache, alertes activables et préférences conservées en base | Étape 4 : gestion de la perte de connexion | Aucun |
| 2026-12-14 | ≈ 1h | Étape 4 niveau 3 partie 2 : état hors ligne, formulaire conservé, bouton réessayer et anti-doublon avec clé d'idempotence | Étape 5 : contrôle qualité final | Aucun |
| 2026-12-14 | ≈ 30 min | Étape 5 niveau 3 partie 2 : vérification des droits, secrets, base, responsive et limites | Étape 6 : jalon final et démonstration | Aucun |
| 2026-12-15 | ≈ 30 min | Étape 6 niveau 3 partie 2 : affichage de l'historique des statuts et préparation du jalon final | Finaliser les deux fonctions e-mail absentes, committer puis démontrer | Aucun |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Coriolane (ETU003392) — travail en solo : conception et réalisation des étapes 1 à 5 de la partie 2, intégration des fonctionnalités, vérifications manuelles et mise à jour de la documentation. |
| Membre 2 (ETU 2) | N/A — le projet a été réalisé seul, comme indiqué dans les informations du binôme. |

---

## Bilan final du projet

**Points réussis :** L’application réunit les clients, les produits et les commandes avec des droits selon les rôles. Pour cette partie, le journal et la corbeille, les alertes, les préférences persistantes en français ou malgache et la reprise de certaines créations après une erreur réseau ont été ajoutés et vérifiés.

**Difficultés principales du projet :** Comprendre le fonctionnement des routes FlightPHP et les autorisations par rôle, maintenir la cohérence entre les tables liées, gérer les formulaires après une erreur réseau sans créer de doublon et vérifier la persistance réelle des préférences. Les tests ont aussi permis de découvrir et corriger une erreur dans la détection d’une case décochée.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une adresse et une méthode HTTP à un traitement. Un formulaire envoie ses champs au serveur, où ils doivent être validés ; les droits doivent également être revérifiés côté serveur. Les requêtes préparées transmettent les valeurs à SQLite, et les transactions permettent de regrouper des écritures liées afin qu’elles soient validées ou annulées ensemble.

  **Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Au début, l’IA servait surtout à comprendre les étapes et à obtenir des exemples. Maintenant, les demandes sont plus ciblées : examiner le code existant, faire une modification limitée, puis vérifier le résultat avec des tests et corriger les erreurs trouvées. Ses propositions sont relues et ne sont pas considérées comme justes sans vérification.

**Points à reprendre avec l'enseignant :** Comment mettre en place correctement l’envoi réel des liens de vérification d’adresse et de réinitialisation de mot de passe, et quelles protections et quels tests automatisés sont attendus. Il reste aussi à afficher l’historique des statuts dans le détail d’une commande et à vérifier le parcours sur un téléphone réel.
