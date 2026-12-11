-- Mot de passe oublié

-- Demandes de réinitialisation (pour limiter leur nombre)
CREATE TABLE IF NOT EXISTS password_reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Jetons envoyés par e-mail (seul le hash est stocké)
CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT NULL,                        -- rempli = jeton inutilisable
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
);
