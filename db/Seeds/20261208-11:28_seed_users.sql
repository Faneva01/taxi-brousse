-- Jeu de données de démonstration : un compte par rôle
-- Mot de passe de tous les comptes : password123
INSERT OR IGNORE INTO users (nom, prenom, email, mot_de_passe, role) VALUES
    ('Admin',        'Taxi',  'admin@taxi-brousse.mg',        '$2y$10$le1JTYbVqqCLYImZPeE6IuHzwJaKQV3Tqx97mYhAsCxCOji6iusOa', 'administrateur'),
    ('Gestionnaire', 'Taxi',  'gestionnaire@taxi-brousse.mg', '$2y$10$le1JTYbVqqCLYImZPeE6IuHzwJaKQV3Tqx97mYhAsCxCOji6iusOa', 'gestionnaire'),
    ('Utilisateur',  'Taxi',  'utilisateur@taxi-brousse.mg',  '$2y$10$le1JTYbVqqCLYImZPeE6IuHzwJaKQV3Tqx97mYhAsCxCOji6iusOa', 'utilisateur');
