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

-- Izdelki. Slika je ime datoteke v mapi uploads/.
CREATE TABLE products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NULL,
    name        VARCHAR(120) NOT NULL,
    brand       VARCHAR(60)  NULL,
    description TEXT NOT NULL,
    price       DECIMAL(10, 2) NOT NULL,
    stock       INT UNSIGNED NOT NULL DEFAULT 0,
    image       VARCHAR(255) NULL,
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
(1, 'Modeli letal'),
(2, 'Radijska oprema'),
(3, 'Spotterska oprema'),
(4, 'Oblačila'),
(5, 'Knjige in zemljevidi');

INSERT INTO products (category_id, name, brand, description, price, stock, image) VALUES
(1, 'Airbus A320neo, 1:200', 'Herpa', 'Kovinski model Airbusa A320neo v merilu 1:200 s stojalom in podvozjem. Podrobno izdelane barve letalske družbe, primeren za zbiratelje.', 64.90, 12, 'a320neo.svg'),
(1, 'Boeing 787-9 Dreamliner, 1:400', 'Gemini Jets', 'Natančen model Dreamlinerja v merilu 1:400. Gibljivi zakrilci, podrobna pilotska kabina in priložen podstavek.', 42.50, 8, 'b787.svg'),
(1, 'Pilatus PC-12, 1:72', 'Revell', 'Plastični komplet za sestavljanje švicarskega enomotornega turbopropelerskega letala. Priložena navodila in nalepke.', 29.99, 20, 'pc12.svg'),
(2, 'ADS-B sprejemnik USB 1090 MHz', 'FlightAware', 'Sprejemnik s filtrom za 1090 MHz. Priključiš ga na računalnik ali Raspberry Pi in na lastnem zemljevidu vidiš letala v dosegu do 300 km.', 39.90, 25, 'adsb.svg'),
(2, 'Antena ADS-B 1090 MHz, 66 cm', 'SkyTrack', 'Zunanja kolinearna antena za boljši sprejem signalov ADS-B. Vodotesno ohišje in 10 m kabla.', 54.00, 10, 'antena.svg'),
(2, 'Letalski radijski skener', 'Uniden', 'Ročni skener za letalski pas 108–137 MHz. Poslušaj stolp, približevanje in ATIS z najbližjega letališča.', 189.00, 5, 'skener.svg'),
(3, 'Daljnogled 10x42 ED', 'Nikon', 'Svetel daljnogled s steklom ED in vodotesnim ohišjem. Idealen za opazovanje letal ob vzletni stezi.', 279.00, 6, 'daljnogled.svg'),
(3, 'Zložljiva spotterska lestev', 'SkyTrack', 'Lahka aluminijasta lestev s tremi stopnicami za fotografiranje čez ograjo letališča. Teža 3,2 kg.', 79.90, 9, 'lestev.svg'),
(3, 'Odsevni brezrokavnik s kartico', 'SkyTrack', 'Rumeni odsevni brezrokavnik z žepom za kartico spotterja. Velikosti od S do XXL.', 14.90, 40, 'brezrokavnik.svg'),
(4, 'Majica "Squawk 7700"', 'SkyTrack', 'Bombažna majica s potiskom za vse, ki vedo, kaj pomeni squawk 7700. Črna, velikosti od S do XXL.', 22.00, 30, 'majica.svg'),
(4, 'Kapa pilota', 'SkyTrack', 'Kapa s ščitnikom in vezenim logotipom SkyTrack. Nastavljiva velikost.', 18.50, 35, 'kapa.svg'),
(5, 'Letalska karta Slovenije VFR', 'Kontrola zračnega prometa', 'Karta za vizualno letenje v merilu 1:500.000 z zračnimi prostori, letališči in frekvencami.', 24.00, 15, 'karta.svg'),
(5, 'Vodnik po letalih sveta', 'Mladinska knjiga', 'Prepoznaj več kot 300 potniških, tovornih in vojaških letal. Fotografije, silhuete in tehnični podatki.', 34.90, 0, 'knjiga.svg');
