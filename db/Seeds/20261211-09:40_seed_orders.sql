-- Réservations saisies par l'utilisateur de démonstration (utilisateur@taxi-brousse.mg)
INSERT OR IGNORE INTO orders (reference, id_customer, id_user, date_depart, id_statut) VALUES
    ('RES-20261211-0001', (SELECT id FROM customers WHERE telephone = '0341100001'), (SELECT id FROM users WHERE email = 'utilisateur@taxi-brousse.mg'), '2026-12-12 06:00', (SELECT id FROM order_status WHERE libelle = 'confirmee')),
    ('RES-20261211-0002', (SELECT id FROM customers WHERE telephone = '0341100002'), (SELECT id FROM users WHERE email = 'utilisateur@taxi-brousse.mg'), '2026-12-12 07:30', (SELECT id FROM order_status WHERE libelle = 'en_attente')),
    ('RES-20261211-0003', (SELECT id FROM customers WHERE telephone = '0321100003'), (SELECT id FROM users WHERE email = 'gestionnaire@taxi-brousse.mg'), '2026-12-13 05:00', (SELECT id FROM order_status WHERE libelle = 'confirmee')),
    ('RES-20261211-0004', (SELECT id FROM customers WHERE telephone = '0331100004'), (SELECT id FROM users WHERE email = 'utilisateur@taxi-brousse.mg'), '2026-12-10 08:00', (SELECT id FROM order_status WHERE libelle = 'terminee')),
    ('RES-20261211-0005', (SELECT id FROM customers WHERE telephone = '0341100001'), (SELECT id FROM users WHERE email = 'utilisateur@taxi-brousse.mg'), '2026-12-15 06:00', (SELECT id FROM order_status WHERE libelle = 'annulee'));

-- prix_unitaire recopié depuis products au moment de la réservation
INSERT OR IGNORE INTO order_lines (id_order, id_product, quantite, prix_unitaire)
SELECT o.id, p.id, l.quantite, p.prix
FROM (
    SELECT 'RES-20261211-0001' AS reference, 'TNR-FIA-VIP' AS code, 2 AS quantite
    UNION ALL SELECT 'RES-20261211-0001', 'TNR-FIA-COL', 1
    UNION ALL SELECT 'RES-20261211-0002', 'TNR-ATB-STD', 1
    UNION ALL SELECT 'RES-20261211-0003', 'TNR-TMM-STD', 3
    UNION ALL SELECT 'RES-20261211-0004', 'TNR-MJN-STD', 1
    UNION ALL SELECT 'RES-20261211-0005', 'TNR-TLE-VIP', 2
) AS l
JOIN orders o   ON o.reference = l.reference
JOIN products p ON p.code = l.code;
