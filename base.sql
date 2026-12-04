CREATE DATABASE Livraison;
USE Livraison;

DROP TABLE IF EXISTS livraisons;
DROP TABLE IF EXISTS colis;
DROP TABLE IF EXISTS parametres;
DROP TABLE IF EXISTS entrepots;
DROP TABLE IF EXISTS chauffeurs;
DROP TABLE IF EXISTS vehicules;


CREATE TABLE vehicules (
    id_vehicule INT AUTO_INCREMENT PRIMARY KEY,
    immatriculation VARCHAR(20) UNIQUE NOT NULL,
    modele VARCHAR(100),
    cout_km DECIMAL(10,2) NOT NULL
);


CREATE TABLE chauffeurs (
    id_chauffeur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20),
    salaire_journalier DECIMAL(10,2) NOT NULL,
    statut ENUM('actif','inactif') DEFAULT 'actif'
);

CREATE TABLE affectations (
    id_affectation INT AUTO_INCREMENT PRIMARY KEY,
    id_chauffeur INT NOT NULL,
    id_vehicule INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE,

    FOREIGN KEY (id_chauffeur) REFERENCES chauffeurs(id_chauffeur),
    FOREIGN KEY (id_vehicule) REFERENCES vehicules(id_vehicule)
);

INSERT INTO affectations (id_chauffeur, id_vehicule, date_debut) VALUES
(1, 1, '2025-01-01'),
(2, 2, '2025-01-01');

CREATE TABLE entrepots (
    id_entrepot INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    adresse VARCHAR(255) NOT NULL
);

CREATE TABLE parametres (
    id_parametre INT AUTO_INCREMENT PRIMARY KEY,
    prix_par_kg DECIMAL(10,2) NOT NULL
);


CREATE TABLE colis (
    id_colis INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(50) UNIQUE NOT NULL,
    poids_kg DECIMAL(10,2) NOT NULL,
    description TEXT
);


CREATE TABLE livraisons (
    id_livraison INT AUTO_INCREMENT PRIMARY KEY,
    id_colis INT NOT NULL,
    id_chauffeur INT NOT NULL,
    id_vehicule INT NOT NULL,
    id_entrepot INT NOT NULL,
    adresse_destination VARCHAR(255) NOT NULL,
    statut ENUM('en_attente','livre','annule') DEFAULT 'en_attente',
    date_livraison DATE NOT NULL,
    cout_revient DECIMAL(10,2) NOT NULL,

    FOREIGN KEY (id_colis) REFERENCES colis(id_colis),
    FOREIGN KEY (id_chauffeur) REFERENCES chauffeurs(id_chauffeur),
    FOREIGN KEY (id_vehicule) REFERENCES vehicules(id_vehicule),
    FOREIGN KEY (id_entrepot) REFERENCES entrepots(id_entrepot)
);

CREATE TABLE livraison_colis (
    id_livraison INT NOT NULL,
    id_colis INT NOT NULL,
    PRIMARY KEY (id_livraison, id_colis),
    FOREIGN KEY (id_livraison) REFERENCES livraisons(id_livraison),
    FOREIGN KEY (id_colis) REFERENCES colis(id_colis)
);

CREATE TABLE livraison_couts (
    id_livraison INT PRIMARY KEY,
    cout_voiture DECIMAL(10,2) NOT NULL,
    salaire_chauffeur DECIMAL(10,2) NOT NULL,

    FOREIGN KEY (id_livraison) REFERENCES livraisons(id_livraison)
);

SELECT 
    l.id_livraison,
    l.date_livraison,
    (SUM(c.poids_kg) * p.prix_par_kg)
    - (lcst.cout_voiture + lcst.salaire_chauffeur) AS benefice
FROM livraisons l
JOIN livraison_colis lc ON lc.id_livraison = l.id_livraison
JOIN colis c ON c.id_colis = lc.id_colis
JOIN livraison_couts lcst ON lcst.id_livraison = l.id_livraison
CROSS JOIN parametres p
WHERE l.statut = 'livre'
GROUP BY l.id_livraison;


SELECT 
    l.id_livraison,
    SUM(c.poids_kg) * p.prix_par_kg AS chiffre_affaire
FROM livraisons l
JOIN livraison_colis lc ON lc.id_livraison = l.id_livraison
JOIN colis c ON c.id_colis = lc.id_colis
CROSS JOIN parametres p
GROUP BY l.id_livraison;


INSERT INTO parametres (prix_par_kg) VALUES (100.00);


INSERT INTO vehicules (immatriculation, modele, cout_km) VALUES
('V-001', 'Renault Kangoo', 2.50),
('V-002', 'Peugeot Partner', 3.00);


INSERT INTO chauffeurs (nom, prenom, telephone, salaire_journalier) VALUES
('Dupont', 'Jean', '0341246584', 80.00),
('Martin', 'Sophie', '0341246585', 85.00);


INSERT INTO entrepots (nom, adresse) VALUES
('Entrepôt Central', '10 Rue de la Logistique');


INSERT INTO colis (reference, poids_kg, description) VALUES
('COL-001', 5.5, 'Colis fragile'),
('COL-002', 10.0, 'Documents'),
('COL-003' , 5.2 , 'Électronique');


INSERT INTO livraisons (
    id_colis,
    id_chauffeur,
    id_vehicule,
    id_entrepot,
    adresse_destination,
    statut,
    date_livraison,
    cout_revient
) VALUES
(1, 1, 1, 1, '5 Rue du Client', 'livre', '2025-12-16', 30.00),
(2, 2, 2, 1, '20 Avenue du Client', 'livre', '2025-12-16', 40.00);

/* =========================================================
   VUES POUR LES BÉNÉFICES
   ========================================================= */

/* Tarif par colis */
CREATE OR REPLACE VIEW v_tarif_colis AS
SELECT
    c.id_colis,
    c.reference,
    c.poids_kg,
    p.prix_par_kg,
    (c.poids_kg * p.prix_par_kg) AS tarif_colis
FROM colis c
CROSS JOIN parametres p;

/* Bénéfice journalier */
CREATE OR REPLACE VIEW v_benefice_jour AS
SELECT
    l.date_livraison AS jour,
    SUM(
        (c.poids_kg * p.prix_par_kg)
        - l.cout_revient
        - ch.salaire_journalier
    ) AS benefice
FROM livraisons l
JOIN colis c ON l.id_colis = c.id_colis
JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
JOIN parametres p
WHERE l.statut = 'livre'
GROUP BY l.date_livraison;

/* Bénéfice mensuel */
CREATE OR REPLACE VIEW v_benefice_mois AS
SELECT
    YEAR(l.date_livraison) AS annee,
    MONTH(l.date_livraison) AS mois,
    SUM(
        (c.poids_kg * p.prix_par_kg)
        - l.cout_revient
        - ch.salaire_journalier
    ) AS benefice
FROM livraisons l
JOIN colis c ON l.id_colis = c.id_colis
JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
JOIN parametres p
WHERE l.statut = 'livre'
GROUP BY annee, mois;

/* Bénéfice annuel */
CREATE OR REPLACE VIEW v_benefice_annee AS
SELECT
    YEAR(l.date_livraison) AS annee,
    SUM(
        (c.poids_kg * p.prix_par_kg)
        - l.cout_revient
        - ch.salaire_journalier
    ) AS benefice
FROM livraisons l
JOIN colis c ON l.id_colis = c.id_colis
JOIN chauffeurs ch ON l.id_chauffeur = ch.id_chauffeur
JOIN parametres p
WHERE l.statut = 'livre'
GROUP BY annee;

