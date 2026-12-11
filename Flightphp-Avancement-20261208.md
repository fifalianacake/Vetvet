# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | TojoRAK |
| ETU 1 (numéro étudiant du membre 1) | 3910 |
| Membre 2 (user git) | fifalianacake |
| ETU 2 (numéro étudiant du membre 2) | 3903 |
| Contexte choisi (gargote, papeterie, autre) | clinique véterinaire |
| Nom du projet | Vetvet |
| Adresse du dépôt Git | https://github.com/fifalianacake/Vetvet |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 08/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 08/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 11/12/2026 |
| 4 | Formulaires complets | Terminé | 11/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 08/12/2026 |
| 6 | Tableau de bord | Terminé | 11/12/2026 |
| 7 | Profil et paramètres | Terminé | 11/12/2026 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 11/12/2026 |
| 9 | Design finalisé | Terminé | 11/12/2026 |
| 10 | Jalon final et démonstration | Terminé | 11/12/2026 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07/12/2026 | les deux |
| Liste des produits avec leur catégorie | [x] | 8/12/26 | 3910 |
| Détail d'un produit | [x] | 08/12/2026 | 3903 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 08/12/2026 | 3910 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 08/12/2026 | 3903 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

- **Clés étrangères :** `Product.category_id`, `Order.customer_id` et `OrderLine.product_id` sont `NOT NULL REFERENCES …`, et `PRAGMA foreign_keys = ON` est activé à la connexion. Un produit ne peut donc pas exister sans catégorie, ni une ligne sans commande ou sans produit.
- **Prix :** `pu NUMERIC NOT NULL CHECK (pu >= 0)`. Un prix négatif est refusé par la base, en plus de la validation PHP. Le prix est copié dans `OrderLine.pu` au moment de la commande (dénormalisation), pour qu'un changement de prix ne modifie pas les anciennes commandes.
- **Quantité :** `qty INTEGER NOT NULL CHECK (qty > 0)`. Un index unique `(order_id, product_id)` empêche d'avoir deux fois le même produit dans une commande.


---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 07/12/2026 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/2026 | 3910 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 08/12/2026 | 3910 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 08/12/2026 | 3910 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 08/12/2026 | 3903 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 08/12/2026 | les deux |
| Un utilisateur ne modifie que ses propres commandes | [x] | 08/12/2026 | ETU 2 |
| Annulation d'une commande par le gestionnaire | [x] | 08/12/2026 | 3903 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**
- Le total d'une commande est calculé à partir de pu * qte dans les lignes de commande. Le prix unitaire est copié pour éviter de fausser le total des anciennes commandes en cas de changement de prix du produit
…

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Chaque facture enregistre le compte qui l'a créée (`Order.user_id`). Tests faits avec `curl`, connecté en secrétaire `accueil1` (qui a créé les factures impaires) :

| Test | Résultat |
|---|---|
| Ouvrir `/factures` | Seules ses propres factures sont listées (1, 3, 5…), aucune de `accueil2` |
| Ouvrir `/factures/1` (la sienne) | Affichée |
| Changer l'identifiant dans l'adresse : `/factures/2` (créée par `accueil2`) | Page 403 « Vous n'avez pas accès à cette page » |
| Ajouter `?user_id=5` à l'adresse de la liste pour voir celles d'un autre | Ignoré : le filtre vient de la session, pas de la requête |
| Envoyer `POST /factures/2/annuler` | Page 403, la facture n'est pas annulée |
| Mêmes pages en gestionnaire ou administrateur | Toutes les factures sont visibles ; le gestionnaire peut annuler |

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 08/12/2026 | 3910 |
| Recherche textuelle avec délai de déclenchement | [x] | 11/12/2026 | 3910 |
| Filtres (statut, date, catégorie) | [x] | 08/12/2026 | 3910 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 08/12/2026 | 3910 |
| Message clair quand aucun résultat ne correspond | [x] | 08/12/2026 | 3910 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

1. Le formulaire de filtres est envoyé en GET : les valeurs sont dans l'adresse (`/clients?nom=rakoto&tri=nom&ordre=asc`).
2. Le contrôleur les lit avec `request()->query` et les range dans un tableau `$filtres`. Il vérifie le tri avec une liste blanche, et la limite et les dates aussi.
3. Le modèle les place dans une requête préparée (`nom LIKE :nom`, `bindValue`). Seuls les noms de colonnes autorisés sont insérés directement dans `ORDER BY`.


**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

- liste des clients, page 1 : 31 ms ;
- liste des clients filtrée par nom et triée : 53 ms ;
- dernière page des clients : 21 ms ;
- liste des commandes triée par date : 144 ms ;
- commandes filtrées par client et par dates : 101 ms

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription (`/register`) | - Nom : obligatoire, 100 caractères maximum<br>- E-mail : adresse valide, 150 caractères maximum<br>- E-mail : pas déjà utilisé par un autre compte<br>- Mot de passe : 8 caractères minimum, 72 maximum<br>- Confirmation : identique au mot de passe | - « Le nom est obligatoire (100 caractères maximum). »<br>- « Saisissez une adresse e-mail valide. »<br>- « Cette adresse e-mail est déjà utilisée. »<br>- « Le mot de passe doit contenir au moins 8 caractères. » / « Le mot de passe est trop long (72 caractères maximum). »<br>- « Les deux mots de passe ne sont pas identiques. » |
| Connexion (`/login`) | - E-mail et mot de passe correspondent à un compte actif (même message dans les deux cas)<br>- Blocage temporaire après trop d'échecs | - « E-mail ou mot de passe incorrect » (401)<br>- « Trop de tentatives. Réessayez dans N minute(s). » (429) |
| Client (création et modification) | - Nom : obligatoire, 100 caractères maximum<br>- Téléphone (facultatif) : 20 caractères maximum, chiffres, espaces et `+` au début uniquement<br>- E-mail (facultatif) : 150 caractères maximum, format valide | - « Le nom est obligatoire. » / « Le nom ne doit pas depasser 100 caracteres. »<br>- « Le telephone ne doit pas depasser 20 caracteres. » / « Le telephone ne doit contenir que des chiffres, des espaces et un + au debut. »<br>- « L'email ne doit pas depasser 150 caracteres. » / « L'email n'est pas valide. » |
| Produit (création et modification) | - Libellé : obligatoire, 150 caractères maximum<br>- Prix : nombre strictement positif<br>- Catégorie : obligatoire et existante | - « Le libelle est obligatoire. » / « Le libelle ne doit pas depasser 100 caracteres. »<br>- « Le Prix doit être un nombre strictement positif »<br>- « La catégorie est obligatoire » / « Cette catégorie n'existe pas. » |
| Commande (`/factures/new`) | - Client : celui du compte connecté , le compte doit avoir une fiche client<br>- Au moins une ligne remplie (lignes vides ignorées, 20 lignes maximum)<br>- Produit : choisi et existant, une seule fois par commande<br>- Quantité : entier entre 1 et 1000 | - « Votre compte n'est relié à aucune fiche client : vous ne pouvez pas passer de commande. »<br>- « Ajoutez au moins un produit à la commande. »<br>- « Choisissez un produit. » / « Ce produit est déjà sur une autre ligne : modifiez plutôt sa quantité. »<br>- « La quantité doit être un nombre entier entre 1 et 1000. » |
| Changement de statut (`/factures/N/statut`) | - Transition autorisée depuis le statut actuel<br>- Statut non modifié entre-temps par quelqu'un d'autre | - « Ce changement de statut n'est pas possible pour une commande « … ». »<br>- « Le statut de cette commande vient d'être modifié par quelqu'un d'autre. » |
| Suppression d'un client | Refusée si le client a des factures | « Ce client a N facture(s), il ne peut pas être supprimé. » |
| Suppression d'un produit | Refusée si le produit figure dans des factures | « Cet acte figure dans N facture(s)… » |
| Tous les formulaires POST | Jeton de formulaire valide et encore inutilisé (anti double envoi et CSRF) | « Formulaire expiré ou déjà envoyé. Recommencez depuis la page précédente. » (403) |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

On a choisi le **blocage** : un client qui a des factures ne peut pas être supprimé, et le message « Ce client a N factures, il ne peut pas être supprimé » s'affiche. Les clés étrangères n'ont pas de `ON DELETE CASCADE` : une suppression en cascade effacerait des factures, qui sont des documents à conserver. La suppression normale est logique (`deleted_at`), donc les anciennes commandes gardent leurs données. Elles affichent « (client supprimé) » si besoin.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 11/12/2026 | 3910 |
| Chiffre d'affaires | [x] | 11/12/2026 | 3910 |
| Commandes en attente | [x] | 11/12/2026 | 3910 |
| Choix de la période | [x] | 11/12/2026 | 3910 |
| Graphique d'évolution adapté à la donnée | [x] | 11/12/2026 | 3910 |
| Totaux identiques à ceux des listes | [x] | 11/12/2026 | 3910 |

**Type de graphique choisi et justification :** On a choisi un Bar Chart car les données sont réparties par période (mois ou jour). Line chart n'est pas adapté car une projection sur la courbe à une date sans donnée aurait chiffre d'affaires correspondant.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT 
     strftime('%Y-%m-%d', "date") AS cle,
     SUM(prix_total) AS ca,
     COUNT(*) AS commandes
FROM "Order"
WHERE deleted_at IS NULL
  AND statut IN ('draft', 'validated', 'delivered')
  AND date("date") BETWEEN :du AND :au
GROUP BY cle
ORDER BY cle;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Le role n'est pas modifiable

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

- **Listes des clients, des produits et des commandes :** les filtres, le tri et la page sont dans l'adresse (GET), donc ils sont conservés après un retour ou un rafraîchissement.
- **Formulaires de création et de modification** (client, produit, commande) : après l'envoi, le serveur redirige vers la fiche (Post/Redirect/Get). Rafraîchir n'envoie donc pas le formulaire une deuxième fois, et le message flash ne s'affiche qu'une fois.
- **Fiches de détail :** on y revient avec le bouton retour sans message « renvoyer le formulaire ? ».

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : 4.91)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …** 3f4420c9924ce93b8c8353d956b61507971da80f

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 2 | Claude | Migration de la base : ajouter `Order.user_id` (créateur de la commande), `Order.statut` et `Customer.user_id` à la base déjà remplie, sans la reconstruire | Migration jouée d'abord sur une copie de `base.db`, puis `PRAGMA foreign_key_check` et comptage des lignes par compte et par statut ; base neuve reconstruite avec `schema.sql` + `seed.sql` pour comparer ; pages rechargées avec chaque rôle | `seed.sql` corrigé (virgule manquante dans les lignes de commandes) ; `creer()` complété pour enregistrer le compte connecté, sinon la création échouait sur la colonne obligatoire |
| 9 | Claude | Migration du design : remplacer la feuille de style de départ par le Bold Design System (`public/css/app.css`, `layout.php`, vues clients et inscription) | … | … |
| 10 | Claude |Formatter et detailler le README.md pour le niveau 2 | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 8/12/26 | 2h30 | Developement,Avancement,Base de donnes | yableau de bord,profil utilisateurs,design finalisés | … |
| 11/12/26 | 2h | Tableau de bord,profil utilisateurs,design finalisés | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 3910) | Liste des produits avec leur catégorie, création et modification d'un produit ; création d'une commande à plusieurs lignes (prix unitaire copié, total recalculé) ; liste des commandes avec tri, filtres et pagination ; intégration du design; Tableau de Bord; Formulaires |
| Membre 2 (ETU 3903) | Détail d'un produit et d'une commande ; droits par rôle (création de produit réservée au gestionnaire, un utilisateur ne voit que ses propres commandes) ; statuts des commandes et changements de statut, annulation par le gestionnaire ; suppression logique d'un produit avec confirmation ; messages de succès et d'erreur, pages 403/404/500 |

---

## Bilan du binôme

**Points réussis :** Bon déroulement lors des commits, pas de conflits

**Difficultés principales du projet :** 

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Créations et gestions  de Tokens CSRF.

**Points à reprendre avec l'enseignant :** …

