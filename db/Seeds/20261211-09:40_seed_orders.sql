-- Réservations de démonstration
-- Statuts : 1 en attente, 2 confirmée, 3 annulée, 4 terminée
INSERT OR IGNORE INTO orders (id, reference, id_customer, id_user, date_depart, id_statut) VALUES
    (1, 'RES-20261211-0001', 1, 3, '2026-12-12 06:00', 2),
    (2, 'RES-20261211-0002', 2, 3, '2026-12-12 07:30', 1),
    (3, 'RES-20261211-0003', 3, 2, '2026-12-13 05:00', 2),
    (4, 'RES-20261211-0004', 4, 3, '2026-12-10 08:00', 4),
    (5, 'RES-20261211-0005', 1, 3, '2026-12-15 06:00', 3);

-- Lignes : prix_unitaire = prix du trajet au moment de la réservation
INSERT OR IGNORE INTO order_lines (id_order, id_product, quantite, prix_unitaire) VALUES
    (1, 3, 2, 60000),   -- TNR-FIA-VIP
    (1, 8, 1, 10000),   -- TNR-FIA-COL
    (2, 1, 1, 15000),   -- TNR-ATB-STD
    (3, 4, 3, 30000),   -- TNR-TMM-STD
    (4, 6, 1, 40000),   -- TNR-MJN-STD
    (5, 7, 2, 90000);   -- TNR-TLE-VIP

-- Historique des statuts (id fixe pour ne pas dupliquer)
INSERT OR IGNORE INTO order_status_history (id, id_order, ancien_statut, nouveau_statut, id_user) VALUES
    (1, 1, NULL, 1, 3),
    (2, 1, 1, 2, 3),
    (3, 2, NULL, 1, 3),
    (4, 3, NULL, 1, 2),
    (5, 3, 1, 2, 2),
    (6, 4, NULL, 1, 3),
    (7, 4, 1, 2, 3),
    (8, 4, 2, 4, 2),
    (9, 5, NULL, 1, 3),
    (10, 5, 1, 3, 2);
