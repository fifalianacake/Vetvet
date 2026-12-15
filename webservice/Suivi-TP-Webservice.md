# Suivi — TP Webservices REST avec versions

**Binôme** : 3903 - 3910
**Classe / promotion** : S5 / P18
**Dépôt Git** : https://github.com/fifalianacake/Vetvet

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 5min | a688b75 |
| 1 | Isoler le modèle | Fait | 10min | b565e6c |
| 2 | Première route API v1 | Fait | 10min | fadef0b |
| 3 | Codes HTTP et erreurs JSON | Fait | 5min | 568ff56 |
| 4 | POST, PUT, DELETE | Fait | 15min | 7c00453 |
| 5 | Validation et format d'erreur v1 | Fait | 10min | f507aec |
| 6 | Pourquoi versionner (exercice) | Fait | 5min | f507aec |
| 7 | Version 2 | Fait | 30min | 2f2e517 |
| 8 | Dépréciation de la v1 | Fait | 5min | b7ebc71 |
| 9 | Documentation | Fait | 5min | 185fbd3 |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 06:54:52 GMT
```

### Partie 3 — 404 JSON

```
curl -i http://localhost:8000/api/v1/commandes/99999
(commande + réponse)
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:05:01 GMT
{"erreur":"Commande introuvable"}

curl -i http://localhost:8000/api/v1/inconnu
url -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:06:00 GMT
{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)

POST : 

curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d 
'{"customer_id":1,"user_id":1,"prix_total":15000,"statut":"draft"}'
HTTP/1.1 201 Created

PUT: 

curl -i -X PUT http://localhost:8000/api/v1/commandes/1 \ \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"prix_total":18000,"statut":"validated"}'
HTTP/1.1 200 OK

DELETE :

curl -i -X DELETE http://localhost:8000/api/v1/commandes/1
HTTP/1.1 204 No Content


```

### Partie 5 — Validation (400)

```
(commande + réponse)
curl -i -X POST http://localhost:8000/api/v1/commandes   -H "Content-Type: application/json" -d '{"customer_id":"1","prix_total":-5}'

HTTP/1.1 400 Bad Request
{"erreur":"prix_total : entier positif attendu"}

```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=draft"

{"data":[{"id":22,"customer_id":10,"prix_total":{"valeur":45000,"devise":"MGA"},"statut":"draft","date_commande":"2026-12-04 10:30:00"},{"id":23,"customer_id":7,"prix_total":{"valeur":75000,"devise":"MGA"},"statut":"draft","date_commande":"2026-12-07 09:05:00"},{"id":25,"customer_id":1,"prix_total":{"valeur":15000,"devise":"MGA"},"statut":"draft","date_commande":"2026-12-15 07:02:18"},{"id":26,"customer_id":1,"prix_total":{"valeur":15000,"devise":"MGA"},"statut":"draft","date_commande":"2026-12-15 07:05:06"},{"id":27,"customer_id":1,"prix_total":{"valeur":15000,"devise":"MGA"},"statut":"draft","date_commande":"2026-12-15 07:16:59"}],"meta":{"page":1,"limite":5,"total":5}}


```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
curl -i http://localhost:8000/api/v1/commandes | head -n 15

HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 08:47:26 GMT
Connection: close
X-Powered-By: PHP/8.3.6
Set-Cookie: vetvet_session=1cq6ep9mhn3e0i0c10h9s3noma; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Set-Cookie: tracy-session=09d019a772; expires=Wed, 15 Dec 2027 14:47:26 GMT; Max-Age=31557600; path=/; HttpOnly
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Un client existant ignore le champ qu'il ne connaît pas, et les champs qu'il lit déjà ne changent pas. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Un client qui lit `date_cmd` ne trouve plus ce champ : pour lui, c'est une suppression. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type change : un client qui affiche ou additionne `montant` comme un nombre reçoit un objet. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Sans ce paramètre, la même requête donne la même réponse qu'avant. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | La racine du JSON n'est plus un tableau : un client qui parcourt directement la réponse échoue. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Un client qui traitait `200` et `[]` comme « aucun résultat » passe dans sa gestion d'erreur, alors que rien n'a échoué. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

L'API renvoie [], un tableau vide, avec un code 200 et l'en tete Content-Type: application/json. Oui, c'est du JSON validé : un tableau vide est une valeur JSON correcte. Le code 200 est le bon, car la ressource " liste des commandes " existe, elle ne contient simplement aucun élément. Le client peut donc parcourir la réponse comme d'habitude, sans cas particuliere

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que la v1 et la v2 exposent les mêmes données : seul le format de sortie change. Le SQL est écrit une seule fois dans CommandeModel, qui renvoie les lignes brutes de la base. Chaque version a ensuite son présentateur, qui met ces lignes à son format : CommandePresenterV1 garde prix_total et date, CommandePresenterV2 les transforme en montant: {valeur, devise} et date_commande. La pagination et le filtre de la v2 passent par des paramètres facultatifs de lister() : la v1 l'appelle sans paramètre et garde son comportement. Une correction dans une requête profite donc aux deux versions, sans risque d'en oublier une.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans un seul fichier : app/models/CommandeModel.php, dans la méthode valider(). Les contrôleurs de la v1 et de la v2 appellent cette même méthode, donc la nouvelle règle s'applique aux deux versions sans les modifier. Seul l'affichage de l'erreur diffère : la v1 renvoie un simple message (la première erreur), la v2 renvoie le détail de chaque champ dans champs.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Oui | — |
| Un élément | Oui | — |
| Élément inexistant (404) | Oui | — |
| Création | Non au premier passage, oui après correction | Les nombres envoyés en texte (`"customer_id":"1"`) étaient refusés (400 au lieu de 201) : `CommandeModel::valider()` les accepte de nouveau. |
| Validation (400) | Non au premier passage, oui après correction | Le message était devenu `customer_id : obligatoire (entier)` : `customer_id : obligatoire` a été rétabli dans `valider()`. |
| Suppression | Oui | — |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | `curl` répondait « no URL specified » : la commande contenait `GET /api/v1/commandes` entre backticks, que le shell exécute. | Donner l'URL complète sans backticks : `curl -i http://localhost:8000/api/v1/commandes`. |
| 7 | En rendant `valider()` plus stricte pour la v2, la v1 a changé : nombres en texte refusés et message d'erreur différent. | Écart trouvé avec `tests/v1.sh`, puis `valider()` corrigée. Question ouverte : modifier en v1 une commande dont le client est supprimé renvoie maintenant 400. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 7 | github copilote  | Écrire `tests/v1.sh`, puis corriger les régressions trouvées dans `valider()` | Utilisée telle quelle | Script lancé par l'IA : 2 écarts trouvés, 15 appels sur 15 identiques après correction |
| 2 et 7 | Claude  | Réponses aux questions de réflexion (section 4) | reformulée | Liste vide testée par `curl` (`[]`, 200) ; le reste par lecture |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
|3903 |  2, 3, 6, 7 (présentateur v1, routes et erreurs v2, tests/v1.sh)|  7 : non-régression et correction de valider()|
|3910 | 1, 4, 5, 7 (modèle, contrôleur et présentateur v2), 8 | |

---

## 9. Bilan

**Trois notions retenues :**

1. **Séparer les données de leur présentation** : le modèle contient le SQL une seule fois, et chaque version de l'API a son présentateur pour le format JSON.
2. **Distinguer un changement compatible d'un changement cassant** : ajouter un élément facultatif ne gêne pas les clients, mais renommer un champ, changer un type ou refuser une donnée acceptée avant peut les casser.
3. **Tester la non-régression** : modifier du code partagé pour la v2 peut changer la v1 sans qu'on le voie. C'est arrivé avec `valider()`, et la comparaison avec les réponses d'avant l'a montré.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Ajouter une authentification, par exemple un jeton par client. Aujourd'hui, n'importe qui peut lire, créer, modifier ou supprimer des commandes par l'API, alors que les pages web exigent une connexion. Le user_id viendrait alors du compte connecté, et non des données envoyées par le client.


