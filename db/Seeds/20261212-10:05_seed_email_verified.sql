-- Comptes de démonstration : adresse déjà vérifiée
UPDATE users SET email_verified_at = datetime('now')
WHERE id IN (1, 2, 3) AND email_verified_at IS NULL;
