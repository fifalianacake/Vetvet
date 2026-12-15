# API VetVet : commandes

API REST en JSON pour lire et gérer les commandes. Deux versions cohabitent :

| Version | Adresse de base | État |
|---|---|---|
| v1 | `/api/v1` | **dépréciée** (retrait le 30/06/2027) |
| v2 | `/api/v2` | stable |

Les exemples utilisent `http://localhost:8000`. Toutes les requêtes avec un corps envoient `Content-Type: application/json`.

## Statuts d'une commande

`draft` (brouillon), `validated` (validée), `delivered` (livrée), `cancelled` (annulée). Tout autre statut est refusé (400).

## Champs envoyés (POST et PUT, identiques en v1 et en v2)

| Champ | Type | POST | PUT | Règle |
|---|---|---|---|---|
| `customer_id` | entier | obligatoire | obligatoire | client existant |
| `prix_total` | entier | obligatoire | obligatoire | supérieur ou égal à 0, en Ariary |
| `statut` | texte | facultatif (`draft` par défaut) | obligatoire | un des quatre statuts |
| `user_id` | entier | obligatoire | ignoré | compte existant qui crée la commande |

La suppression est logique : une commande supprimée n'apparaît plus dans l'API.

---

## Version 1 (dépréciée)

Toutes les réponses v1 contiennent les en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2>; rel="successor-version"`.

| Verbe | Adresse | Description | Succès | Échecs |
|---|---|---|---|---|
| GET | `/api/v1/commandes` | Liste de toutes les commandes | 200 | |
| GET | `/api/v1/commandes/{id}` | Une commande | 200 | 404 |
| POST | `/api/v1/commandes` | Crée une commande | 201 + `Location` | 400 |
| PUT | `/api/v1/commandes/{id}` | Modifie client, statut et prix | 200 | 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Supprime une commande | 204 | 404 |

Une version inconnue (`/api/v9/...`) répond 404 `{"erreur":"Route introuvable"}`.

Format d'erreur v1 : `{ "erreur": "champ : message" }` (une seule erreur à la fois).

### Exemples v1

**Liste**

```bash
curl http://localhost:8000/api/v1/commandes
```
```json
[{"id":1,"customer_id":1,"date":"2026-07-06 09:10:00","statut":"delivered","prix_total":55000,"deleted_at":null}, ...]
```

**Une commande**

```bash
curl http://localhost:8000/api/v1/commandes/1
```
```json
{"id":1,"customer_id":1,"date":"2026-07-06 09:10:00","statut":"delivered","prix_total":55000,"deleted_at":null}
```

**Création** : renvoie l'identifiant créé (statut 201, en-tête `Location: /api/v1/commandes/25`).

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"user_id":1,"prix_total":15000,"statut":"draft"}'
```
```
25
```

**Modification** : renvoie le corps reçu.

```bash
curl -X PUT http://localhost:8000/api/v1/commandes/25 \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"prix_total":18000,"statut":"validated"}'
```
```json
{"customer_id":1,"prix_total":18000,"statut":"validated"}
```

**Suppression** : statut 204, sans corps.

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/25
```

**Erreurs**

```bash
curl -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" \
  -d '{"customer_id":1,"prix_total":-5}'         # 400
```
```json
{"erreur":"prix_total : entier positif attendu"}
```
```bash
curl http://localhost:8000/api/v1/commandes/9999  # 404
```
```json
{"erreur":"Commande introuvable"}
```

---

## Version 2

| Verbe | Adresse | Description | Succès | Échecs |
|---|---|---|---|---|
| GET | `/api/v2/commandes` | Liste paginée, filtrable par statut | 200 | 400 |
| GET | `/api/v2/commandes/{id}` | Une commande | 200 | 404 |
| POST | `/api/v2/commandes` | Crée une commande | 201 + `Location` | 400 |
| PUT | `/api/v2/commandes/{id}` | Modifie client, statut et prix | 200 | 400, 404 |
| DELETE | `/api/v2/commandes/{id}` | Supprime une commande | 204 | 404 |

Paramètres de la liste : `page` (entier ≥ 1, 1 par défaut), `limite` (1 à 100, 10 par défaut), `statut` (un des quatre statuts).

Format d'erreur v2 : `{ "erreur": { "code", "message", "champs" } }`. Codes : `VALIDATION` (400), `JSON_INVALIDE` (400), `NOT_FOUND` (404). `champs` donne le message de chaque champ invalide.

### Exemples v2

**Liste**

```bash
curl "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=delivered"
```
```json
{"data":[
  {"id":1,"customer_id":1,"prix_total":{"valeur":55000,"devise":"MGA"},"statut":"delivered","date_commande":"2026-07-06 09:10:00"},
  {"id":2,"customer_id":2,"prix_total":{"valeur":167000,"devise":"MGA"},"statut":"delivered","date_commande":"2026-07-14 10:45:00"}
 ],
 "meta":{"page":1,"limite":2,"total":17}}
```

**Une commande**

```bash
curl http://localhost:8000/api/v2/commandes/1
```
```json
{"data":{"id":1,"customer_id":1,"prix_total":{"valeur":55000,"devise":"MGA"},"statut":"delivered","date_commande":"2026-07-06 09:10:00"}}
```

**Création** : statut 201, en-tête `Location: /api/v2/commandes/26`, la commande créée dans `data`.

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"user_id":1,"prix_total":15000,"statut":"draft"}'
```
```json
{"data":{"id":26,"customer_id":1,"prix_total":{"valeur":15000,"devise":"MGA"},"statut":"draft","date_commande":"2026-12-15 08:50:17"}}
```

**Modification** : renvoie la commande mise à jour.

```bash
curl -X PUT http://localhost:8000/api/v2/commandes/26 \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"prix_total":18000,"statut":"validated"}'
```
```json
{"data":{"id":26,"customer_id":1,"prix_total":{"valeur":18000,"devise":"MGA"},"statut":"validated","date_commande":"2026-12-15 08:50:17"}}
```

**Suppression** : statut 204, sans corps.

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/26
```

**Erreurs**

```bash
curl -X POST http://localhost:8000/api/v2/commandes -H "Content-Type: application/json" \
  -d '{"customer_id":1,"prix_total":-5}'         # 400
```
```json
{"erreur":{"code":"VALIDATION","message":"Données invalides","champs":{"prix_total":"entier positif attendu","user_id":"obligatoire"}}}
```
```bash
curl "http://localhost:8000/api/v2/commandes?limite=500"   # 400
```
```json
{"erreur":{"code":"VALIDATION","message":"Paramètres invalides","champs":{"limite":"entier entre 1 et 100 attendu"}}}
```
```bash
curl http://localhost:8000/api/v2/commandes/9999            # 404
```
```json
{"erreur":{"code":"NOT_FOUND","message":"Commande introuvable","champs":{}}}
```

---

## Différences entre la v1 et la v2

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ date | `date` | `date_commande` |
| 3 | Forme du montant (`prix_total`) | `15000` | `{ "valeur": 15000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=validated` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |

Autres écarts : la v1 renvoie les colonnes de la base telles quelles (dont `deleted_at`) alors que la v2 n'en expose que cinq ; la création v1 renvoie l'identifiant seul, la v2 renvoie la commande.

## Calendrier

| Date | Événement |
|---|---|
| 15/12/2026 | Mise en ligne de la v2 et dépréciation de la v1 (en-tête `Deprecation: true`) |
| 30/06/2027, 23:59:59 GMT | Retrait de la v1 (`Sunset`) |

## Migrer de la v1 vers la v2

1. Remplacez `/api/v1` par `/api/v2` dans vos adresses.
2. Lisez la liste dans `data` et la pagination dans `meta` ; ajoutez `?page=` et `?limite=` si vous aviez toute la liste.
3. Renommez `date` en `date_commande` et lisez `prix_total.valeur` au lieu de `prix_total`.
4. Pour les erreurs, lisez `erreur.code` et `erreur.champs` au lieu de la chaîne `erreur`.
5. Surveillez l'en-tête `Sunset` de la v1 et terminez la migration avant le 30/06/2027.
