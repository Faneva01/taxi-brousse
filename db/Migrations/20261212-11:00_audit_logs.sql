-- Journal des actions sensibles (jamais de mot de passe ni de jeton)
CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NULL,                     -- auteur (NULL si non connecté)
    user_label TEXT NULL,                     -- nom et email de l'auteur
    action TEXT NOT NULL,                     -- ex : connexion.echec
    cible_type TEXT NULL,                     -- ex : client
    cible_id INTEGER NULL,
    details TEXT NULL,
    ip TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
