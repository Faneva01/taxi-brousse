-- Statuts possibles d'une réservation
CREATE TABLE IF NOT EXISTS order_status (
    id INTEGER PRIMARY KEY,
    libelle TEXT NOT NULL UNIQUE
);

-- Valeurs fixes insérées
INSERT OR IGNORE INTO order_status (id, libelle) VALUES
    (1, 'en_attente'),
    (2, 'confirmee'),
    (3, 'annulee'),
    (4, 'terminee');

-- Order = réservation saisie par un employé (users) pour un voyageur (customers)
CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,                  -- ex : RES-20261211-0001
    id_customer INTEGER NOT NULL,
    id_user INTEGER NOT NULL,                        
    date_depart TEXT NOT NULL,                       
    id_statut INTEGER NOT NULL DEFAULT 1,         
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT NULL,                            
    FOREIGN KEY (id_customer) REFERENCES customers(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (id_statut) REFERENCES order_status(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders(id_customer);
CREATE INDEX IF NOT EXISTS idx_orders_user ON orders(id_user);
CREATE INDEX IF NOT EXISTS idx_orders_statut ON orders(id_statut);
