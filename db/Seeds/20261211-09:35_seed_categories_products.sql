INSERT OR IGNORE INTO categories (libelle, description) VALUES
    ('Standard', 'Place assise en taxi-brousse classique'),
    ('VIP',      'Place confort, climatisation, moins de passagers'),
    ('Colis',    'Envoi de bagage ou de colis sans voyageur');

-- Prix en Ariary. Catégories : 1 Standard, 2 VIP, 3 Colis
INSERT OR IGNORE INTO products (code, ville_depart, ville_arrivee, prix, duree_minutes, places_max, id_categorie) VALUES
    ('TNR-ATB-STD', 'Antananarivo', 'Antsirabe',    15000,  240, 18, 1),
    ('TNR-FIA-STD', 'Antananarivo', 'Fianarantsoa', 35000,  600, 18, 1),
    ('TNR-FIA-VIP', 'Antananarivo', 'Fianarantsoa', 60000,  540, 12, 2),
    ('TNR-TMM-STD', 'Antananarivo', 'Toamasina',    30000,  480, 18, 1),
    ('TNR-TMM-VIP', 'Antananarivo', 'Toamasina',    55000,  450, 12, 2),
    ('TNR-MJN-STD', 'Antananarivo', 'Mahajanga',    40000,  720, 18, 1),
    ('TNR-TLE-VIP', 'Antananarivo', 'Toliara',      90000, 1080, 12, 2),
    ('TNR-FIA-COL', 'Antananarivo', 'Fianarantsoa', 10000,  600, 30, 3);
