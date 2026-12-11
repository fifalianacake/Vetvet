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
| Utilisateur | `voahirana.rasoanaivo@gmail.com` | `user123` |

- `accueil1` (et `accueil2`) voient seulement les commandes qu'ils ont créées : les factures impaires pour `accueil1`, les paires pour `accueil2`.
- Un compte n'est pas relié à une fiche client : pour **passer une commande**, l'Utilisateur (ou l'Administrateur) choisit le client dans une liste du formulaire.
- Le formulaire d'inscription ne crée que des comptes « Utilisateur ». Une inscription ne crée aucune fiche client. Le compte peut passer des commandes une fois son adresse e-mail vérifiée (voir « Vérification de l'adresse e-mail »).
- Les adresses des comptes de démonstration sont déjà vérifiées.

Les écrans utilisent des bibliothèques en ligne (icônes, police, Chart.js pour le tableau de bord) : il faut une connexion Internet pour un affichage complet. Sans Internet, le tableau de bord affiche ses valeurs dans un tableau à la place du graphique.

## Fonctionnalités et droits par rôle

| Écran | Adresse | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Clients : liste, recherche, tri, détail | `/clients` | ✓ | ✓ | ✓ |
| Clients : création et modification | `/clients/create` | | ✓ | ✓ |
| Produits : liste (avec stock), filtre par catégorie, détail | `/produits` | ✓ | ✓ | ✓ |
| Produits : création | `/product/create` | | ✓ | |
| Produits : modification | `/produits/N/edit` | | ✓ | ✓ |
| Commandes : liste (filtres client et dates) et détail, avec l'historique des statuts | `/factures` | ses commandes | toutes | toutes |
| Commandes : saisie (plusieurs lignes, total recalculé) | `/factures/new` | ✓ | | ✓ |
| Commandes : changement de statut, annulation | détail d'une commande | | ✓ | |
| Suppression logique d'un client ou d'un produit (avec confirmation) | fiche | | | ✓ |
| Corbeille : restauration et suppression définitive | `/admin/corbeille` | | | ✓ |
| Tableau de bord (commandes du jour, chiffre d'affaires, en attente, graphique par période) | `/dashboard` | | ✓ | ✓ |
| Profil : nom, e-mail, mot de passe (avec l'ancien) | `/profil` (clic sur son nom) | ✓ | ✓ | ✓ |
| Mot de passe oublié (sans être connecté) | `/mot-de-passe-oublie` | ✓ | ✓ | ✓ |
| Comptes : changement de rôle, envoi d'un lien de réinitialisation | `/admin/comptes` | | | ✓ |
| Journal des actions sensibles (liste paginée, filtres action, utilisateur et dates) | `/admin/journal` | | | ✓ |

Règles à connaître :

- **Statuts d'une commande :** Brouillon → Validée → Livrée. Une commande Brouillon ou Validée peut être Annulée. Livrée et Annulée sont définitives. Seul le gestionnaire change le statut ; les transitions sont contrôlées côté serveur.
- **Stock :** chaque produit a un stock facultatif (champ vide : produit non suivi, comme une consultation). La validation d'une commande retire les quantités du stock et est refusée, avec la liste des produits concernés, si le stock est insuffisant. Annuler une commande validée remet les quantités ; un brouillon ne touche pas au stock.
- **Prix :** le prix du produit est copié dans la ligne au moment de la commande. Changer le prix d'un produit ne modifie donc pas les anciennes commandes.
- **Suppression :** elle est logique (`deleted_at`) : la ligne reste en base mais disparaît des listes. Un client qui a des factures, ou un produit présent dans une facture, ne peut pas être supprimé.
- **Corbeille** (`/admin/corbeille`, administrateur) : elle liste les clients et produits supprimés. « Restaurer » les remet dans les listes : un produit revient avec son prix et son stock, un client avec le lien vers son compte. La restauration est refusée si un client actif a repris la même adresse e-mail, ou si la catégorie du produit est supprimée. La suppression définitive n'est possible que depuis la corbeille, et seulement si l'élément ne figure dans aucune commande, même annulée ou supprimée. Restaurations et suppressions définitives apparaissent dans le journal.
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
| `url_application` | `http://localhost:8000` | Adresse du site dans les liens envoyés par e-mail |
| `auth.reinit_duree` | `30 * 60` (30 minutes) | Validité d'un lien « mot de passe oublié » |
| `auth.reinit_duree_admin` | `24 * 60 * 60` (24 heures) | Validité d'un lien envoyé par l'administrateur |
| `auth.reinit_max_par_heure` | `3` | Demandes par adresse et par heure (au-delà, rien n'est envoyé, sans le dire) |
| `auth.reinit_max_par_session` | `5` | Demandes par navigateur sur 15 minutes (au-delà : erreur 429) |
| `auth.verif_duree` | `24 * 60 * 60` (24 heures) | Validité d'un lien de vérification d'adresse |
| `auth.verif_max_par_heure` | `3` | Liens de vérification par compte et par heure (renvois et changements d'adresse) |

Les variables d'environnement `VETVET_DB` et `VETVET_MAILS` remplacent le chemin de la base et celui du fichier des e-mails. Les tests s'en servent pour travailler sur des fichiers jetables.

**Mise à jour d'une base existante :** si `base.db` a été créée avant ces fonctions, lancer `php seed.php` une fois. Le script ajoute ce qui manque sans toucher aux données : la table `PasswordReset` (mot de passe oublié), les tables `AuditLog` (journal) et `OrderStatusHistory` (historique des statuts), et la colonne `Product.stock` (les produits existants sont alors non suivis en stock jusqu'à ce qu'un stock soit saisi).

## Journal des actions sensibles et historique des statuts

**Journal (`AuditLog`).** L'administrateur le consulte sur `/admin/journal` : liste paginée, du plus récent au plus ancien, avec filtres par action, par utilisateur (nom du compte ou e-mail saisi) et par dates. Actions enregistrées :

| Action | Quand |
|---|---|
| Connexion échouée | mauvais mot de passe ou e-mail inconnu (le compte visé est noté s'il existe) |
| Blocage temporaire | le nombre maximal d'échecs (`auth.max_echecs`) est atteint |
| Client supprimé, Produit supprimé | suppression logique par l'administrateur (numéro et nom dans le détail) |
| Rôle modifié | l'administrateur change le rôle d'un compte (ancien et nouveau rôle dans le détail) |
| Lien de réinitialisation envoyé par l'administrateur | depuis `/admin/comptes` |
| Mot de passe réinitialisé par lien | un utilisateur choisit un nouveau mot de passe avec un lien |

Règles : jamais de mot de passe, de jeton ni d'identifiant de session dans le journal, et pas d'adresse IP. Une erreur d'écriture du journal n'empêche pas l'action elle-même (l'erreur va dans `app/log/erreurs.log`). Pour journaliser une nouvelle action : `Audit::enregistrer('action', $userId, $email, $details)` dans le contrôleur, puis son libellé dans `AuditLogModel::LIBELLES`. Les suppressions définitives ne sont pas encore journalisées car elles n'existent pas dans l'application.

**Changement de rôle.** Dans `/admin/comptes`, l'administrateur choisit le rôle d'un compte. Il ne peut pas modifier son propre rôle (il reste donc toujours un administrateur). Le nouveau rôle s'applique à la page suivante de la personne, sans reconnexion.

**Historique des statuts (`OrderStatusHistory`).** Le détail d'une commande affiche, du plus ancien au plus récent, sa création et chaque changement de statut (ancien statut → nouveau statut, date, compte qui l'a fait). La ligne est écrite dans la même transaction que le changement : l'un ne va pas sans l'autre. Les commandes créées avant cette fonction n'ont pas d'historique (« Aucun historique enregistré »).

## Mot de passe oublié et e-mails

L'envoi d'e-mail est **simulé** : chaque message est ajouté à la fin de `app/log/mails.log` (dossier ignoré par Git). Pour la démonstration :

1. Sur la page de connexion, cliquer sur « Mot de passe oublié ? » et saisir `accueil1@vetvet.mg`.
2. Ouvrir le lien `http://localhost:8000/reinitialiser/…` qui se trouve à la fin de `app/log/mails.log` (`tail app/log/mails.log`).
3. Choisir un nouveau mot de passe, puis se connecter avec.

Règles appliquées :

- Le message affiché est le même que l'adresse corresponde à un compte ou non.
- Le jeton est aléatoire (32 octets) et la base n'en garde que l'empreinte SHA-256.
- Le lien est valable 30 minutes et ne sert qu'une fois. Une nouvelle demande annule le lien précédent.
- L'administrateur peut aussi, depuis `/admin/comptes`, envoyer un lien à un utilisateur (valable 24 heures). Il ne voit ni ne choisit le nouveau mot de passe : le mot de passe actuel reste valable tant que l'utilisateur n'a pas utilisé le lien.

## Vérification de l'adresse e-mail

- **À l'inscription**, un lien valable 24 heures est envoyé (simulé, dans `app/log/mails.log`). Le compte peut se connecter tout de suite, mais tant que l'adresse n'est pas confirmée, seuls **l'accueil et le profil** sont accessibles. Les autres pages répondent « Vérifiez votre adresse e-mail » (403), avec un bouton pour renvoyer le lien. Un bandeau le rappelle en haut de chaque page.
- **Renvoi :** bouton « Renvoyer le lien » dans le bandeau ou le profil. Un nouveau lien annule le précédent. Au plus 3 liens par heure.
- **Le lien** ouvre une page avec un bouton « Confirmer l'adresse ». Il fonctionne connecté ou non (par exemple sur un téléphone) et ne sert qu'une fois.
- **Changement d'adresse dans le profil :** le nom change tout de suite. La nouvelle adresse reçoit un lien, et **l'ancienne reste celle du compte** (connexion, e-mails) jusqu'à la confirmation. Le profil affiche « En attente de confirmation ». Après confirmation, l'ancienne adresse reçoit un message qui signale le changement.

Démonstration : s'inscrire, ouvrir « Clients » (refusé), puis ouvrir le lien qui se trouve à la fin de `app/log/mails.log` et cliquer sur « Confirmer l'adresse ».

## Fonctionnalités non terminées

Ce qui n'est pas encore fait (état de `Avancement_binome_niveau3_partie2.md`) :

- **Préférences de l'utilisateur** : pas de table `UserPreference`, pas de choix de la langue (l'interface est uniquement en français), pas d'activation ni de désactivation des notifications. Les préférences ne sont donc pas enregistrées côté serveur et ne peuvent pas être retrouvées depuis un autre navigateur.
- **Perte de connexion** : pas de message dédié quand une requête échoue faute de réseau, pas de conservation de la saisie, pas de bouton « Réessayer », pas de détection de l'état en ligne ou hors ligne, et pas de protection contre un doublon à un nouvel essai. Les formulaires désactivent seulement leur bouton d'envoi après un clic, et le jeton CSRF à usage unique refuse un renvoi.
- **Vérifications** : relecture des parcours principaux sur téléphone et sur ordinateur, test du parcours « prendre une commande » auprès d'une personne extérieure au binôme, tests automatisés sur les parcours critiques (optionnels). Pas de test automatisé pour les alertes du tableau de bord, la liste des clients au choix dans la commande, le stock ni l'historique des statuts.
- **Livrables** : note de recherche (sources incluses) et relecture finale du `README`, de `schema.sql` et de `seed.sql`.

## Tests

```bash
php tests/ProfilTest.php
php tests/MotDePasseOublieTest.php
php tests/VerificationEmailTest.php
php tests/SecuriteTest.php
php tests/CorbeilleTest.php
```

Chaque test crée une base temporaire à partir de `schema.sql` et `seed.sql`, lance le serveur PHP dessus, puis envoie de vraies requêtes. `ProfilTest` vérifie que le rôle ne peut pas être modifié depuis le profil (`role` et `id_role` refusés), que le nom et l'e-mail se modifient, et que le changement de mot de passe exige l'ancien. `MotDePasseOublieTest` vérifie le mot de passe oublié : même message que le compte existe ou non, jeton haché, expiration, usage unique, limites, et réinitialisation par l'administrateur. `SecuriteTest` reprend les tests de sécurité de l'étape 5 du niveau 3 (jeton expiré ou déjà utilisé, adresse inconnue, limites, journal et statuts interdits aux non-autorisés, CSRF, blocage de connexion). `CorbeilleTest` vérifie la corbeille : liste, restauration, refus liés aux données (adresse reprise, catégorie supprimée, commandes annulées ou supprimées), suppression définitive, droits et journal. `VerificationEmailTest` vérifie la vérification d'adresse : lien à l'inscription, pages bloquées avant vérification, renvoi et limite, confirmation par bouton, et changement d'adresse (l'ancienne reste valable jusqu'à la confirmation). `base.db` et `app/log/mails.log` ne sont pas modifiés. L'extension PHP `curl` est nécessaire.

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
9. **Historique et stock :** en gestionnaire, ouvrir une commande Brouillon et la passer à « Validée » : son détail affiche l'historique des statuts. Les croquettes (stock 3) sont refusées à la validation si la commande en demande plus. Annuler une commande validée remet les quantités dans le stock (visible dans `/produits`).
10. **Journal :** saisir un mauvais mot de passe sur la page de connexion, puis se connecter en administrateur et ouvrir `/admin/journal` : la connexion échouée y figure. Changer le rôle d'un compte dans `/admin/comptes` ajoute une ligne « Rôle modifié ».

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
├── utils/         messages flash, jeton CSRF, journal des erreurs (Journal), journal des actions (Audit)
└── views/         gabarit commun (layout.php), pages et partials/ (messages, liste vide)
public/            point d'entrée (index.php), CSS et JavaScript
tests/             tests automatisés (php tests/NomTest.php)
schema.sql         structure de la base
seed.sql           données de démonstration
maquettes/         wireframes des écrans
```
