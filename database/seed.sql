INSERT OR IGNORE INTO categories (name, description) VALUES
('Électronique', 'Téléphones, accessoires et appareils électroniques'),
('Mode', 'Vêtements, chaussures et accessoires'),
('Maison', 'Décoration, cuisine et rangement'),
('Beauté', 'Soins et produits de beauté'),
('Fournitures', 'Articles scolaires et de bureau'),
('Sport et loisirs', 'Équipements et accessoires de loisirs');

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity)
SELECT id, 'Écouteurs sans fil', 'Exemple de produit électronique.', 85000, 12
FROM categories WHERE name = 'Électronique';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity)
SELECT id, 'Carnet classique', 'Carnet pour les notes et le travail quotidien.', 12000, 30
FROM categories WHERE name = 'Fournitures';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity)
SELECT id, 'Gourde réutilisable', 'Gourde pratique pour les déplacements.', 25000, 18
FROM categories WHERE name = 'Sport et loisirs';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity)
SELECT id, 'T-shirt en coton', 'T-shirt uni, coton 100 %.', 35000, 20
FROM categories WHERE name = 'Mode';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity)
SELECT id, 'Savon artisanal', 'Savon naturel fabriqué localement.', 8000, 40
FROM categories WHERE name = 'Beauté';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity)
SELECT id, 'Lampe de chevet', 'Lampe à poser avec abat-jour en tissu.', 95000, 6
FROM categories WHERE name = 'Maison';

INSERT OR IGNORE INTO customers (first_name, last_name, email, phone, address) VALUES
('Tiana', 'Rakotoarisoa', 'tiana.rakotoarisoa@example.com', '+261 34 12 345 67', 'Antananarivo, Ankadifotsy'),
('Haingo', 'Rasoanaivo', 'haingo.rasoanaivo@example.com', '+261 32 98 765 43', 'Antananarivo, Analakely'),
('Jean-Marc', 'Andriamanana', 'jeanmarc.andriamanana@example.com', '+261 33 55 111 22', 'Toamasina, Bazary Be');

-- Commandes de démonstration. Les lignes ne sont insérées qu'une seule fois,
-- même si le script est relancé (pas d'UNIQUE sur order_lines).
INSERT OR IGNORE INTO orders (customer_id, order_number, status, total_amount)
SELECT id, 'CMD-2026-0001', 'livree', 135000 FROM customers WHERE email = 'tiana.rakotoarisoa@example.com';

INSERT OR IGNORE INTO orders (customer_id, order_number, status, total_amount)
SELECT id, 'CMD-2026-0002', 'confirmee', 60000 FROM customers WHERE email = 'haingo.rasoanaivo@example.com';

INSERT OR IGNORE INTO orders (customer_id, order_number, status, total_amount)
SELECT id, 'CMD-2026-0003', 'en_attente', 49000 FROM customers WHERE email = 'tiana.rakotoarisoa@example.com';

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 1, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0001' AND p.name = 'Écouteurs sans fil'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 2, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0001' AND p.name = 'Gourde réutilisable'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 5, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0002' AND p.name = 'Carnet classique'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 1, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0003' AND p.name = 'Gourde réutilisable'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 2, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0003' AND p.name = 'Carnet classique'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);
