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
| Utilisateur | `accueil1@vetvet.mg` | `user123` |

Le formulaire d'inscription ne crée que des comptes « Utilisateur ».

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
├── middlewares/   connexion obligatoire, rôles, en-têtes de sécurité
├── models/        requêtes SQL
└── views/         gabarit commun (layout.php) et pages
public/            point d'entrée (index.php) et CSS
schema.sql         structure de la base
seed.sql           données de démonstration
maquettes/         wireframes des écrans
```
