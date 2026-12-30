CREATE DATABASE IF NOT EXISTS skillswap_procedural_db CHARACTER SET utf8mb4;
USE skillswap_procedural_db;

CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('membre','admin') NOT NULL DEFAULT 'membre',
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ateliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    date_atelier DATETIME NOT NULL,
    lieu VARCHAR(150) NOT NULL,
    nombre_places INT NOT NULL CHECK (nombre_places > 0),
    prix DECIMAL(8,2) NOT NULL CHECK (prix >= 0),
    niveau ENUM('debutant','intermediaire','avance') NOT NULL,
    animateur_id INT NOT NULL,
    FOREIGN KEY (animateur_id) REFERENCES utilisateurs(id)
);

CREATE TABLE competences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    domaine VARCHAR(100) NOT NULL
);

CREATE TABLE atelier_competence (
    atelier_id INT,
    competence_id INT,
    PRIMARY KEY (atelier_id, competence_id),
    FOREIGN KEY (atelier_id) REFERENCES ateliers(id) ON DELETE CASCADE,
    FOREIGN KEY (competence_id) REFERENCES competences(id)
);
