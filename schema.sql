CREATE TABLE "Role" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL CHECK (
        length(libelle) BETWEEN 1 AND 50
    ),
    deleted_at TEXT DEFAULT NULL
);

CREATE TABLE "User" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL CHECK (length(nom) BETWEEN 1 AND 100),
    email TEXT NOT NULL CHECK (length(email) <= 150),
    mot_de_passe TEXT NOT NULL CHECK (length(mot_de_passe) <= 255),
    id_role INTEGER NOT NULL REFERENCES "Role" (id) ON UPDATE CASCADE,
    deleted_at TEXT DEFAULT NULL
);

-- Un e-mail ne sert qu'à un seul compte, même supprimé (enregistré en minuscules).
CREATE UNIQUE INDEX IF NOT EXISTS user_email_unique ON "User" (email);

CREATE TABLE "Customer" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL CHECK (length(nom) BETWEEN 1 AND 100),
    telephone TEXT CHECK (
        telephone IS NULL
        OR length(telephone) <= 20
    ),
    email TEXT CHECK (
        email IS NULL
        OR (length(email) <= 150)
    ),
    -- compte avec lequel le client se connecte pour passer ses commandes (NULL : pas de compte)
    user_id INTEGER REFERENCES "User" (id) ON UPDATE CASCADE,
    deleted_at TEXT DEFAULT NULL
);

CREATE TABLE "Category" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL CHECK (
        length(libelle) BETWEEN 1 AND 100
    ),
    deleted_at TEXT DEFAULT NULL
);

CREATE TABLE "Product" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL CHECK (
        length(libelle) BETWEEN 1 AND 150
    ),
    pu NUMERIC NOT NULL CHECK (pu >= 0),
    photo TEXT CHECK (
        photo IS NULL
        OR length(photo) <= 255
    ),
    category_id INTEGER NOT NULL REFERENCES "Category" (id) ON UPDATE CASCADE,
    deleted_at TEXT DEFAULT NULL
);

CREATE TABLE "Order" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES "Customer" (id) ON UPDATE CASCADE,
    user_id INTEGER NOT NULL REFERENCES "User" (id) ON UPDATE CASCADE,
    "date" TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut TEXT NOT NULL DEFAULT 'draft' CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    prix_total NUMERIC NOT NULL DEFAULT 0 CHECK (prix_total >= 0),
    deleted_at TEXT DEFAULT NULL
);

CREATE TABLE "OrderLine" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES "Order" (id) ON UPDATE CASCADE,
    product_id INTEGER NOT NULL REFERENCES "Product" (id) ON UPDATE CASCADE,
    qty INTEGER NOT NULL CHECK (qty > 0),
    pu NUMERIC NOT NULL CHECK (pu >= 0),
    deleted_at TEXT DEFAULT NULL
);

CREATE UNIQUE INDEX uq_role_libelle      ON "Role"(libelle)                 WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX uq_user_email        ON "User"(email)                   WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX uq_customer_email    ON "Customer"(email)               WHERE deleted_at IS NULL;
-- un compte ne correspond qu'à un seul client actif
CREATE UNIQUE INDEX uq_customer_user     ON "Customer"(user_id)             WHERE user_id IS NOT NULL AND deleted_at IS NULL;
CREATE UNIQUE INDEX uq_category_libelle  ON "Category"(libelle)             WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX uq_orderline_produit ON "OrderLine"(order_id, product_id) WHERE deleted_at IS NULL;

CREATE INDEX idx_user_role         ON "User"(id_role);
CREATE INDEX idx_product_category  ON "Product"(category_id);
CREATE INDEX idx_order_customer    ON "Order"(customer_id);
CREATE INDEX idx_order_user        ON "Order"(user_id);
CREATE INDEX idx_orderline_order   ON "OrderLine"(order_id);
CREATE INDEX idx_orderline_product ON "OrderLine"(product_id);
-- ---------------------------------------------------------------------------
-- PasswordReset (niveau 3) : jetons de réinitialisation du mot de passe.
-- Seule l'empreinte SHA-256 du jeton est stockée : une fuite de la base ne donne pas de lien utilisable.
-- used_at : jeton utilisé, ou remplacé par une demande plus récente (un seul jeton valable à la fois).
-- created_by : NULL si l'utilisateur a fait la demande, sinon l'administrateur qui l'a envoyée.
-- Section à garder en fin de fichier : seed.php la rejoue telle quelle sur une base plus ancienne.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS "PasswordReset" (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES "User" (id) ON UPDATE CASCADE,
    token_hash TEXT NOT NULL CHECK (length(token_hash) = 64),
    created_at TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_by INTEGER REFERENCES "User" (id) ON UPDATE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS uq_passwordreset_token ON "PasswordReset"(token_hash);
CREATE INDEX IF NOT EXISTS idx_passwordreset_user ON "PasswordReset"(user_id, created_at);
