-- Mot de passe : password123
INSERT OR IGNORE INTO roles (libelle) VALUES
('administrateur'),('gestionnaire'),('utilisateur');

INSERT OR IGNORE INTO users (nom, prenom, email, mot_de_passe, id_role) VALUES
    ('Admin',        'Taxi',  'admin@taxi-brousse.mg',        '$2y$10$le1JTYbVqqCLYImZPeE6IuHzwJaKQV3Tqx97mYhAsCxCOji6iusOa', 1),
    ('Gestionnaire', 'Taxi',  'gestionnaire@taxi-brousse.mg', '$2y$10$le1JTYbVqqCLYImZPeE6IuHzwJaKQV3Tqx97mYhAsCxCOji6iusOa', 2),
    ('Utilisateur',  'Taxi',  'utilisateur@taxi-brousse.mg',  '$2y$10$le1JTYbVqqCLYImZPeE6IuHzwJaKQV3Tqx97mYhAsCxCOji6iusOa', 3);
