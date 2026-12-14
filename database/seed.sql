-- Données de démonstration

INSERT INTO customers (name, phone, email) VALUES
    ('Rakoto Jean', '034 00 000 01', 'jean@example.com'),
    ('Rasoa Marie', '034 00 000 02', NULL),
    ('Andry Paul', NULL, 'paul@example.com');

INSERT INTO categories (name) VALUES
    ('Plat'), ('Soupe'), ('Boisson');

INSERT INTO products (name, price, stock, category_id) VALUES
    ('Vary amin''anana',        2000, 20, 1),
    ('Ravitoto sy henakisoa',   8000, 12, 1),
    ('Akoho sy voanio',         9000, 8, 1),
    ('Romazava',                7000, 15, 1),
    ('Henakisoa sy tsaramaso',  8000, 10, 1),
    ('Soupe chinoise',          6000, 18, 2),
    ('Mi sao',                  6500, 14, 2),
    ('Ranon''ampango',           500, 30, 3),
    ('Jus de fruit',            2500, 25, 3),
    ('Café',                    1000, 3, 3);

-- Commandes saisies par l'utilisateur n°3 (créé dans init.php)
INSERT INTO orders (customer_id, user_id, status, created_at) VALUES
    (1, 3, 'delivered', datetime('now', '-2 hours')),
    (2, 3, 'draft',     datetime('now', '-3 days'));

INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES
    (1, 2, 2, 8000),
    (1, 8, 2,  500),
    (2, 6, 1, 6000),
    (2, 10, 1, 1000);

-- Préférences démonstration : français, notifications activées
INSERT INTO user_preferences (user_id, language, notifications_enabled) VALUES
    (1, 'fr', 1),
    (2, 'fr', 1),
    (3, 'fr', 1);

-- Historique démonstration des statuts
INSERT INTO order_status_history (order_id, user_id, old_status, new_status) VALUES
    (1, 3, NULL, 'draft'),
    (1, 3, 'draft', 'delivered'),
    (2, 3, NULL, 'draft');

-- Marques les comptes démo comme vérifiés pour les démonstrations
UPDATE users SET email_verified_at = datetime('now');