-- ---------------------------------------------------------------------------
-- SkyTrack Shop: podatkovna baza za MySQL / MariaDB (XAMPP)
--
-- Uvoz: phpMyAdmin -> zavihek "Uvozi" -> izberi to datoteko -> "Izvedi".
-- Skripta sama ustvari bazo `skytrack_shop` (če obstaja, jo najprej izbriše).
--
-- Testna računa (gesli sta v bazi shranjeni samo kot zgoščeni vrednosti bcrypt):
--   administrator: admin@skytrack.si     / Admin123!
--   uporabnik:     uporabnik@skytrack.si / Uporabnik123!
-- ---------------------------------------------------------------------------

DROP DATABASE IF EXISTS skytrack_shop;
CREATE DATABASE skytrack_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci;
USE skytrack_shop;

-- Uporabniki. Vloga določa pravice: 'user' (kupec) ali 'admin' (administrator).
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(30)  NOT NULL,
    email         VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- Kategorije izdelkov (šifrant).
CREATE TABLE categories (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

-- Izdelki (modeli letal). Slika je ime datoteke v mapi uploads/.
-- wiki_title je naslov članka na angleški Wikipediji o pravem letalu: iz njega
-- tools/prenesi-slike.php prenese fotografijo z Wikimedia Commons in zapiše
-- avtorja in licenco v image_credit ter povezavo na izvirnik v image_source.
CREATE TABLE products (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id  INT UNSIGNED NULL,
    name         VARCHAR(120) NOT NULL,
    brand        VARCHAR(60)  NULL,
    scale        VARCHAR(10)  NULL,
    description  TEXT NOT NULL,
    price        DECIMAL(10, 2) NOT NULL,
    stock        INT UNSIGNED NOT NULL DEFAULT 0,
    image        VARCHAR(255) NULL,
    wiki_title   VARCHAR(120) NULL,
    image_credit VARCHAR(255) NULL,
    image_source VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_products_price CHECK (price >= 0),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Naročila. Ustvari jih prijavljen uporabnik na blagajni.
CREATE TABLE orders (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    full_name  VARCHAR(100) NOT NULL,
    address    VARCHAR(255) NOT NULL,
    total      DECIMAL(10, 2) NOT NULL,
    status     ENUM('novo', 'v obdelavi', 'poslano', 'preklicano') NOT NULL DEFAULT 'novo',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Postavke naročila. Ime in cena se prepišeta ob nakupu, da naročilo ostane
-- pravilno tudi, če administrator izdelek pozneje spremeni ali izbriše.
CREATE TABLE order_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NULL,
    product_name VARCHAR(120) NOT NULL,
    unit_price   DECIMAL(10, 2) NOT NULL,
    quantity     INT UNSIGNED NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- Začetni podatki
-- ---------------------------------------------------------------------------

INSERT INTO users (username, email, password_hash, role) VALUES
('admin',     'admin@skytrack.si',     '$2y$10$LGCZKyumdyp295cG4By..OaPUjV0QX/Gu4xJV3z9mU7Pa6tYIaIym', 'admin'),
('uporabnik', 'uporabnik@skytrack.si', '$2y$10$ma8eRj/tgwHWQCPyPY2e0eZdckYefTJokfV4uaDIvrjvwyHu1c1WC', 'user');

INSERT INTO categories (id, name) VALUES
(1, 'Potniška letala'),
(2, 'Vojaška letala'),
(3, 'Poslovna letala');

INSERT INTO products (category_id, name, brand, scale, description, price, stock, wiki_title) VALUES
(1, 'Airbus A320neo', 'Herpa', '1:200', 'Kovinski model najbolj prodajanega ozkotrupnega letala nove generacije. Motorji LEAP-1A z nazobčanimi izstopi, sharklets na koncih kril, podvozje in stojalo v kompletu.', 69.90, 12, 'Airbus A320neo family'),
(1, 'Airbus A350-900', 'JC Wings', '1:200', 'Širokotrupni Airbus s krili iz kompozita in značilno masko okoli oken pilotske kabine. Upogib kril je odlit v kovino, zakrilca so ločeni deli.', 119.00, 7, 'Airbus A350'),
(1, 'Airbus A380-800', 'Gemini Jets', '1:400', 'Največje potniško letalo na svetu v merilu 1:400: dve polni palubi, štirje motorji in 22 koles glavnega podvozja na 20 cm dolgem modelu.', 74.90, 9, 'Airbus A380'),
(1, 'Boeing 737 MAX 8', 'Herpa', '1:200', 'Model najnovejše različice Boeinga 737 z motorji CFM LEAP-1B in razcepljenimi winglet konci kril. Kovinsko ohišje, plastične antene.', 72.90, 10, 'Boeing 737 MAX'),
(1, 'Boeing 747-8 Intercontinental', 'Phoenix', '1:400', 'Kraljica neba v zadnji različici: podaljšan trup, nova krila z nagnjenimi konci in motorji GEnx-2B. Podrobno odtisnjena vrata in okna.', 64.90, 6, 'Boeing 747-8'),
(1, 'Boeing 787-9 Dreamliner', 'Gemini Jets', '1:200', 'Dreamliner z gladkim nosom, zobčastimi pokrovi motorjev in krili, ki se v letu upognejo navzgor. Na voljo z izvlečenim podvozjem ali na stojalu v letu.', 109.00, 8, 'Boeing 787 Dreamliner'),
(2, 'F-16C Fighting Falcon', 'Hobby Master', '1:72', 'Večnamenski lovec z mehurčastim pokrovom pilotske kabine, dovodnikom zraka pod trupom in raketami AIM-9 na koncih kril. Kovinski trup, 21 cm dolžine.', 89.00, 11, 'General Dynamics F-16 Fighting Falcon'),
(2, 'F-35A Lightning II', 'Hobby Master', '1:72', 'Prikriti lovec pete generacije z notranjimi bombnimi jaški. Model ima odprte ali zaprte jaške, mat sivi premaz in oznake izbrane enote.', 99.00, 8, 'Lockheed Martin F-35 Lightning II'),
(2, 'F-22 Raptor', 'Air Force 1', '1:72', 'Lovec z usmerjenim potiskom in značilnimi kotnimi površinami. Na stojalu je postavljen v strm vzpon, pokrov kabine ima zlato zatemnitev.', 94.00, 5, 'Lockheed Martin F-22 Raptor'),
(2, 'F/A-18E Super Hornet', 'JC Wings', '1:72', 'Palubni lovec mornarice z zložljivimi konci kril, kljuko za pristanek in dodatnimi rezervoarji. Kril je mogoče postaviti zložene ali razprte.', 84.00, 7, 'Boeing F/A-18E/F Super Hornet'),
(2, 'Eurofighter Typhoon', 'Hobby Master', '1:72', 'Evropski lovec s kanardi in delta krilom. Model ima ločene kanarde, odprt ali zaprt pokrov in rakete Meteor pod trupom.', 92.00, 6, 'Eurofighter Typhoon'),
(2, 'Saab JAS 39 Gripen', 'Hobby Master', '1:72', 'Lahek švedski lovec, ki lahko pristane na cesti. Kovinski model s kanardi, delta krilom in tremi podvesnimi rezervoarji.', 86.00, 3, 'Saab JAS 39 Gripen'),
(3, 'Gulfstream G650', 'Herpa', '1:200', 'Medcelinsko poslovno letalo z velikimi ovalnimi okni in krili z veliko puščico. Model ima kromirane robove kril in podrobna vrata s stopnicami.', 59.90, 9, 'Gulfstream G650'),
(3, 'Dassault Falcon 8X', 'Herpa', '1:200', 'Trimotorno poslovno letalo s srednjim motorjem v korenu repa. Odlit v kovino, s stojalom in izvlečenim podvozjem.', 57.90, 0, 'Dassault Falcon 8X'),
(3, 'Pilatus PC-24', 'Herpa', '1:100', 'Švicarsko poslovno letalo, ki pristaja tudi na makadamskih stezah. Večje merilo 1:100 pokaže odprta tovorna vrata in kabino.', 49.90, 14, 'Pilatus PC-24');
