INSERT OR IGNORE INTO categories (name, description) VALUES
('Électronique', 'Téléphones, accessoires et appareils électroniques'),
('Mode', 'Vêtements, chaussures et accessoires'),
('Pack cuisine', 'Vaisselle, couteaux et ustensiles de cuisine'),
('Beauté', 'Soins et produits de beauté'),
('Fournitures', 'Articles scolaires et de bureau'),
('Sport et loisirs', 'Équipements et accessoires de loisirs');

-- Un produit par image du dossier public/assets/img/products (chemin dans la colonne image).
INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack smartphone et audio noir', 'Smartphone, casque, écouteurs, montre connectée et batterie externe, en noir.', 85000, 12, '/assets/img/products/electronique-1.png'
FROM categories WHERE name = 'Électronique';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack audio et connectés dorés', 'Casque, montre, smartphone et enceinte dans une finition dorée.', 120000, 8, '/assets/img/products/electronique-2.jpeg'
FROM categories WHERE name = 'Électronique';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack audio et montre connectée', 'Casque, écouteurs et montre connectée en noir.', 95000, 10, '/assets/img/products/electronique-3.jpeg'
FROM categories WHERE name = 'Électronique';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack t-shirts', 'T-shirt uni, coton 100 %.', 35000, 20, '/assets/img/products/mode-t-shirts.jpeg'
FROM categories WHERE name = 'Mode';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack sweat à capuche', 'Sweat à capuche confortable pour toute la semaine.', 55000, 12, '/assets/img/products/mode-sweat.jpeg'
FROM categories WHERE name = 'Mode';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack jogging', 'Jogging confortable pour le sport et la détente.', 42000, 16, '/assets/img/products/mode-jogging.jpeg'
FROM categories WHERE name = 'Mode';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack vaisselle de table', 'Assiettes, couverts et verres pour la table.', 95000, 6, '/assets/img/products/cuisine-vaisselle.jpeg'
FROM categories WHERE name = 'Pack cuisine';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack couteaux de cuisine', 'Couteaux de cuisine pour la préparation des repas.', 35000, 9, '/assets/img/products/cuisine-couteaux.jpeg'
FROM categories WHERE name = 'Pack cuisine';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack spatules', 'Spatules et ustensiles pour la cuisine.', 12000, 25, '/assets/img/products/cuisine-spatules.jpeg'
FROM categories WHERE name = 'Pack cuisine';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack maquillage', 'Palette et produits de maquillage.', 8000, 40, '/assets/img/products/beaute-maquillage.jpeg'
FROM categories WHERE name = 'Beauté';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack parfum', 'Flacon de parfum pour un usage quotidien.', 70000, 10, '/assets/img/products/beaute-parfum.jpeg'
FROM categories WHERE name = 'Beauté';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack vernis à ongles', 'Vernis à ongles en plusieurs teintes.', 15000, 25, '/assets/img/products/beaute-vernis.jpeg'
FROM categories WHERE name = 'Beauté';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack carnets', 'Carnet pour les notes et le travail quotidien.', 12000, 30, '/assets/img/products/fournitures-carnets.jpeg'
FROM categories WHERE name = 'Fournitures';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack sac à dos', 'Sac à dos pour les cours et les déplacements.', 45000, 15, '/assets/img/products/fournitures-sac-a-dos.jpeg'
FROM categories WHERE name = 'Fournitures';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack stylos', 'Lot de stylos pour l’école et le bureau.', 6000, 50, '/assets/img/products/fournitures-stylos.jpeg'
FROM categories WHERE name = 'Fournitures';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack gourde de sport', 'Gourde pratique pour les déplacements.', 25000, 18, '/assets/img/products/sport-gourde.jpeg'
FROM categories WHERE name = 'Sport et loisirs';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack haltères', 'Paire d’haltères pour le renforcement musculaire à domicile.', 60000, 10, '/assets/img/products/sport-halteres.jpeg'
FROM categories WHERE name = 'Sport et loisirs';

INSERT OR IGNORE INTO products (category_id, name, description, price, stock_quantity, image)
SELECT id, 'Pack tapis de yoga', 'Tapis antidérapant pour le yoga et les étirements.', 40000, 14, '/assets/img/products/sport-tapis-yoga.jpeg'
FROM categories WHERE name = 'Sport et loisirs';

INSERT OR IGNORE INTO customers (first_name, last_name, email, phone, address) VALUES
('Tiana', 'Rakotoarisoa', 'tiana.rakotoarisoa@example.com', '+261 34 12 345 67', 'Antananarivo, Ankadifotsy'),
('Haingo', 'Rasoanaivo', 'haingo.rasoanaivo@example.com', '+261 32 98 765 43', 'Antananarivo, Analakely'),
('Jean-Marc', 'Andriamanana', 'jeanmarc.andriamanana@example.com', '+261 33 55 111 22', 'Toamasina, Bazary Be');

-- Commandes de démonstration. Les lignes ne sont insérées qu'une seule fois,
-- même si le script est relancé (pas d'UNIQUE sur order_lines).
INSERT OR IGNORE INTO orders (customer_id, order_number, status, total_amount)
SELECT id, 'CMD-2026-0001', 'delivered', 135000 FROM customers WHERE email = 'tiana.rakotoarisoa@example.com';

INSERT OR IGNORE INTO orders (customer_id, order_number, status, total_amount)
SELECT id, 'CMD-2026-0002', 'validated', 60000 FROM customers WHERE email = 'haingo.rasoanaivo@example.com';

INSERT OR IGNORE INTO orders (customer_id, order_number, status, total_amount)
SELECT id, 'CMD-2026-0003', 'draft', 49000 FROM customers WHERE email = 'tiana.rakotoarisoa@example.com';

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 1, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0001' AND p.name = 'Pack smartphone et audio noir'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 2, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0001' AND p.name = 'Pack gourde de sport'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 5, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0002' AND p.name = 'Pack carnets'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 1, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0003' AND p.name = 'Pack gourde de sport'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 2, p.price FROM orders o, products p
WHERE o.order_number = 'CMD-2026-0003' AND p.name = 'Pack carnets'
  AND NOT EXISTS (SELECT 1 FROM order_lines l WHERE l.order_id = o.id AND l.product_id = p.id);
