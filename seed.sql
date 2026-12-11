-- Données de démonstration Vetvet (clinique vétérinaire).
-- À exécuter sur une base vide, après schema.sql :
--   sqlite3 app/database.sqlite < schema.sql
--   sqlite3 app/database.sqlite < seed.sql
-- Prix en Ariary. Mots de passe hachés en bcrypt (password_verify) :
--   admin@vetvet.mg  -> admin123
--   *.vet@vetvet.mg  -> gest123
--   accueil*@vetvet.mg -> user123

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- ---------------------------------------------------------------------------
-- Rôles (le visiteur n'est pas connecté : pas de rôle en base)
-- ---------------------------------------------------------------------------
INSERT INTO "Role" (id, libelle) VALUES
    (1, 'Utilisateur'),
    (2, 'Gestionnaire'),
    (3, 'Administrateur');

-- ---------------------------------------------------------------------------
-- Personnel
-- ---------------------------------------------------------------------------
INSERT INTO "User" (id, nom, email, mot_de_passe, id_role, deleted_at) VALUES
    (1, 'Rakotomalala Hery',      'admin@vetvet.mg',      '$2y$12$fR3Fn6TiLx9UN.H7N7Dpt.PPdtrHwvQRXalsJ0GTxVduIcZMtTHHO', 3, NULL),
    (2, 'Dr Andriamanana Lalao',  'lalao.vet@vetvet.mg',  '$2y$12$UDERGcngzfRAeTbMUepei.CMJ5haCldkHhdy2.zxuKx.vA/a.2NUu', 2, NULL),
    (3, 'Dr Rabemananjara Tovo',  'tovo.vet@vetvet.mg',   '$2y$12$UDERGcngzfRAeTbMUepei.CMJ5haCldkHhdy2.zxuKx.vA/a.2NUu', 2, NULL),
    (4, 'Razafindrakoto Miora',   'accueil1@vetvet.mg',   '$2y$12$i16enA20C1UoKfGyDzaKsOqlijy2d6LtMFOPTpYuk0bWrOHzi53Le', 1, NULL),
    (5, 'Randrianarisoa Fanja',   'accueil2@vetvet.mg',   '$2y$12$i16enA20C1UoKfGyDzaKsOqlijy2d6LtMFOPTpYuk0bWrOHzi53Le', 1, NULL),
    -- compte supprimé (corbeille)
    (6, 'Rasolofo Njaka',         'accueil3@vetvet.mg',   '$2y$12$i16enA20C1UoKfGyDzaKsOqlijy2d6LtMFOPTpYuk0bWrOHzi53Le', 1, '2026-10-02 09:15:00');

-- ---------------------------------------------------------------------------
-- Clients (propriétaires d'animaux)
-- ---------------------------------------------------------------------------
INSERT INTO "Customer" (id, nom, telephone, email, deleted_at) VALUES
    (1,  'Rasoanaivo Voahirana',     '034 12 345 67', 'voahirana.rasoanaivo@gmail.com', NULL),
    (2,  'Andrianjafy Tiana',        '033 45 678 90', 'tiana.andrianjafy@yahoo.fr',     NULL),
    (3,  'Ramanantsoa Jean-Claude',  '032 07 112 33', NULL,                             NULL),
    (4,  'Rakotondrabe Sitraka',     '034 98 765 43', 'sitraka.rk@gmail.com',           NULL),
    (5,  'Dupont Marie',             '038 22 410 05', 'marie.dupont@orange.mg',         NULL),
    (6,  'Ravelojaona Haja',         NULL,            'haja.ravelo@gmail.com',          NULL),
    (7,  'Randriamampionona Nirina', '033 61 204 18', NULL,                             NULL),
    (8,  'Rajaonarivelo Mamy',       '034 55 019 72', 'mamy.rajaonarivelo@moov.mg',     NULL),
    (9,  'Ferme Ambohimanga',        '020 22 456 78', 'contact@ferme-ambohimanga.mg',   NULL),
    (10, 'Razanamparany Olivia',     '032 40 887 61', 'olivia.raz@gmail.com',           NULL),
    (11, 'Rabearivelo Toky',         '034 03 561 29', NULL,                             NULL),
    -- client supprimé (corbeille)
    (12, 'Ratsimbazafy Lova',        '033 19 730 44', 'lova.ratsim@gmail.com',          '2026-09-18 14:30:00');

-- ---------------------------------------------------------------------------
-- Catégories
-- ---------------------------------------------------------------------------
INSERT INTO "Category" (id, libelle, deleted_at) VALUES
    (1, 'Consultation', NULL),
    (2, 'Vaccination',  NULL),
    (3, 'Chirurgie',    NULL),
    (4, 'Pharmacie',    NULL),
    (5, 'Toilettage',   NULL),
    -- catégorie supprimée (corbeille)
    (6, 'Pension',      '2026-08-01 08:00:00');

-- ---------------------------------------------------------------------------
-- Actes et produits
-- ---------------------------------------------------------------------------
INSERT INTO "Product" (id, libelle, pu, photo, category_id, deleted_at) VALUES
    -- Consultation
    (1,  'Consultation générale',            25000,  NULL, 1, NULL),
    (2,  'Consultation d''urgence',          50000,  NULL, 1, NULL),
    (3,  'Consultation de suivi',            15000,  NULL, 1, NULL),
    (4,  'Visite à domicile',                60000,  NULL, 1, NULL),
    -- Vaccination
    (5,  'Vaccin antirabique',               20000,  'vaccin-antirabique.jpg', 2, NULL),
    (6,  'Vaccin CHPPiL (chien)',            45000,  'vaccin-chppil.jpg',      2, NULL),
    (7,  'Vaccin typhus-coryza (chat)',      40000,  NULL, 2, NULL),
    (8,  'Rappel annuel',                    35000,  NULL, 2, NULL),
    -- Chirurgie
    (9,  'Stérilisation chatte',             120000, NULL, 3, NULL),
    (10, 'Castration chat',                  80000,  NULL, 3, NULL),
    (11, 'Stérilisation chienne',            250000, NULL, 3, NULL),
    (12, 'Détartrage',                       90000,  NULL, 3, NULL),
    (13, 'Suture de plaie',                  70000,  NULL, 3, NULL),
    -- Pharmacie
    (14, 'Vermifuge comprimé',               5000,   'vermifuge.jpg',     4, NULL),
    (15, 'Antiparasitaire pipette',          18000,  'pipette.jpg',       4, NULL),
    (16, 'Antibiotique (boîte)',             22000,  NULL, 4, NULL),
    (17, 'Collier antipuces',                30000,  'collier.jpg',       4, NULL),
    (18, 'Croquettes vétérinaires 2 kg',     65000,  'croquettes.jpg',    4, NULL),
    -- Toilettage
    (19, 'Bain et séchage',                  30000,  NULL, 5, NULL),
    (20, 'Tonte complète',                   45000,  NULL, 5, NULL),
    (21, 'Coupe de griffes',                 8000,   NULL, 5, NULL),
    (22, 'Nettoyage des oreilles',           10000,  NULL, 5, NULL),
    -- supprimés (corbeille)
    (23, 'Shampoing antiparasitaire',        15000,  NULL, 5, '2026-09-05 11:00:00'),
    (24, 'Pension journalière',              20000,  NULL, 6, '2026-08-01 08:00:00');

-- ---------------------------------------------------------------------------
-- Factures (prix_total recalculé en fin de script)
-- ---------------------------------------------------------------------------
-- user_id : accueil1 (4) a créé les factures impaires, accueil2 (5) les paires
INSERT INTO "Order" (id, customer_id, user_id, "date", deleted_at) VALUES
    (1,  1, 4, '2026-07-06 09:10:00', NULL),
    (2,  2, 5, '2026-07-14 10:45:00', NULL),
    (3,  3, 4, '2026-07-28 15:20:00', NULL),
    (4,  4, 5, '2026-08-03 08:30:00', NULL),
    (5,  5, 4, '2026-08-12 11:05:00', NULL),
    (6,  9, 5, '2026-08-25 14:00:00', NULL),
    (7,  1, 4, '2026-09-02 09:40:00', NULL),
    (8,  6, 5, '2026-09-09 16:15:00', NULL),
    (9,  7, 4, '2026-09-17 10:00:00', NULL),
    (10, 12, 5, '2026-09-17 11:30:00', NULL),
    (11, 8, 4, '2026-09-29 13:50:00', NULL),
    (12, 2, 5, '2026-10-05 09:00:00', NULL),
    (13, 10, 4, '2026-10-13 15:35:00', NULL),
    (14, 4, 5, '2026-10-21 08:45:00', NULL),
    (15, 11, 4, '2026-10-30 17:10:00', NULL),
    (16, 5, 5, '2026-11-04 10:20:00', NULL),
    (17, 9, 4, '2026-11-11 14:40:00', NULL),
    (18, 3, 5, '2026-11-19 09:25:00', NULL),
    (19, 1, 4, '2026-11-27 11:55:00', NULL),
    (20, 8, 5, '2026-12-01 08:15:00', NULL),
    (21, 6, 4, '2026-12-03 15:00:00', NULL),
    (22, 10, 5, '2026-12-04 10:30:00', NULL),
    (23, 7, 4, '2026-12-07 09:05:00', NULL),
    -- facture supprimée (corbeille)
    (24, 2, 5, '2026-11-08 12:00:00', '2026-11-08 12:20:00');

-- Statuts : les anciennes factures sont livrées, les récentes validées ou encore en brouillon
UPDATE "Order" SET statut = 'delivered' WHERE id <= 18;
UPDATE "Order" SET statut = 'validated' WHERE id BETWEEN 19 AND 21;
UPDATE "Order" SET statut = 'cancelled' WHERE id = 14;


-- ---------------------------------------------------------------------------
-- Lignes de facture (pu = prix figé au moment de la facture)
-- ---------------------------------------------------------------------------
INSERT INTO "OrderLine" (order_id, product_id, qty, pu, deleted_at) VALUES
    -- 1 : consultation + rage + vermifuge
    (1,  1,  1, 25000,  NULL),
    (1,  5,  1, 20000,  NULL),
    (1,  14, 2, 5000,   NULL),
    -- 2 : stérilisation chatte
    (2,  1,  1, 25000,  NULL),
    (2,  9,  1, 120000, NULL),
    (2,  16, 1, 22000,  NULL),
    -- 3 : toilettage
    (3,  19, 1, 30000,  NULL),
    (3,  21, 1, 8000,   NULL),
    -- 4 : urgence + suture
    (4,  2,  1, 50000,  NULL),
    (4,  13, 1, 70000,  NULL),
    (4,  16, 2, 22000,  NULL),
    -- 5 : primo-vaccination chiot
    (5,  1,  1, 25000,  NULL),
    (5,  6,  1, 45000,  NULL),
    (5,  15, 1, 18000,  NULL),
    -- 6 : ferme, visite à domicile, vaccination de plusieurs chiens
    (6,  4,  1, 60000,  NULL),
    (6,  5,  6, 20000,  NULL),
    (6,  14, 12, 5000,  NULL),
    -- 7 : suivi
    (7,  3,  1, 15000,  NULL),
    (7,  18, 1, 65000,  NULL),
    -- 8 : chat, vaccin + castration
    (8,  7,  1, 40000,  NULL),
    (8,  10, 1, 80000,  NULL),
    -- 9 : toilettage complet (ligne shampoing retirée de la facture)
    (9,  20, 1, 45000,  NULL),
    (9,  22, 1, 10000,  NULL),
    (9,  23, 1, 15000,  '2026-09-17 10:12:00'),
    -- 10 : client supprimé depuis
    (10, 1,  1, 25000,  NULL),
    (10, 8,  1, 35000,  NULL),
    -- 11 : détartrage
    (11, 1,  1, 25000,  NULL),
    (11, 12, 1, 90000,  NULL),
    -- 12 : contrôle post-opératoire
    (12, 3,  1, 15000,  NULL),
    (12, 14, 1, 5000,   NULL),
    -- 13 : stérilisation chienne
    (13, 1,  1, 25000,  NULL),
    (13, 11, 1, 250000, NULL),
    (13, 16, 2, 22000,  NULL),
    -- 14 : pharmacie seule
    (14, 15, 3, 18000,  NULL),
    (14, 17, 1, 30000,  NULL),
    -- 15 : urgence
    (15, 2,  1, 50000,  NULL),
    (15, 16, 1, 22000,  NULL),
    -- 16 : rappel annuel
    (16, 8,  1, 35000,  NULL),
    (16, 5,  1, 20000,  NULL),
    (16, 21, 1, 8000,   NULL),
    -- 17 : ferme, croquettes et antiparasitaires
    (17, 18, 4, 65000,  NULL),
    (17, 15, 6, 18000,  NULL),
    -- 18 : toilettage
    (18, 19, 1, 30000,  NULL),
    (18, 20, 1, 45000,  NULL),
    -- 19 : consultation + rappel
    (19, 1,  1, 25000,  NULL),
    (19, 8,  1, 35000,  NULL),
    (19, 14, 2, 5000,   NULL),
    -- 20 : suivi détartrage
    (20, 3,  1, 15000,  NULL),
    -- 21 : chat, rappel + vermifuge
    (21, 1,  1, 25000,  NULL),
    (21, 7,  1, 40000,  NULL),
    (21, 14, 1, 5000,   NULL),
    -- 22 : retrait des fils
    (22, 3,  1, 15000,  NULL),
    (22, 17, 1, 30000,  NULL),
    -- 23 : aujourd'hui
    (23, 1,  1, 25000,  NULL),
    (23, 5,  1, 20000,  NULL),
    (23, 19, 1, 30000,  NULL),
    -- 24 : facture saisie par erreur puis supprimée
    (24, 1,  1, 25000,  '2026-11-08 12:20:00'),
    (24, 6,  1, 45000,  '2026-11-08 12:20:00');

-- ---------------------------------------------------------------------------
-- Total de facture = somme (qty × pu) des lignes.
-- Les lignes retirées d'une facture active ne comptent pas ; une facture
-- supprimée garde le total qu'elle avait avant sa suppression.
-- ---------------------------------------------------------------------------
UPDATE "Order"
SET prix_total = COALESCE((
    SELECT SUM(l.qty * l.pu)
    FROM "OrderLine" l
    WHERE l.order_id = "Order".id
      AND ("Order".deleted_at IS NOT NULL OR l.deleted_at IS NULL)
), 0);

-- ---------------------------------------------------------------------------
-- Stock actuel des produits vendus à l'unité ; les actes (consultations, soins,
-- toilettage) ne sont pas suivis en stock (NULL). Les commandes validées ont déjà
-- engagé leurs quantités : ces chiffres sont les stocks restants.
-- ---------------------------------------------------------------------------
UPDATE "Product" SET stock = CASE id
    WHEN 5  THEN 30   -- vaccin antirabique
    WHEN 6  THEN 22
    WHEN 7  THEN 15
    WHEN 14 THEN 40   -- vermifuge
    WHEN 15 THEN 25
    WHEN 16 THEN 18
    WHEN 17 THEN 12
    WHEN 18 THEN 3    -- croquettes : stock bas
END WHERE id IN (5, 6, 7, 14, 15, 16, 17, 18);

-- ---------------------------------------------------------------------------
-- Historique des statuts : création de chaque commande (par son auteur), puis les
-- changements qui expliquent le statut actuel, faits par le gestionnaire n° 2.
-- ---------------------------------------------------------------------------
INSERT INTO "OrderStatusHistory" (order_id, ancien_statut, nouveau_statut, user_id, "date")
SELECT id, NULL, 'draft', user_id, "date" FROM "Order";
INSERT INTO "OrderStatusHistory" (order_id, ancien_statut, nouveau_statut, user_id, "date")
SELECT id, 'draft', 'validated', 2, datetime("date", '+30 minutes') FROM "Order" WHERE statut IN ('validated', 'delivered');
INSERT INTO "OrderStatusHistory" (order_id, ancien_statut, nouveau_statut, user_id, "date")
SELECT id, 'validated', 'delivered', 2, datetime("date", '+2 hours') FROM "Order" WHERE statut = 'delivered';
INSERT INTO "OrderStatusHistory" (order_id, ancien_statut, nouveau_statut, user_id, "date")
SELECT id, 'draft', 'cancelled', 2, datetime("date", '+1 hour') FROM "Order" WHERE statut = 'cancelled';

-- ---------------------------------------------------------------------------
-- Compte client de démonstration : voahirana.rasoanaivo@gmail.com -> user123,
-- relié à la fiche client n° 1 pour pouvoir passer des commandes
-- ---------------------------------------------------------------------------
INSERT INTO "User" (id, nom, email, mot_de_passe, id_role, deleted_at) VALUES
    (7, 'Rasoanaivo Voahirana', 'voahirana.rasoanaivo@gmail.com', '$2y$12$i16enA20C1UoKfGyDzaKsOqlijy2d6LtMFOPTpYuk0bWrOHzi53Le', 1, NULL);
UPDATE "Customer" SET user_id = 7 WHERE id = 1;

-- Comptes de démonstration : adresses considérées comme vérifiées (pas de lien à ouvrir pour la démo)
UPDATE "User" SET email_verified_at = '2026-12-01 08:00:00';

COMMIT;
