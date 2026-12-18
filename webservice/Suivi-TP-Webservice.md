# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | À faire | | |
| 1 | Isoler le modèle | Fait | | 4d38aec |
| 2 | Première route API v1 | Fait | | |
| 3 | Codes HTTP et erreurs JSON | Fait | | |
| 4 | POST, PUT, DELETE | Fait | | |
| 5 | Validation et format d'erreur v1 | Fait | | |
| 6 | Pourquoi versionner (exercice) | Fait | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
curl.exe -i http://127.0.0.1:8099/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json
Corps : tableau JSON de deux commandes (extrait abrégé).
```

### Partie 3 — 404 JSON

```
curl.exe -i http://127.0.0.1:8100/api/v1/commandes/99999
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Commande introuvable."}

curl.exe -i http://127.0.0.1:8100/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
Test exécuté sur une copie isolée de la base, avec un compte gestionnaire et un jeton CSRF.
Les écritures exigent une session connectée et l'en-tete `X-CSRF-Token`.
POST JSON : `{"customer_id":1,"lines":[{"product_id":1,"quantity":1}]}`
PUT JSON : `{"lines":[{"product_id":1,"quantity":3}]}`
POST /api/v1/commandes -> 201 Created
Location: /api/v1/commandes/3
PUT /api/v1/commandes/3 -> 200 OK
DELETE /api/v1/commandes/3 -> 204 No Content (sans corps)
```

### Partie 5 — Validation (400)

```
Vérification PHP sur SQLite en mémoire, sans modifier la base du projet :
- cas valides et invalides : client, ligne vide, produit, quantité, stock disponible
- POST invalide : 400 avec un objet JSON contenant une seule clé `erreur`
- POST valide : 201 ; PUT valide : 200
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | L'ajout d'un champ ne change pas les champs déjà lus par les clients existants. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Les clients qui lisent `date_cmd` ne trouveront plus ce champ. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type et la structure de `montant` changent, ce qui casse les clients qui attendent un nombre. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Les anciens appels sans ce paramètre continuent de fonctionner comme avant. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Les clients qui attendent un tableau à la racine ne pourront plus parcourir la réponse. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Les clients reçoivent un autre statut HTTP et ne peuvent plus traiter le résultat comme une liste vide. |

**Stratégie de versionnement retenue :** version dans l'URL, par exemple `/api/v1/commandes` et `/api/v2/commandes`.

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` avec le statut 200 : c'est un tableau JSON vide valide.

**Partie 2 — Comparez la page `/commandes` et la réponse JSON : quelles données sont identiques, lesquelles diffèrent ?**

Les éléments de résumé viennent du même modèle; la page affiche le HTML et ses contrôles tandis que l'API renvoie un tableau JSON brut. Attention : pour l'instant, l'API n'applique ni les filtres ni la restriction par utilisateur de la page web.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 1 | Les routes sont regroupées dans `index.php`, qui contient aussi du SQL pour d'autres entités. | Les requêtes propres aux commandes (y compris historique, tableau de bord, corbeille et détails client) sont dans `CommandeModel`; le SQL des autres entités reste hors de cette partie. |
| 4 | L'exemple du sujet (`client`, `montant`, `statut`, `date_cmd`) ne correspond pas au schéma réel. | L'API prend `customer_id` et `lines`; elle suit les rôles, le prix catalogue, l'utilisateur connecté, le jeton CSRF et la suppression logique de l'application. |
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 1 | Copilot | Extraire les accès aux commandes dans un modèle partagé sans modifier le comportement web. | Adaptée au schéma SQLite et aux règles existantes du projet. | `php -l` sur le modèle et les routes; test SQLite isolé en mémoire couvrant lecture, création, modification, prix historique, statut, corbeille et suppression définitive. |
| 2 | Copilot | aide avec les routes de lecture v1 | Adaptée; le paramètre de route est traité comme une chaîne, comme Flight le transmet. | `php -l`; `curl.exe` confirme 200 + `application/json` sur la liste et le détail, ainsi qu'un 404 JSON pour une commande absente. |
| 3 | Copilot | aide à centraliser les réponses JSON et renvoyer du JSON pour les routes API inexistantes. | Adaptée à FlightPHP et au gestionnaire 404 HTML existant. | `php -l`; `curl.exe` confirme 404 JSON pour commande absente et route API inconnue; une route inconnue hors API conserve la page HTML 404. |
| 4 | Copilot | aide avec l'ajout  POST, PUT et DELETE | Adaptée au schéma réel et aux règles de rôle/CSRF du projet. | `php -l`; tests sur copie isolée par HTTP vérifient 201 + `Location`, PUT 200, DELETE 204 sans corps, ainsi que l'authentification et le CSRF. |
| 5 | Copilot | aide avec la partage de la validation des commandes entre l'API et les formulaires web. | Adaptée aux champs et règles métier de Gargote. | `php -l`; vérification isolée sur SQLite en mémoire des cas invalides, de la réponse API 400, du POST 201 et du PUT 200. |
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


