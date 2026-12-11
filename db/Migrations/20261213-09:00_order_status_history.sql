-- Historique des changements de statut des réservations
CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_order INTEGER NOT NULL,
    ancien_statut INTEGER NULL,               -- NULL = création
    nouveau_statut INTEGER NOT NULL,
    id_user INTEGER NOT NULL,                 -- qui a fait le changement
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_order) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (ancien_statut) REFERENCES order_status(id),
    FOREIGN KEY (nouveau_statut) REFERENCES order_status(id),
    FOREIGN KEY (id_user) REFERENCES users(id)
);

