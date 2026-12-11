-- Product = trajet vendu (ligne + type de prestation, avec son tarif)
CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,                       -- ex : TNR-FIA-VIP
    ville_depart TEXT NOT NULL,
    ville_arrivee TEXT NOT NULL,
    prix INTEGER NOT NULL CHECK (prix >= 0),         -- en Ariary 
    duree_minutes INTEGER NULL CHECK (duree_minutes > 0),
    places_max INTEGER NOT NULL DEFAULT 18 CHECK (places_max > 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    id_categorie INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL,                            -- suppression logique
    CHECK (ville_depart <> ville_arrivee),
    FOREIGN KEY (id_categorie) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_products_categorie ON products(id_categorie);
CREATE INDEX IF NOT EXISTS idx_products_villes ON products(ville_depart, ville_arrivee);
