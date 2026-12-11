-- Customer = voyageur
CREATE TABLE IF NOT EXISTS customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL CHECK (length(trim(nom)) > 0),
    prenom TEXT,
    telephone TEXT NOT NULL UNIQUE,                  -- identifiant pratique au guichet
    cin TEXT NULL UNIQUE,                            -- carte d'identité (facultative)
    email TEXT NULL COLLATE NOCASE,
    adresse TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL                             -- suppression logique
);

CREATE INDEX IF NOT EXISTS idx_customers_nom ON customers(nom, prenom);
