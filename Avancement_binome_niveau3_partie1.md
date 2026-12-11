# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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
| Contexte choisi (gargote, papeterie, autre) | Clinique Vetrinaire |
| Nom du projet | Vetvet |
| Adresse du dépôt Git | https://github.com/fifalianacake/Vetvet |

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
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 11/12/2026 |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | 3903 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | 3903 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | 3903 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | 3903 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | 3903 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | 3903 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | 3903 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes quand l'utilisateur fait la demande. C'est assez long pour ouvrir sa messagerie, et assez court pour qu'un lien oublié dans une boîte mail ou un historique ne serve plus. 24 heures quand l'administrateur envoie le lien, car l'utilisateur ne l'attend pas et peut le lire plus tard. Les deux durées se règlent dans `config.php` (`reinit_duree`, `reinit_duree_admin`).
- Jeton stocké en clair ou haché, avec la raison : haché (SHA-256, colonne `token_hash` de la table `PasswordReset`). Le jeton vaut un mot de passe pendant sa durée de validité : si la base fuite, des jetons en clair permettraient de changer le mot de passe de n'importe qui. SHA-256 suffit (pas besoin de bcrypt) car le jeton est fait de 32 octets aléatoires, impossible à deviner, contrairement à un mot de passe choisi par une personne.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé. `app/utils/Mail.php` ajoute le message à `app/log/mails.log` (dossier ignoré par Git). Le projet tourne en local sans serveur d'envoi. Pour passer à un envoi réel, seule la méthode `Mail::envoyer()` serait à changer.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien donne le droit de changer le mot de passe sans connaître l'ancien : quiconque le récupère (boîte mail piratée, historique du navigateur, ordinateur partagé) peut prendre le compte.
L'expiration limite cette fenêtre à 30 minutes. L'usage unique empêche de réutiliser un lien déjà servi : il est marqué `used_at` dans la même transaction que le changement de mot de passe.
Pour la même raison, une nouvelle demande annule les liens précédents : un seul lien fonctionne à la fois.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | 3903 |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | 3903 |
| Renvoi possible du lien | [x] | 11/12/2026 | 3903 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | 3903 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | 3903 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | 3903 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié peut se connecter, mais il n'a accès qu'à l'**accueil** et à son **profil** : changer de nom ou de mot de passe, corriger une adresse mal saisie, renvoyer le lien. Toutes les autres pages (clients, produits, commandes, tableau de bord, administration) répondent 403 « Vérifiez votre adresse e-mail », avec un bouton pour renvoyer le lien. La règle est une liste blanche (`EmailVerifieMiddleware::CHEMINS_AUTORISES`) : une page ajoutée plus tard est bloquée par défaut.

Justification : l'inscription est ouverte à tous, et un compte inscrit avec l'adresse d'un client existant est relié à sa fiche, donc à ses commandes. Sans vérification, n'importe qui pourrait s'inscrire avec l'adresse d'un autre, voir la liste des clients et passer des commandes au nom de quelqu'un d'autre. On laisse quand même la connexion et le profil ouverts : bloquer la connexion empêcherait de corriger une adresse mal tapée à l'inscription.

Les comptes de démonstration et ceux qui existaient avant cette étape sont considérés comme vérifiés (`seed.sql` et `seed.php`). Ils ont été créés avant l'envoi des liens, et les bloquer couperait l'accès à tous les comptes existants.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | 3910 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | 3910 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | 3910 |
| Changements de rôle enregistrés | [x] | 11/12/2026 | 3910 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | 3910 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | 3910 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | 3910 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée (`login_echec`) | Repérer les tentatives suspectes : beaucoup d'échecs sur un même compte, ou sur des adresses inconnues sont probablement des tentatives d'intrusions. |
| Blocage temporaire (`login_blocage`) | Savoir quand le seuil d'échecs a été atteint, donc quand une attaque par essais répétés a probablement eu lieu. |
| Suppression d'un client (`client_suppression`) | Détecter les suppressions anormales, par exemple un employé qui supprime des fiches qu'il n'est pas censé supprimer. |
| Suppression d'un produit (`produit_suppression`) | Même raison : retrouver qui a retiré un produit du catalogue, et quand. |
| Changement de rôle (`role_changement`) | Repérer les modifications suspectes de privilèges, par exemple un employé qui se retrouve avec des droits qu'il ne devrait pas avoir. Le journal garde l'ancien et le nouveau rôle. |
---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | 3910 |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | 3910 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | 3910 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026 | 3910 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Brouillon (draft) | Validée (validated), Annulée | Utilisateur |
| Validée (validated) | Livrée, Annulée | Gestionnaire |
| Annulée (cancelled) | Pas de statut | Gestionnaire |


---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Page « Lien invalide » (400) : « Ce lien de réinitialisation est expiré, a déjà servi ou a été remplacé par une demande plus récente », avec un bouton « Demander un nouveau lien ». Le formulaire envoyé avec ce lien est refusé aussi (400) et l'ancien mot de passe marche toujours. |
| Jeton de réinitialisation déjà utilisé | Refusé | Première utilisation : mot de passe changé. Deuxième ouverture du lien : 400. Deuxième envoi du formulaire : 400, le mot de passe reste celui choisi la première fois. |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même réponse (303 vers `/login`, corps identique) et même message : « Si un compte correspond à cette adresse, un lien de réinitialisation vient d'y être envoyé ». Seule l'adresse connue reçoit un e-mail. |
| Plusieurs demandes rapprochées | Limite appliquée | Par adresse : 5 demandes en une heure, 3 e-mails envoyés seulement, sans changer le message affiché (ne révèle pas que le compte existe). Par navigateur : la 6e demande en 15 minutes est refusée (429, « Trop de demandes depuis ce navigateur »). |
| Accès au journal avec un compte non administrateur | Refus (403) | Utilisateur et gestionnaire : page 403 « Accès refusé », aucune ligne du journal affichée (même avec `?action=login_echec` dans l'adresse). Sans être connecté : renvoi vers `/login`. Administrateur : 200. |
| Changement de statut non autorisé par un utilisateur | Refus | Aucun bouton de statut sur sa propre commande. `POST /factures/21/statut` forgé : 403, statut inchangé et aucune ligne ajoutée à l'historique. Un gestionnaire qui tente une transition interdite (Livrée → Brouillon) est refusé avec le message « Ce changement de statut n'est pas possible ». |

**Autres tests réalisés :**

Tous les tests du tableau et ceux-ci sont automatisés dans `tests/SecuriteTest.php` (32 vérifications, base jetable) :

- **CSRF :** un changement de rôle envoyé sans jeton, même par l'administrateur, est refusé (403), comme avec un jeton inventé. Avec un vrai jeton, le même changement passe.
- **Droits :** un utilisateur qui ouvre la commande d'un autre (`/factures/2`) reçoit 403. `/admin/comptes` aussi. S'attribuer le rôle Administrateur (`POST /admin/comptes/4/role`) : 403, rôle inchangé.
- **Connexion :** au 5e échec, blocage de 2 minutes (429). Pendant le blocage, même le bon mot de passe est refusé.
- **Fuite du jeton :** la page de réinitialisation envoie `Referrer-Policy: no-referrer` et `Cache-Control: no-store`.
- **Données sensibles :** le journal ne contient ni mot de passe, ni haché, ni jeton. La table `PasswordReset` ne contient que des empreintes SHA-256, jamais le jeton en clair.

Tests complémentaires : `tests/MotDePasseOublieTest.php`, `tests/VerificationEmailTest.php` et `tests/ProfilTest.php` (rôle impossible à modifier depuis le profil).

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 3 | Claude | Je lui ai demandé de modifier seed.php, schema.sql, et seed.sql (Audit) | Table créée | … |
| 4 | Claude | Je lui ai demandé de modifier seed.php, schema.sql, et seed.sql (Historique) | Table créée | … |
| 1 | Claude | Je lui ai demandé de modifier seed.php, schema.sql, et seed.sql (PasswordReset) | Table créée | … |
| 2 | Claude | Je lui ai demandé de modifier seed.php, schema.sql, et seed.sql (EmailVerification) | Table créée | … |
| 6 | Claude | Je lui ai demandé de modifier le README pour les nouvelles fonctionnalités | README compréhensible | … |


**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 1h30 | Mot de passe oublié, vérification email, audit, historique | … | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Audit, Historique, tests  |
| Membre 2 (ETU 2) | Mot de passe oublié, vérification email, tests |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** Mails

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Toutes les actions sensibles doivent être traçables.Les informations sensibles doivent toujours êtres protégées

**Points à reprendre avec l'enseignant :** …
