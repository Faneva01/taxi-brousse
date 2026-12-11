-- Vérification de l'adresse e-mail

-- NULL = adresse non vérifiée
ALTER TABLE users ADD COLUMN email_verified_at TEXT NULL;

-- Les comptes déjà existants sont considérés comme vérifiés
UPDATE users SET email_verified_at = created_at;

-- Liens de vérification (email = adresse à confirmer)
CREATE TABLE IF NOT EXISTS email_verifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT NULL,                        -- rempli = lien inutilisable
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
);
