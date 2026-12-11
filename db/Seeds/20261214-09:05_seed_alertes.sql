-- Données pour montrer les alertes du tableau de bord
-- Dates relatives : calculées au moment du seed (php db/init.php --fresh)

-- Départ presque complet dans 2 jours : 10 places sur 12 (TNR-FIA-VIP) -> alerte « stock bas »
INSERT OR IGNORE INTO orders (id, reference, id_customer, id_user, date_depart, id_statut) VALUES
    (6, 'RES-20261211-0006', 5, 2, strftime('%Y-%m-%d 08:00', 'now', '+2 days'), 2);
INSERT OR IGNORE INTO order_lines (id_order, id_product, quantite, prix_unitaire) VALUES
    (6, 3, 10, 60000);

-- Départ d'hier encore en attente -> alerte « retard »
INSERT OR IGNORE INTO orders (id, reference, id_customer, id_user, date_depart, id_statut) VALUES
    (7, 'RES-20261211-0007', 6, 3, strftime('%Y-%m-%d 08:00', 'now', '-1 day'), 1);
INSERT OR IGNORE INTO order_lines (id_order, id_product, quantite, prix_unitaire) VALUES
    (7, 2, 1, 35000);

INSERT OR IGNORE INTO order_status_history (id, id_order, ancien_statut, nouveau_statut, id_user) VALUES
    (11, 6, NULL, 1, 2),
    (12, 6, 1, 2, 2),
    (13, 7, NULL, 1, 3);
