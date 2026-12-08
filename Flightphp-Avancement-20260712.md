# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | TojoRAK |
| ETU 1 (numéro étudiant du membre 1) | 3910 |
| Membre 2 (nom, prénom) | fifalianacake|
| ETU 2 (numéro étudiant du membre 2) | 3903 |
| Contexte choisi (gargote, papeterie, autre) | clinique véterinaire |
| Nom du projet | VetVet |
| Adresse du dépôt Git | https://github.com/fifalianacake/Vetvet |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 07/12/2026 |
| 7 | Authentification et rôles | Terminé | 07/12/2026 |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** 
- Contexte et nom du projet : les deux
- Dépot Git : les deux : ETU 2
- `.gitignore` en place : ETU 1
- Règles de travail : les deux 

**Difficultés rencontrées :** Pas de difficulté pour cette étape

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.6)
- [x] Composer installé (version : 2.7.1)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Pas de difficultés car les environnements étaient déjà quasiment identiques avant le projet 

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [ ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

1. Le navigateur envoie une requête HTTP (par exemple `GET /clients`) au serveur, qui la confie toujours à `public/index.php` ; ce fichier charge la configuration, les services (base, session) et les routes.
2. Flight cherche dans `app/config/routes.php` la route qui correspond à la méthode et à l'adresse, exécute ses middlewares (en-têtes de sécurité, connexion, rôle), puis appelle la méthode du contrôleur, ici `CustomerController::list`.
3. Le contrôleur demande les données au modèle (requête SQL préparée sur la base SQLite), les passe à une vue qui produit le HTML dans le gabarit commun, et Flight renvoie cette réponse au navigateur, qui l'affiche.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Login | Non | Oui | Oui | Oui |
| Consultation Commandes | Non | Oui | Oui | Oui |
| Création Commandes | Non | Oui | Non | Oui |
| Création Client | Non | Oui | Non | Oui |
| Suppression Client | Non | Non | Non | Oui |
| CRUD Produits | Non | Non | Oui | Non |
| Création / Affectation Roles | Non | Non | Non | Oui |
| Tableau de Bord | Non | Non | Oui | Non |
| Journal des actions | Non | Non | Oui | Oui |
| Corbeille | Non | Oui | Oui | Oui |
| Consultation Produit | Oui | Oui | Oui | Oui |




**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ?  | Ne jamais stocker de mots de passes en clair, utiliser des algorithmes de hachage robustes et lents. Ne pas utiliser MD5 ou SHA-256 seuls car ils permettent d'effectuer rapidement un grand nombre de tentatives. Utilser un salt unique par mot de passe | https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html |
| Session ou jeton : quelle différence ? | La session conserve les informations d'authentification côté serveur, les jetons sont des preuves d'authentifications transmises par le client au serveur. Pour notre projet, il est préférable d'utiliser les sessions car elles offrent un meilleur contrôle des connexions, permissions et déconnexions | https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html https://cheatsheetseries.owasp.org/cheatsheets/JSON_Web_Token_Cheat_Sheet.html |
| Authentification et autorisation : quelle différence ? | L'authentification vérifie *qui* est l'utilisateur, par exemple avec un e-mail et un mot de passe. L'autorisation vient ensuite et vérifie *ce qu'il a le droit de faire*. Un utilisateur peut donc être connecté sans avoir le droit, par exemple, de supprimer un client. | [OWASP – Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) |
| Où vérifier les droits ? | Les droits se vérifient *côté serveur* : un contrôle d'accès n'est efficace que dans du code serveur de confiance, que l'attaquant ne peut pas modifier. Ce contrôle doit avoir lieu à chaque requête. Masquer un bouton ne suffit pas, et tout est refusé par défaut sauf les pages publiques. | [OWASP – Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) ; [OWASP Top 10 2025 – A01 Broken Access Control](https://owasp.org/Top10/2025/A01_2025-Broken_Access_Control/) |
| Que désigne une route ? |Une route désigne une association entre une adresse (URL), une méthode HTTP et une action à exécuter par le serveur. Elle permet de déterminer quelle ressource ou quelle fonctionnalité doit être appelée lorsqu'un client effectue une requête.|---|
| Comment traiter une adresse inexistante ? | Lorsqu'un client demande une adresse qui ne correspond une route inexistante, le serveur doit retourner une erreur HTTP 404 Not Found. | https://www.rfc-editor.org/rfc/rfc9110.html |
| Pagination côté client ou côté serveur ? | La pagination côté serveur, car les clients et les factures d'une clinique s'accumulent au fil des années. Elle évite de charger toutes les données à chaque consultation. | [DEV Community / AppSignal – Offset and Cursor-Based Pagination](https://dev.to/appsignal/understanding-offset-and-cursor-based-pagination-in-nodejs-2ae7) |
| Comment trier et filtrer sans tout charger ? | On confie le travail à la base de données : ORDER BY pour trier, WHERE pour filtrer, LIMIT/OFFSET pour découper. On ajoute des *index* sur les colonnes souvent filtrées ou triées, sinon SQLite doit parcourir toute la table (full table scan). L'URL garde l'état de la liste (recherche, tri, page), qui survit ainsi à un rafraîchissement. | [SQLite – Query Planning](https://sqlite.org/queryplanner.html) |
| En quoi consiste le problème N+1 ? | Le problème N+1 est un problème de performance qui survient lorsqu'une application effectue une requête SQL pour récupérer une liste d'éléments, puis une requête supplémentaire pour récupérer les données associées à chacun de ces éléments. | https://planetscale.com/blog/what-is-n-1-query-problem-and-how-to-solve-it |
| Comment réagir à un identifiant inexistant ? | Lorsqu'un utilisateur demande une ressource avec un identifiant qui n'existe pas, l'application doit retourner une réponse HTTP 404 Not Found. | https://www.rfc-editor.org/rfc/rfc9110.html |
| Où valider les données ? | Il faut valider *sur le serveur*, même quand le navigateur vérifie déjà les mêmes champs. La vérification côté client sert seulement au retour immédiat, car elle se contourne facilement : un attaquant peut fabriquer ses propres requêtes HTTP. La base de données sert de dernier filet, avec ses contraintes (NOT NULL, UNIQUE, CHECK) et ses clés étrangères. | [OWASP – Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) ; [OWASP – Unvalidated Input](https://wiki.owasp.org/index.php/Unvalidated_Input) |
| Comment éviter le double envoi ? | Protéger côté serveur par un *jeton unique* par formulaire et/ou une contrainte UNIQUE en base. | [Wikipédia – Post/Redirect/Get](https://en.wikipedia.org/wiki/Post/Redirect/Get) ; [Flavio Copes – Redirect after a successful POST](https://flaviocopes.com/courses/forms/redirect-after-post/) |
| Suppression logique ou suppression définitive ? | Suppression logique car  : Possibilité de restauration, Conservation d'historique, Possibilité de connaître la date de suppression | https://www.metabase.com/glossary/soft-delete |
| Que devient une donnée liée ? | Les données liées sont conservées mais non consultables ni modifiables | https://www.dbdesigner.net/soft-delete-database-design/ |
| Quels indicateurs pour ce métier ? | Dans le métier vétérinaire, les mêmes indicateurs reviennent souvent : chiffre d'affaires, nouveaux clients, panier moyen, clients actifs. | [ezyVet – How to choose the right KPIs](https://ezyvet.com/blog/how-to-choose-the-right-kpis) |
| Quel graphique pour quelle donnée ? | *Évolution dans le temps → courbe* : elle montre le sens, le rythme et les points de bascule (chiffre d'affaires par mois). *Comparaison entre catégories → barres* : la longueur rend les écarts faciles à lire (top des actes). *Part d'un tout → camembert*, à réserver aux compositions simples avec peu de parts (répartition par catégorie). | [ThoughtSpot – Best Chart Types](https://www.thoughtspot.com/data-trends/data-visualization/best-chart-types) ; [Atlassian – How to choose the right data visualization](https://www.atlassian.com/data/charts/how-to-choose-data-visualization) |
| Quelles modifications demandent une vérification supplémentaire ? | La modification de mot de passe nécessite de vérifier le mot de passe actuel pour éviter qu'une personne ayant accès à une session ouverte de changer le mot de passe. | https://www.dbdesigner.net/soft-delete-database-design/ |
| Quels états prévoir pour chaque écran ? | Chaque écran doit gérer plusieurs situations : chargement (indiquer que les données sont en cours de récupération), vide (expliquer pourquoi rien n'apparaît et proposer une action), succès (confirmer qu'une opération a réussi), erreur (expliquer le problème et proposer de réessayer) et partiel (afficher les données disponibles lorsqu'une partie du chargement échoue). L'état normal affiche les données attendues. Il faut prévoir un retour visuel clair pour chaque situation afin que l'utilisateur comprenne toujours ce qui se passe, plutôt que de se retrouver devant un écran vide sans explication. | [Scott Hurff – The UI Stack (O'Reilly)](https://www.oreilly.com/content/mechanics-interface-design) ; [Medium – Designing for Various UI States](https://medium.com/@mikehlee/designing-for-various-states-823816e49c8d) |
| Comment présenter une erreur sans détail technique ? | Côté utilisateur, on suit la 9e heuristique de Nielsen : un message en langage simple, sans code, qui indique précisément le problème et propose une solution sans accuser l'utilisateur. Côté serveur, on n'affiche jamais de trace d'appel ni d'erreur SQL, qui révéleraient le fonctionnement interne. Le détail technique va dans le *journal du serveur*, et l'écran affiche un message générique. | [UX Collective – Nielsen's ninth usability heuristic](https://uxdesign.cc/jakob-nielsens-ninth-usability-heuristic-for-user-interface-design-43000bf9ddda) ; [OWASP – Improper Error Handling](https://owasp.org/www-community/Improper_Error_Handling) |
---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

- Nous avons gardé : User, Customer, Category, Product, Order, OrderLine. Des contraintes d'unicité ont été utilisée sur les emails, les libellés de categorie et de roles et pour le couple (OrderLine, Product) pour garder la règle de "Un seul produit par ligne de commande". Nous avons géré la suppression logique en utilisant directement un timestamp pour la date de suppression, la colonne est Nulle pour des données actives. 

**Difficultés rencontrées :** 

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/2026 | ETU 1 |
| Pagination | [x] | 07/12/2026 | ETU 1 |
| Détail | [x] | 07/12/2026 | ETU 2 |
| Page 404 pour un identifiant inexistant | [x] | 07/12/2026 | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | 07/12/2026 | ETU 1 |
| Modification | [x] | 07/12/2026 | ETU 1 |
| Suppression avec confirmation | [x] | 07/12/2026 | ETU 2 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

**Organisation du code**

- **Pagination côté serveur** (`LIMIT` / `OFFSET`) : seule la page affichée est chargée ; un `COUNT(*)` avec les mêmes filtres donne le nombre de pages.
- **État de la liste dans l'URL** (filtres, tri, page) : il survit au rafraîchissement et est recopié dans les liens de pagination.
- **Post/Redirect/Get** : après un enregistrement réussi, le serveur redirige vers la liste, ce qui évite un double envoi au rafraîchissement.
- **Navigation** : menu fixe avec la page en cours mise en évidence, fil d'Ariane fourni par le contrôleur et bouton de retour sur chaque écran.

- **Séparation contrôleur / modèle / vue** (`app/controllers`, `app/models`, `app/views`) : le contrôleur lit la requête et décide de la réponse, le modèle contient tout le SQL, la vue ne fait qu'afficher. Une requête SQL ne se trouve donc qu'à un seul endroit.
- **Gabarit commun** (`layout.php`) et vue partielle pour les messages (`partials/flash.php`) : le menu, le fil d'Ariane et les messages sont écrits une seule fois.
- **Droits dans les routes, par middleware** : `AuthMiddleware` (connexion obligatoire) et `RoleMiddleware` (rôles autorisés) sont posés sur des groupes de routes dans `routes.php`. Tout est refusé par défaut, sauf `/login` et `/register`, et on voit d'un coup d'œil qui a accès à quoi.
- **La session ne contient que l'id de l'utilisateur** : le compte et son rôle sont relus en base à chaque requête, donc un changement de rôle ou une suppression de compte s'applique immédiatement.
- **Configuration hors du dépôt** : le chemin de la base et les réglages sont dans `config.php`, ignoré par Git ; `config_sample.php` sert de modèle.

**Gestion des erreurs**

- **Rien de technique à l'écran** : en mode production, une erreur non prévue affiche une page 500 avec une référence ; le détail (message SQL, trace) est écrit dans `app/log/erreurs.log` avec la même référence. En développement, on garde l'écran détaillé de Tracy.
- **Pages 403 et 404 claires**, avec un lien de retour : accès interdit, identifiant inexistant ou client supprimé.
- **Erreurs de base attendues** : la suppression est entourée d'un `try/catch (PDOException)` et affiche « Le client n'a pas pu être supprimé. Réessayez dans un instant. »
- **Messages flash** en session, affichés une seule fois, avec une icône et un libellé (pas seulement une couleur).
- **Connexion** : un seul message, « E-mail ou mot de passe incorrect », pour ne pas révéler si un compte existe ; blocage 15 minutes après 5 échecs.

**Validation**

- **Toujours côté serveur**, dans le modèle (`UserModel::valider`, `CustomerModel::valider`) ; les attributs HTML (`required`, `maxlength`) ne servent qu'au confort.
- **La base comme dernier filet** : contraintes `CHECK`, `NOT NULL`, index `UNIQUE` sur l'e-mail des comptes, et `PRAGMA foreign_keys = ON` à chaque connexion.
- **Requêtes préparées partout** contre l'injection SQL ; la colonne de tri est comparée à une liste blanche avant d'être placée dans la requête.
- **Sorties échappées** avec `htmlspecialchars` contre le XSS.
- **Mots de passe** : `password_hash` / `password_verify`, 8 caractères minimum, e-mail enregistré en minuscules.
- **Règles métier vérifiées avant d'agir** : on compte les factures d'un client avant de le supprimer, pour afficher « Ce client a 3 factures… » plutôt qu'une erreur SQL.
- **Suppression en POST uniquement**, et suppression logique (`deleted_at`) pour pouvoir restaurer.


---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07/12/2026 | ETU 2 |
| Connexion avec mot de passe haché | [x] | 07/12/2026 | ETU 2 |
| Déconnexion | [x] | 07/12/2026 | ETU 2 |
| Protection des pages selon le rôle | [x] | 07/12/2026 | ETU 2 |
| Contrôle des droits sur chaque route | [x] | 07/12/2026 | ETU 2 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Tests faits avec `curl`, en envoyant les requêtes directement, sans passer par les boutons :

| Test | Résultat |
|---|---|
| Visiteur non connecté : ouvrir `/clients`, `/clients/1`, ou envoyer `POST /clients/11/delete` | Redirection vers `/login`, rien n'est affiché ni supprimé |
| Secrétaire (Utilisateur) : envoyer directement `POST /clients/11/delete`, alors que le bouton ne lui est pas affiché | Page 403 « Vous n'avez pas accès à cette page », le client n'est pas supprimé |
| Secrétaire : ouvrir `/clients/1/edit` ou envoyer `POST /clients/1/edit` | Page 403 |
| Gestionnaire : envoyer `POST /clients/11/delete` (suppression réservée à l'administrateur) | Page 403, le client n'est pas supprimé |
| Secrétaire : ajouter `role=Administrateur&id_role=3` dans le formulaire envoyé | Ignoré, toujours 403 : le rôle est relu en base à partir de la session, jamais pris dans la requête |
| Changer l'identifiant dans l'adresse : `/clients/999` (inexistant) et `/clients/12` (client supprimé) | Page 404 « Page introuvable » avec un lien de retour |
| Ouvrir `/clients/1/delete` dans la barre d'adresse (GET) | Erreur 405 : la suppression n'accepte que POST |
| Rétrograder un gestionnaire en base pendant qu'il est connecté, puis réessayer une action réservée | Refusé dès la requête suivante (403), sans attendre une reconnexion |
| Connexion avec un e-mail inconnu, un mauvais mot de passe ou un compte supprimé | Même message « E-mail ou mot de passe incorrect » dans les trois cas |
| 6 tentatives de connexion fausses à la suite | Blocage à la 5ᵉ : « Trop de tentatives. Réessayez dans 15 minutes. », même avec le bon mot de passe |


---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 7/12/26 | 8h | Conception,Application,tests | Design,Avancement | … |
|  |  |  |  | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Navigation,listes,formulaires |
| Membre 2 | Authentification,autorisation,details,suppresion,retour clients |

---

## Bilan du binôme

**Points réussis :**

- L'entité client fonctionne de bout en bout : liste paginée avec filtres et tri, fiche avec les factures du client, création, modification et suppression logique.
- L'authentification est complète : inscription, connexion avec mot de passe haché, déconnexion en POST, blocage après 5 échecs.
- Les droits sont contrôlés côté serveur sur chaque route selon le rôle ; les tests d'actions interdites (étape 7) donnent bien une page 403.
- Les retours à l'utilisateur sont en place : messages flash, états vides, pages 403, 404 et 500 sans détail technique.
- Le travail en branches (une par fonctionnalité, fusionnées dans `dev`) a permis d'avancer à deux en parallèle.

**Difficultés principales du projet :**

- Les conflits de fusion : nous avons modifié les mêmes fichiers (`CustomerController`, `CustomerModel`, `clients/list.php`, `layout.php`). Garder les deux versions sans relire a donné du code cassé (virgule ou accolade manquante, page HTML en double) qu'il a fallu corriger à la main.
- Le temps : les factures, les actes / produits, les catégories et le tableau de bord ne sont pas faits. Seuls les clients sont complets.
- La gestion des erreurs en production : Tracy reprenait la main sur notre page 500 tant que sa barre de débogage restait active.
- La suppression : comprendre qu'un client lié à des factures ne doit pas être supprimé, et qu'il faut compter avant plutôt que laisser passer l'erreur de clé étrangère.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**

- **Routes** : une route associe une méthode HTTP et une adresse à une action. `GET` sert à lire, `POST` à modifier : une suppression en `GET` pourrait être déclenchée par un simple lien. Les middlewares permettent de vérifier la connexion et le rôle avant d'arriver au contrôleur, et tout est refusé par défaut.
- **Données envoyées** : tout ce qui vient du navigateur (formulaire, identifiant dans l'adresse, paramètres de tri) peut être modifié par l'utilisateur. Il faut donc valider côté serveur, ne jamais lire le rôle dans la requête, et échapper les sorties avec `htmlspecialchars`. Après un `POST`, on redirige pour éviter le double envoi.
- **Accès à la base** : requêtes préparées avec PDO contre l'injection SQL, liste blanche pour la colonne de tri, `LIMIT` / `OFFSET` pour la pagination, `JOIN` plutôt qu'une requête par ligne, et `PRAGMA foreign_keys = ON` à chaque connexion SQLite.
- **Session** : elle ne contient que l'identifiant du compte ; le compte et son rôle sont relus en base à chaque requête, et l'identifiant de session est renouvelé à la connexion.

**Points à reprendre avec l'enseignant :**

- La protection CSRF : nos formulaires `POST` n'ont pas de jeton ; comment et quand l'ajouter ?
- Le blocage après 5 échecs de connexion est compté en session, donc contournable en supprimant le cookie : faut-il le stocker en base ?
- La bonne façon de résoudre un conflit de fusion Git sans casser le code.
- Suppression logique et clés étrangères : que doit-on afficher pour une facture dont le client est dans la corbeille ?
- Le niveau 3 (mot de passe oublié, corbeille avec restauration, journal des actions), que nous n'avons pas abordé.
