# VetVet

Application web de gestion pour une clinique vétérinaire : clients, produits, factures, comptes et rôles.
Réalisée en PHP avec le micro-framework [FlightPHP](https://docs.flightphp.com) et une base SQLite.

## Prérequis

- PHP 8.1 ou plus, avec l'extension `pdo_sqlite` (vérifier avec `php -m | grep -i sqlite`)
- [Composer](https://getcomposer.org)
- Git

## Installation

```bash
# 1. Récupérer le projet
git clone https://github.com/fifalianacake/Vetvet.git
cd Vetvet

# 2. Installer les dépendances
composer install

# 3. Créer le fichier de configuration (ignoré par Git)
cp app/config/config_sample.php app/config/config.php

# 4. Créer la base SQLite (base.db) avec les données de démonstration
php seed.php --demo
```

`php seed.php --demo` crée les tables à partir de `schema.sql`, puis charge `seed.sql`.

## Lancement

```bash
composer start
```

Ouvrir ensuite <http://localhost:8000> dans le navigateur.

Si le port 8000 est déjà utilisé, lancer le serveur sur un autre port :

```bash
php -S localhost:8080 -t public
```

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@vetvet.mg` | `admin123` |
| Gestionnaire | `lalao.vet@vetvet.mg` | `gest123` |
| Utilisateur (accueil) | `accueil1@vetvet.mg` | `user123` |
| Utilisateur (client) | `voahirana.rasoanaivo@gmail.com` | `user123` |

- `accueil1` (et `accueil2`) voient seulement les commandes qu'ils ont créées : les factures impaires pour `accueil1`, les paires pour `accueil2`.
- Pour **passer une commande**, un compte doit être relié à une fiche client. Dans les données de démonstration, seul `voahirana.rasoanaivo@gmail.com` l'est (fiche client n° 1).
- Le formulaire d'inscription ne crée que des comptes « Utilisateur ». Une inscription crée aussi la fiche client du compte, qui peut donc commander tout de suite.

Les écrans utilisent des bibliothèques en ligne (icônes, police, Chart.js pour le tableau de bord) : il faut une connexion Internet pour un affichage complet. Sans Internet, le tableau de bord affiche ses valeurs dans un tableau à la place du graphique.

## Fonctionnalités et droits par rôle

| Écran | Adresse | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Clients : liste, recherche, tri, détail | `/clients` | ✓ | ✓ | ✓ |
| Clients : création et modification | `/clients/create` | | ✓ | ✓ |
| Produits : liste, filtre par catégorie, détail | `/produits` | ✓ | ✓ | ✓ |
| Produits : création | `/product/create` | | ✓ | |
| Produits : modification | `/produits/N/edit` | | ✓ | ✓ |
| Commandes : liste (filtres client et dates) et détail | `/factures` | ses commandes | toutes | toutes |
| Commandes : saisie (plusieurs lignes, total recalculé) | `/factures/new` | ✓ | | ✓ |
| Commandes : changement de statut, annulation | détail d'une commande | | ✓ | |
| Suppression logique d'un client ou d'un produit (avec confirmation) | fiche | | | ✓ |
| Tableau de bord (commandes du jour, chiffre d'affaires, en attente, graphique par période) | `/dashboard` | | ✓ | ✓ |
| Profil : nom, e-mail, mot de passe (avec l'ancien) | `/profil` (clic sur son nom) | ✓ | ✓ | ✓ |

Règles à connaître :

- **Statuts d'une commande :** Brouillon → Validée → Livrée. Une commande Brouillon ou Validée peut être Annulée. Livrée et Annulée sont définitives.
- **Prix :** le prix du produit est copié dans la ligne au moment de la commande. Changer le prix d'un produit ne modifie donc pas les anciennes commandes.
- **Suppression :** elle est logique (`deleted_at`) : la ligne reste en base mais disparaît des listes. Un client qui a des factures, ou un produit présent dans une facture, ne peut pas être supprimé.
- **Profil :** le rôle ne se change jamais depuis le profil. Une requête qui contient un champ `role` ou `id_role` est refusée (erreur 400).
- **Formulaires :** chaque formulaire POST contient un jeton à usage unique (protection CSRF et contre le double envoi). Un formulaire renvoyé deux fois affiche « Formulaire expiré ou déjà envoyé ».

## Configuration

Les réglages se trouvent dans `app/config/config.php` (copie de `config_sample.php`, ignorée par Git) :

| Réglage | Valeur par défaut | Rôle |
|---|---|---|
| `database.file_path` | `base.db` à la racine | Fichier SQLite utilisé |
| `auth.max_echecs` | `5` | Nombre d'échecs de connexion avant blocage |
| `auth.duree_blocage` | `2 * 60` (2 minutes) | Durée du blocage, en secondes |
| `auth.cookie_secure` | `false` | À mettre à `true` en production (HTTPS) |

La variable d'environnement `VETVET_DB` remplace le chemin de la base. Les tests s'en servent pour travailler sur une base jetable.

## Tests

```bash
php tests/ProfilTest.php
```

Le test crée une base temporaire à partir de `schema.sql` et `seed.sql`, lance le serveur PHP dessus, puis envoie de vraies requêtes. Il vérifie que le rôle ne peut pas être modifié depuis le profil (`role` et `id_role` refusés), que le nom et l'e-mail se modifient, et que le changement de mot de passe exige l'ancien. `base.db` n'est pas modifiée. L'extension PHP `curl` est nécessaire.

## Scénario de démonstration

Partir d'une base neuve (`rm base.db && php seed.php --demo`), puis :

1. **S'inscrire puis se connecter :** `/register` avec un nouveau compte, puis `/login`.
2. **Client avec erreur corrigée :** se connecter en gestionnaire (`lalao.vet@vetvet.mg`), ouvrir « Nouveau client », saisir un e-mail invalide : le message s'affiche sous le champ et la saisie est conservée. Corriger puis enregistrer.
3. **Commande de deux lignes :** se connecter avec le compte créé à l'étape 1 (ou `voahirana.rasoanaivo@gmail.com`), ouvrir « Commandes » → « Nouvelle commande », ajouter deux produits : le total se met à jour pendant la saisie.
4. **Filtrer et trier :** dans `/factures`, filtrer par client ou par dates, trier par total, puis ouvrir le détail d'une commande. Les filtres restent dans l'adresse après un retour ou un rafraîchissement.
5. **Action interdite :** connecté en `accueil1@vetvet.mg`, ouvrir `/factures/2` (créée par `accueil2`) : page 403 « Accès refusé ».
6. **Suppression avec confirmation :** connecté en administrateur, supprimer un client qui a des factures : la suppression est refusée avec un message. Supprimer un client sans facture : il disparaît de la liste.
7. **Tableau de bord :** en gestionnaire, ouvrir `/dashboard`, choisir une période et comparer le nombre de commandes avec la liste `/factures` filtrée sur les mêmes dates.
8. **Mot de passe :** cliquer sur son nom en haut à droite, puis remplir « Changer de mot de passe » : l'ancien est obligatoire. Se déconnecter et se reconnecter avec le nouveau.

## Repartir d'une base vide

```bash
rm base.db
php seed.php --demo   # avec les données de démonstration
# ou
php seed.php          # tables et rôles seulement ; l'administrateur est demandé au clavier
```

## Structure

```
app/
├── config/        configuration, routes (routes.php), services
├── controllers/   lecture de la requête, choix de la réponse
├── middlewares/   connexion obligatoire, rôles, jeton CSRF, en-têtes de sécurité
├── models/        requêtes SQL
├── utils/         messages flash, jeton CSRF, journal des erreurs
└── views/         gabarit commun (layout.php), pages et partials/ (messages, liste vide)
public/            point d'entrée (index.php), CSS et JavaScript
tests/             test du profil (php tests/ProfilTest.php)
schema.sql         structure de la base
seed.sql           données de démonstration
maquettes/         wireframes des écrans
```
