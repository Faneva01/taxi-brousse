-- Préférences de chaque compte (une ligne par compte, créée au premier enregistrement)
CREATE TABLE IF NOT EXISTS user_preferences (
    id_user INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'mg')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),  -- alertes du tableau de bord
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
);
