-- Mot de passe oublié (niveau 3)

-- Chaque demande, que le compte existe ou non : sert à limiter le nombre de demandes
-- par adresse et par IP (même comportement pour une adresse inconnue, rien n'est révélé).
CREATE TABLE IF NOT EXISTS password_reset_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL COLLATE NOCASE,
    ip TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_reset_requests_email ON password_reset_requests(email, created_at);
CREATE INDEX IF NOT EXISTS idx_reset_requests_ip ON password_reset_requests(ip, created_at);

-- Jetons de réinitialisation : seul le hash SHA-256 du jeton est stocké.
-- used_at rempli = jeton utilisé ou remplacé par une demande plus récente (inutilisable).
CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets(id_user);
