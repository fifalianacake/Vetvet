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
    "date" TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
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