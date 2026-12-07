-- =====================================================================
--  Schéma SQLite : suivi de consommation électrique
--  Tables : utilisateurs, compteurs, releves, tarifs, journal_audit
--  (identifiants sans accents pour éviter les guillemets dans les requêtes)
-- =====================================================================

-- IMPORTANT : SQLite désactive les clés étrangères par défaut.
-- Cette instruction doit être exécutée à CHAQUE nouvelle connexion.
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- ---------------------------------------------------------------------
-- Utilisateurs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom                 TEXT    NOT NULL,
    email               TEXT    NOT NULL UNIQUE COLLATE NOCASE,   -- unicité insensible à la casse
    mot_de_passe_hash   TEXT    NOT NULL,                         -- jamais le mot de passe en clair
    role                TEXT    NOT NULL DEFAULT 'utilisateur'
                                CHECK (role IN ('admin', 'utilisateur')),
    langue              TEXT    NOT NULL DEFAULT 'fr',            -- code langue de l'interface (fr, en, mg...)
    tentatives_echouees INTEGER NOT NULL DEFAULT 0
                                CHECK (tentatives_echouees >= 0), -- tentatives de connexion échouées
    verrouille_jusqua   TEXT,                                     -- fin du verrouillage (NULL = non verrouillé)
    cree_le             TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ---------------------------------------------------------------------
-- Compteurs (suppression logique via supprime_le)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS compteurs (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER NOT NULL
                            REFERENCES utilisateurs(id) ON DELETE CASCADE,
    libelle         TEXT    NOT NULL,                             -- nom du compteur (ex. « Maison »)
    adresse         TEXT,
    supprime_le     TEXT,                                         -- NULL = actif
    cree_le         TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_compteurs_utilisateur ON compteurs(utilisateur_id);

-- ---------------------------------------------------------------------
-- Relevés mensuels (un seul relevé par compteur et par mois)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS releves (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    compteur_id       INTEGER NOT NULL
                              REFERENCES compteurs(id) ON DELETE CASCADE,
    mois              TEXT    NOT NULL                            -- format 'AAAA-MM'
                              CHECK (
                                  mois GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]'
                                  AND CAST(substr(mois, 6, 2) AS INTEGER) BETWEEN 1 AND 12
                              ),
    index_kwh         REAL    NOT NULL CHECK (index_kwh >= 0),          -- index lu sur le compteur
    consommation_kwh  REAL             CHECK (consommation_kwh >= 0),   -- index du mois - index précédent
    montant           REAL             CHECK (montant >= 0),            -- montant calculé avec le tarif en vigueur
    note              TEXT,
    supprime_le       TEXT,                                             -- NULL = actif
    cree_le           TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (compteur_id, mois)
);

-- L'index UNIQUE(compteur_id, mois) couvre déjà les recherches par compteur.

-- ---------------------------------------------------------------------
-- Tarifs (gérés par les administrateurs uniquement — contrôle côté application)
-- Le tarif applicable = celui dont valide_depuis est la plus récente <= la date voulue.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tarifs (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    prix_kwh       REAL    NOT NULL CHECK (prix_kwh > 0),
    valide_depuis  TEXT    NOT NULL UNIQUE                        -- format 'AAAA-MM-JJ'
                           CHECK (date(valide_depuis) = valide_depuis)
);

-- ---------------------------------------------------------------------
-- Journal d'audit (conservé même si l'utilisateur est supprimé)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS journal_audit (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id  INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    action          TEXT    NOT NULL,                             -- ex. 'creation', 'modification', 'suppression', 'connexion'
    entite          TEXT    NOT NULL,                             -- ex. 'compteur', 'releve', 'tarif'
    entite_id       INTEGER,
    cree_le         TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_audit_utilisateur ON journal_audit(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_audit_entite      ON journal_audit(entite, entite_id);

-- ---------------------------------------------------------------------
-- Vues pratiques : uniquement les éléments non supprimés
-- ---------------------------------------------------------------------
CREATE VIEW IF NOT EXISTS compteurs_actifs AS
    SELECT * FROM compteurs WHERE supprime_le IS NULL;

CREATE VIEW IF NOT EXISTS releves_actifs AS
    SELECT r.*
    FROM releves r
    JOIN compteurs c ON c.id = r.compteur_id
    WHERE r.supprime_le IS NULL
      AND c.supprime_le IS NULL;

COMMIT;

-- ---------------------------------------------------------------------
-- Exemple : tarif en vigueur pour un mois donné (ici '2026-12')
-- ---------------------------------------------------------------------
-- SELECT prix_kwh
-- FROM tarifs
-- WHERE valide_depuis <= '2026-12' || '-01'
-- ORDER BY valide_depuis DESC
-- LIMIT 1;