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
