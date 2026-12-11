# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | TojoRAK |
| ETU 1 (numéro étudiant du membre 1) | 3910 |
| Membre 2 (nom, prénom) | fifalianacake |
| ETU 2 (numéro étudiant du membre 2) | 3903 |
| Contexte choisi (gargote, papeterie, autre) | Clinique Vétérinaire |
| Nom du projet | VetVet |
| Adresse du dépôt Git | https://github.com/fifalianacake/Vetvet |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | 3903 |
| Restauration d'un élément | [x] | 11/12/2026 | 3903 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | 3903 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | 3903 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | 3903 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Restaurer un client **ne restaure pas de commandes**, et il n'y en a jamais à restaurer : un client qui a des commandes actives ne peut pas être supprimé (règle de blocage du niveau 2). La restauration ne concerne donc que la fiche elle-même. Le lien avec son compte (`user_id`) n'est pas effacé à la suppression : le compte retrouve sa fiche à la restauration.

Deux cas bloquent une restauration, avec un message qui explique quoi faire :

- **Client :** un client actif utilise maintenant la même adresse e-mail (deux fiches actives ne peuvent pas partager une adresse, contrainte `uq_customer_email`). Il faut d'abord modifier l'autre fiche.
- **Produit :** sa catégorie est supprimée. Un produit actif doit toujours avoir une catégorie active, sinon il serait affiché sans catégorie.

Pour la **suppression définitive**, la règle est plus stricte que pour la suppression logique : elle est refusée dès qu'**une commande, même annulée ou supprimée**, référence l'élément. La suppression logique ignore ces commandes, mais les effacer casserait les anciennes factures (lignes sans produit, commande sans client), et les clés étrangères de la base le refuseraient. L'élément reste alors dans la corbeille, et l'écran remplace le bouton par « Suppression définitive impossible ».

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. La suppression définitive est irréversible : elle doit rester une décision de l'administrateur, prise élément par élément et inscrite au journal avec son auteur. Un vidage automatique effacerait sans que personne ne l'ait décidé, et un client supprimé par erreur pourrait disparaître avant que quelqu'un s'en rende compte. Le volume est faible (quelques fiches), donc garder la corbeille ne coûte rien. De plus, la plupart des éléments supprimés figurent dans d'anciennes commandes et ne peuvent de toute façon pas être effacés. La corbeille affiche la date de suppression pour aider l'administrateur à faire le tri. Si la clinique devait respecter une durée maximale de conservation des données personnelles (par exemple pour un client parti), on ajouterait plutôt une anonymisation des fiches anciennes qu'un vidage automatique.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | 3910 |
| Alerte de commandes en retard | [x] | 11/12/2026 | 3910 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | 3910 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | 3910 |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | 3910 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe de 5 unités pour tous les produits (constante `ProductModel::SEUIL_STOCK_BAS`). Un produit est en stock bas quand son stock est suivi (non NULL) et inférieur ou égal à 5, rupture (0) comprise. Les produits sans stock suivi (services) et les produits supprimés sont exclus.
- Critère d'une commande en retard : commande au statut « validée » depuis plus de 7 jours (constante `OrderModel::DELAI_RETARD_JOURS`), donc ni livrée ni annulée. La date de départ est celle de la validation, lue dans l'historique des statuts (`OrderStatusHistory`). À défaut, c'est la date de la commande.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*)
FROM "Product" p
WHERE p.deleted_at IS NULL
  AND p.stock IS NOT NULL
  AND p.stock <= 5;
```
---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ ] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 1h30 | Corbeille, Alertes | Préferences, Perte de connexion | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Alertes |
| Membre 2 (ETU 2) | Corbeille |

---

## Bilan final du projet

**Points réussis :** 
- Contrôle d'accès par rôle (Utilisateur, Gestionnaire, Administrateur) appliqué dans les routes et dans les requêtes : un Utilisateur ne voit que ses propres commandes, et un accès interdit renvoie une page 403.
- Sécurité des formulaires : jeton CSRF à usage unique sur chaque POST, blocage temporaire après des connexions échouées, mots de passe hachés, jetons de réinitialisation et de vérification stockés hachés.
- Traçabilité : journal des actions sensibles (connexions échouées, suppressions, changements de rôle, restaurations) avec écran administrateur, et historique des changements de statut d'une commande.
- Cohérence des données : suppression logique avec corbeille, stock engagé à la validation et remis si la commande est annulée, prix copié dans chaque ligne de commande pour que les anciennes factures ne changent pas.
- Tableau de bord : indicateurs et graphique en barres calculés côté base, et alertes (stock bas, commandes en retard) avec texte, icône et lien vers la liste filtrée.

**Difficultés principales du projet :** 
- Décider des règles métier à l'écrit : ce qu'est une commande en retard, qui peut changer un statut, ce qu'on peut supprimer définitivement.
- Rendre l'affichage correct sur mobile (tableaux larges, menu, formulaires).


**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** 
- Au niveau 1, pas trop besoin de l'aide de l'IA car ce sont des notions fondamentales en web.
- De même pour le niveau 2, juste de l'aide pour l'intégration du design system qu'on a choisi
- Au niveau 3, ces fonctionnalités sont des fonctionnalités qu'on a jamais fait en classe, il a donc fallut plus d'aide de l'IA comme pour l'Audit, les mails et la corbeille.

**Points à reprendre avec l'enseignant :** Les préférences utilisateurs