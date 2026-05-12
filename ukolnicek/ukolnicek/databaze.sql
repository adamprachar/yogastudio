-- ============================================
-- Školní Úkolníček - Databáze
-- ============================================

CREATE DATABASE IF NOT EXISTS ukolnicek CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ukolnicek;

CREATE TABLE uzivatele (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jmeno VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    heslo VARCHAR(255) NOT NULL,
    datum_registrace DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE predmety (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uzivatel_id INT NOT NULL,
    nazev VARCHAR(100) NOT NULL,
    barva VARCHAR(20) DEFAULT '#4a7c6f',
    FOREIGN KEY (uzivatel_id) REFERENCES uzivatele(id)
);

CREATE TABLE ukoly (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uzivatel_id INT NOT NULL,
    predmet_id INT,
    nazev VARCHAR(200) NOT NULL,
    popis TEXT,
    termin DATE,
    priorita ENUM('nizka','stredni','vysoka') DEFAULT 'stredni',
    splneno TINYINT(1) DEFAULT 0,
    datum_vytvoreni DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uzivatel_id) REFERENCES uzivatele(id),
    FOREIGN KEY (predmet_id) REFERENCES predmety(id) ON DELETE SET NULL
);

-- Vzorová data (vložena po registraci prvního uživatele)
-- Předměty a úkoly si uživatel přidá sám přes aplikaci
