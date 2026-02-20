-- ================================================================
-- BASE DE DONNÉES SUNU-LOGIS
-- Plateforme sénégalaise de réservation de logements
-- ================================================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS sunu_logis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sunu_logis;

-- ================================================================
-- TABLE: users (Utilisateurs - locataires et propriétaires)
-- ================================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telephone VARCHAR(20) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    type_utilisateur ENUM('locataire', 'proprietaire') NOT NULL DEFAULT 'locataire',
    photo_profil VARCHAR(255) DEFAULT NULL,
    adresse TEXT DEFAULT NULL,
    ville VARCHAR(100) DEFAULT NULL,
    piece_identite VARCHAR(255) DEFAULT NULL, -- Pour vérification
    statut_verification ENUM('en_attente', 'verifie', 'refuse') DEFAULT 'en_attente',
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion DATETIME DEFAULT NULL,
    actif TINYINT(1) DEFAULT 1,
    INDEX idx_email (email),
    INDEX idx_type (type_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: logements (Biens immobiliers)
-- ================================================================
CREATE TABLE IF NOT EXISTS logements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proprietaire_id INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    type_logement ENUM('studio', 'appartement', 'maison', 'villa', 'chambre') NOT NULL,
    adresse TEXT NOT NULL,
    ville VARCHAR(100) NOT NULL,
    quartier VARCHAR(100) NOT NULL,
    prix_journalier DECIMAL(10, 2) NOT NULL,
    prix_mensuel DECIMAL(10, 2) DEFAULT NULL,
    surface_m2 INT DEFAULT NULL,
    nombre_chambres INT NOT NULL DEFAULT 1,
    nombre_salles_bain INT NOT NULL DEFAULT 1,
    capacite_personnes INT NOT NULL DEFAULT 2,
    equipements TEXT DEFAULT NULL, -- JSON: ["wifi", "climatisation", "parking", etc.]
    regles_logement TEXT DEFAULT NULL,
    duree_sejour_min ENUM('court', 'moyen', 'long', 'tous') DEFAULT 'tous',
    -- court: moins d'une semaine, moyen: semaine à mois, long: plus d'un mois
    photo_principale VARCHAR(255) DEFAULT NULL,
    statut ENUM('disponible', 'loue', 'maintenance', 'inactif') DEFAULT 'disponible',
    nombre_vues INT DEFAULT 0,
    note_moyenne DECIMAL(3, 2) DEFAULT 0.00,
    nombre_avis INT DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    actif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (proprietaire_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_ville (ville),
    INDEX idx_type (type_logement),
    INDEX idx_prix (prix_journalier),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: photos_logements (Photos des logements)
-- ================================================================
CREATE TABLE IF NOT EXISTS photos_logements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    logement_id INT NOT NULL,
    chemin_photo VARCHAR(255) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    ordre_affichage INT DEFAULT 0,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (logement_id) REFERENCES logements(id) ON DELETE CASCADE,
    INDEX idx_logement (logement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: reservations (Réservations de logements)
-- ================================================================
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    logement_id INT NOT NULL,
    locataire_id INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    nombre_personnes INT NOT NULL,
    prix_total DECIMAL(10, 2) NOT NULL,
    statut ENUM('en_attente', 'confirmee', 'annulee', 'terminee') DEFAULT 'en_attente',
    message_locataire TEXT DEFAULT NULL,
    date_reservation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (logement_id) REFERENCES logements(id) ON DELETE CASCADE,
    FOREIGN KEY (locataire_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_logement (logement_id),
    INDEX idx_locataire (locataire_id),
    INDEX idx_dates (date_debut, date_fin),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: paiements (Paiements des réservations)
-- ================================================================
CREATE TABLE IF NOT EXISTS paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    methode_paiement ENUM('carte_bancaire', 'wave', 'orange_money', 'virement') NOT NULL,
    statut ENUM('en_attente', 'reussi', 'echoue', 'rembourse') DEFAULT 'en_attente',
    reference_transaction VARCHAR(100) UNIQUE,
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    INDEX idx_reservation (reservation_id),
    INDEX idx_statut (statut),
    INDEX idx_reference (reference_transaction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: avis (Avis et notations)
-- ================================================================
CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    logement_id INT NOT NULL,
    locataire_id INT NOT NULL,
    reservation_id INT NOT NULL,
    note INT NOT NULL CHECK (note >= 1 AND note <= 5),
    commentaire TEXT DEFAULT NULL,
    proprete INT DEFAULT NULL CHECK (proprete >= 1 AND proprete <= 5),
    communication INT DEFAULT NULL CHECK (communication >= 1 AND communication <= 5),
    emplacement INT DEFAULT NULL CHECK (emplacement >= 1 AND emplacement <= 5),
    rapport_qualite_prix INT DEFAULT NULL CHECK (rapport_qualite_prix >= 1 AND rapport_qualite_prix <= 5),
    date_avis DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('publie', 'modere', 'supprime') DEFAULT 'publie',
    FOREIGN KEY (logement_id) REFERENCES logements(id) ON DELETE CASCADE,
    FOREIGN KEY (locataire_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    INDEX idx_logement (logement_id),
    INDEX idx_note (note)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: favoris (Logements favoris des utilisateurs)
-- ================================================================
CREATE TABLE IF NOT EXISTS favoris (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    logement_id INT NOT NULL,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (logement_id) REFERENCES logements(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favori (user_id, logement_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- TABLE: messages (Messagerie entre locataires et propriétaires)
-- ================================================================
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediteur_id INT NOT NULL,
    destinataire_id INT NOT NULL,
    logement_id INT DEFAULT NULL,
    objet VARCHAR(255) DEFAULT NULL,
    message TEXT NOT NULL,
    lu TINYINT(1) DEFAULT 0,
    date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (expediteur_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (destinataire_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (logement_id) REFERENCES logements(id) ON DELETE SET NULL,
    INDEX idx_destinataire (destinataire_id),
    INDEX idx_lu (lu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- DONNÉES DE TEST (Utilisateurs)
-- ================================================================
-- Mot de passe: test123 (hashé avec password_hash)
INSERT INTO users (nom, prenom, email, telephone, mot_de_passe, type_utilisateur, ville, statut_verification) VALUES
('Diop', 'Amadou', 'amadou.diop@gmail.com', '+221 77 123 45 67', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'locataire', 'Dakar', 'verifie'),
('Ndiaye', 'Fatou', 'fatou.ndiaye@gmail.com', '+221 76 234 56 78', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'proprietaire', 'Dakar', 'verifie'),
('Sall', 'Moussa', 'moussa.sall@gmail.com', '+221 70 345 67 89', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'proprietaire', 'Thiès', 'verifie'),
('Ba', 'Aïssatou', 'aissatou.ba@gmail.com', '+221 77 456 78 90', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'locataire', 'Saint-Louis', 'verifie');

-- ================================================================
-- DONNÉES DE TEST (Logements)
-- ================================================================
INSERT INTO logements (proprietaire_id, titre, description, type_logement, adresse, ville, quartier, prix_journalier, prix_mensuel, surface_m2, nombre_chambres, nombre_salles_bain, capacite_personnes, equipements, duree_sejour_min, statut) VALUES
(2, 'Studio moderne à Almadies', 'Studio lumineux et entièrement équipé situé dans le quartier résidentiel des Almadies. Idéal pour professionnels ou étudiants. Accès facile aux commerces et transports.', 'studio', 'Route des Almadies, Immeuble Les Palmiers', 'Dakar', 'Almadies', 15000, 350000, 35, 1, 1, 2, '["wifi", "climatisation", "cuisine_equipee", "eau_chaude", "securite_24h"]', 'moyen', 'disponible'),
(2, 'Appartement F3 Mermoz', 'Bel appartement de 3 pièces au cœur de Mermoz. Vue dégagée, standing élevé. Proche écoles internationales et centres commerciaux.', 'appartement', 'Mermoz Pyrotechnie, Résidence Le Flamboyant', 'Dakar', 'Mermoz', 25000, 550000, 85, 2, 2, 4, '["wifi", "climatisation", "parking", "balcon", "ascenseur", "securite_24h"]', 'tous', 'disponible'),
(3, 'Villa avec piscine à Saly', 'Magnifique villa avec piscine privée, jardin tropical. Parfaite pour vacances en famille. À 5 minutes de la plage.', 'villa', 'Saly Niakh Niakhal', 'Mbour', 'Saly', 50000, 1200000, 200, 4, 3, 8, '["wifi", "climatisation", "piscine", "parking", "jardin", "cuisine_equipee", "barbecue"]', 'court', 'disponible'),
(3, 'Chambre meublée Thiès Centre', 'Chambre confortable dans maison familiale. Idéale pour étudiants ou stagiaires. Ambiance conviviale et sécurisée.', 'chambre', 'Avenue Lamine Gueye', 'Thiès', 'Centre-Ville', 8000, 120000, 20, 1, 1, 1, '["wifi", "ventilateur", "eau_chaude", "cuisine_partagee"]', 'long', 'disponible'),
(2, 'Maison R+1 à Keur Massar', 'Grande maison moderne avec jardin. Quartier calme et sécurisé. Idéale pour familles.', 'maison', 'Keur Massar Extension', 'Dakar', 'Keur Massar', 35000, 800000, 150, 3, 2, 6, '["wifi", "parking", "jardin", "climatisation", "cuisine_equipee"]', 'long', 'disponible');

-- ================================================================
-- DONNÉES DE TEST (Photos logements)
-- ================================================================
INSERT INTO photos_logements (logement_id, chemin_photo, description, ordre_affichage) VALUES
(1, 'images/logements/studio-almadies-1.jpg', 'Vue d\'ensemble du studio', 1),
(1, 'images/logements/studio-almadies-2.jpg', 'Cuisine équipée', 2),
(2, 'images/logements/appart-mermoz-1.jpg', 'Salon spacieux', 1),
(2, 'images/logements/appart-mermoz-2.jpg', 'Chambre principale', 2),
(3, 'images/logements/villa-saly-1.jpg', 'Vue extérieure avec piscine', 1),
(3, 'images/logements/villa-saly-2.jpg', 'Piscine et jardin', 2);

-- ================================================================
-- DONNÉES DE TEST (Réservations)
-- ================================================================
INSERT INTO reservations (logement_id, locataire_id, date_debut, date_fin, nombre_personnes, prix_total, statut) VALUES
(1, 1, '2026-02-01', '2026-02-28', 1, 420000, 'confirmee'),
(3, 4, '2026-03-15', '2026-03-22', 6, 350000, 'en_attente');

-- ================================================================
-- DONNÉES DE TEST (Avis)
-- ================================================================
INSERT INTO avis (logement_id, locataire_id, reservation_id, note, commentaire, proprete, communication, emplacement, rapport_qualite_prix) VALUES
(1, 1, 1, 5, 'Excellent studio, très propre et bien situé. Le propriétaire est très réactif. Je recommande vivement !', 5, 5, 5, 5);

-- Mise à jour de la note moyenne du logement
UPDATE logements SET note_moyenne = 5.00, nombre_avis = 1 WHERE id = 1;

-- ================================================================
-- FIN DU SCRIPT
-- ================================================================