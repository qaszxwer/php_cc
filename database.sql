-- =====================================================================
--  Plateforme de Restauration & Commandes en Ligne
--  PHASE 1 - PHP Natif  |  Base de données MySQL
--  3ème année IIR - Année 2026/2027
--
--  Importer ce fichier dans phpMyAdmin (ou : mysql -u root < database.sql)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS restauration
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE restauration;

-- ---------------------------------------------------------------------
--  Suppression des tables si elles existent (réimport propre)
-- ---------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS deliveries;
DROP TABLE IF EXISTS dishes;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
--  Table : users
--  Rôle 'client' ou 'admin' (admin = gérant / équipe cuisine)
--  Le mot de passe est TOUJOURS haché (bcrypt via password_hash)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100)  NOT NULL,
    prenom        VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    password      VARCHAR(255)  NOT NULL,
    telephone     VARCHAR(30)   DEFAULT NULL,
    role          ENUM('client','admin') NOT NULL DEFAULT 'client',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
--  Table : categories  (Entrées, Plats, Desserts, Boissons ...)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(100) NOT NULL UNIQUE,
    ordre       INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
--  Table : dishes  (la carte du restaurant)
--  actif = 1 : visible | actif = 0 : masqué / désactivé
-- ---------------------------------------------------------------------
CREATE TABLE dishes (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    category_id   INT NOT NULL,
    nom           VARCHAR(150) NOT NULL,
    description   TEXT,
    ingredients   TEXT,
    prix          DECIMAL(10,2) NOT NULL,
    image         VARCHAR(255) DEFAULT NULL,
    actif         TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dish_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
--  Table : orders  (une commande client)
--  mode_retrait : 'a_emporter' ou 'livraison'
--  statut       : recue, en_preparation, prete, en_livraison, livree
--                 (annulee possible)
--  total_ttc    : total articles + éventuels frais de livraison
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    mode_retrait  ENUM('a_emporter','livraison') NOT NULL DEFAULT 'a_emporter',
    statut        ENUM('recue','en_preparation','prete','en_livraison','livree','annulee')
                  NOT NULL DEFAULT 'recue',
    total_ttc     DECIMAL(10,2) NOT NULL,
    frais_livraison DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    notes         TEXT,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
--  Table : order_items  (lignes d'une commande)
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    dish_id       INT NOT NULL,
    nom_dish      VARCHAR(150) NOT NULL,   -- copie au moment de la commande
    prix_unitaire DECIMAL(10,2) NOT NULL,
    quantite      INT NOT NULL DEFAULT 1,
    CONSTRAINT fk_item_order
        FOREIGN KEY (order_id) REFERENCES orders(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_item_dish
        FOREIGN KEY (dish_id) REFERENCES dishes(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
--  Table : deliveries  (adresses de livraison enregistrées par client)
-- ---------------------------------------------------------------------
CREATE TABLE deliveries (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    label         VARCHAR(100) DEFAULT NULL,   -- ex: "Maison", "Bureau"
    rue           VARCHAR(255) NOT NULL,
    ville         VARCHAR(100) NOT NULL,
    code_postal   VARCHAR(20)  DEFAULT NULL,
    is_default    TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_delivery_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  DONNÉES INITIALES (SEED)
-- =====================================================================

-- Utilisateurs (mots de passe hachés en bcrypt)
--   admin  : gérant@resto.fr  /  admin123
--   client : jean.dupont@mail.com  /  client123
INSERT INTO users (nom, prenom, email, password, telephone, role) VALUES
('Gérant', 'Marc', 'gerant@resto.fr',
 '$2b$10$HeYTltRUvErfHOk4uYkPTOyaJWek2YBP5iJz5gVMAfNcSNhy0/aBS', '0601020304', 'admin'),
('Dupont', 'Jean', 'jean.dupont@mail.com',
 '$2b$10$w8IZe46lBhKIn1cpeGkrhu8Ucwth/ztu53SAqUCr92dSBRYEqm1I6', '0611121314', 'client');

-- Catégories
INSERT INTO categories (nom, ordre) VALUES
('Entrées', 1),
('Plats', 2),
('Desserts', 3),
('Boissons', 4);

-- Plats (prix en €)
INSERT INTO dishes (category_id, nom, description, ingredients, prix) VALUES
(1, 'Salade César', 'Poulet grillé, parmesan, croûtons, sauce césar.', 'Laitue, poulet, parmesan, croûtons, œuf', 8.50),
(1, 'Bruschetta', 'Pain grillé, tomates fraîches, basilic, ail.', 'Pain, tomate, basilic, ail, huile d''olive', 6.00),
(1, 'Soupe du jour', 'Soupe de saison préparée chaque midi.', 'Légumes de saison, bouillon', 5.50),
(2, 'Burger Maison', 'Steak haché 180g, cheddar, salade, sauce maison.', 'Pain brioche, steak, cheddar, tomate, oignons, sauce', 12.90),
(2, 'Pizza Margherita', 'Sauce tomate, mozzarella, basilic frais.', 'Pâte, tomate, mozzarella, basilic', 10.50),
(2, 'Poulet Rôti', 'Poulet rôti, frites maison, légumes.', 'Poulet, pommes de terre, légumes', 14.90),
(2, 'Risotto aux Champignons', 'Riz crémeux, champignons, parmesan.', 'Riz arborio, champignons, parmesan, crème', 13.50),
(3, 'Tiramisu', 'Mascarpone, café, biscuits imbibés.', 'Mascarpone, café, cacao, biscuits', 6.50),
(3, 'Crème Brûlée', 'Crème vanille, caramel croquant.', 'Crème, jaune d''œuf, vanille, sucre', 5.90),
(3, 'Fondant au Chocolat', 'Cœur coulant, chocolat noir 70%.', 'Chocolat, beurre, œufs, farine', 6.00),
(4, 'Eau Minérale 50cl', 'Eau minérale naturelle.', 'Eau', 2.00),
(4, 'Soda 33cl', 'Cola, orange ou citron.', 'Soda gazeux', 2.50),
(4, 'Jus d''Orange Frais', 'Pressé à la demande.', 'Orange', 3.50),
(4, 'Café Espresso', 'Espresso italien.', 'Café', 1.80);

-- Une adresse de livraison par défaut pour le client de démonstration
INSERT INTO deliveries (user_id, label, rue, ville, code_postal, is_default) VALUES
(2, 'Maison', '12 rue des Lilas', 'Lyon', '69003', 1);
