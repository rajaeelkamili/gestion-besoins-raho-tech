-- ============================================
-- GESTION DES DEMANDES - RAHOTECH
-- Script SQL complet
-- Auteurs : Rajae & Houda
-- ============================================

-- Supprimer la base si elle existe
DROP DATABASE IF EXISTS gestion_besoins;

-- Créer la base de données
CREATE DATABASE gestion_besoins CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_besoins;

-- ============================================
-- TABLE 1 : Utilisateurs
-- ============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    role ENUM('demandeur','validateur','admin') DEFAULT 'demandeur',
    service VARCHAR(100) DEFAULT 'Général',
    chef_id INT NULL,
    statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
    photo_profil VARCHAR(255),
    date_embauche DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (chef_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_chef (chef_id)
) ENGINE=InnoDB;

-- ============================================
-- TABLE 2 : Types de besoins
-- ============================================
CREATE TABLE types_besoins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    libelle VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icone VARCHAR(50),
    couleur VARCHAR(20),
    actif BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE 3 : Demandes
-- ============================================
CREATE TABLE demandes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type_besoin_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    urgence ENUM('faible', 'moyenne', 'urgente') DEFAULT 'moyenne',
    statut ENUM('en_attente', 'en_cours_validation', 'validee', 'rejetee', 'traitee', 'annulee') DEFAULT 'en_attente',
    service_affecte VARCHAR(100),
    date_souhaitee DATE,
    budget_estime DECIMAL(10,2),
    justification TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (type_besoin_id) REFERENCES types_besoins(id) ON DELETE RESTRICT,
    INDEX idx_user (user_id),
    INDEX idx_statut (statut),
    INDEX idx_urgence (urgence),
    INDEX idx_date (created_at)
) ENGINE=InnoDB;

-- ============================================
-- TABLE 4 : Validations
-- ============================================
CREATE TABLE validations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id INT NOT NULL,
    validateur_id INT NOT NULL,
    action ENUM('en_attente', 'validee', 'rejetee') DEFAULT 'en_attente',
    commentaire TEXT,
    niveau INT DEFAULT 1,
    date_action TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE,
    FOREIGN KEY (validateur_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_demande (demande_id),
    INDEX idx_validateur (validateur_id)
) ENGINE=InnoDB;

-- ============================================
-- TABLE 5 : Pièces jointes
-- ============================================
CREATE TABLE pieces_jointes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id INT NOT NULL,
    nom_fichier VARCHAR(255) NOT NULL,
    nom_original VARCHAR(255) NOT NULL,
    type_mime VARCHAR(100),
    taille INT,
    chemin VARCHAR(500) NOT NULL,
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_demande (demande_id)
) ENGINE=InnoDB;

-- ============================================
-- TABLE 6 : Notifications
-- ============================================
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    demande_id INT,
    type ENUM('nouvelle_demande', 'validation', 'rejet', 'traitement', 'commentaire') NOT NULL,
    titre VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    lu BOOLEAN DEFAULT FALSE,
    url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_lu (lu)
) ENGINE=InnoDB;

-- ============================================
-- TABLE 7 : Historique
-- ============================================
CREATE TABLE historique (
    id INT PRIMARY KEY AUTO_INCREMENT,
    demande_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ancien_statut VARCHAR(50),
    nouveau_statut VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (demande_id) REFERENCES demandes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_demande (demande_id),
    INDEX idx_date (created_at)
) ENGINE=InnoDB;

-- ============================================
-- DONNÉES DE TEST
-- ============================================

-- Types de besoins
INSERT INTO types_besoins (libelle, description, icone, couleur) VALUES
('Hardware', 'Ordinateurs, écrans, périphériques', 'laptop', '#3498db'),
('Logiciels & Licences', 'IDE, outils de design, licences', 'code', '#9b59b6'),
('Cloud & Infrastructure', 'AWS, Azure, serveurs, domaines', 'cloud', '#1abc9c'),
('Outils de productivité', 'Notion, Jira, Slack, Microsoft 365', 'briefcase', '#f39c12'),
('Formation & Certification', 'Cours en ligne, certifications', 'graduation-cap', '#e74c3c'),
('Mobilier & Ergonomie', 'Chaises, bureaux assis-debout', 'home', '#34495e'),
('Abonnements SaaS', 'GitHub, Figma, Adobe Creative Cloud', 'credit-card', '#16a085'),
('Équipement réseau', 'Routeurs, switches, câbles', 'wifi', '#c0392b');

-- Utilisateurs (mot de passe pour tous : password)
INSERT INTO users (nom, prenom, email, password, telephone, role, service, chef_id, date_embauche) VALUES
-- Administrateurs
('Alami', 'Karim', 'k.alami@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0661234567', 'admin', 'DSI', NULL, '2020-01-15'),
('Bennani', 'Fatima', 'f.bennani@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0662345678', 'admin', 'RH', NULL, '2020-03-20'),

-- Validateurs
('Tazi', 'Mehdi', 'm.tazi@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0663456789', 'validateur', 'Développement', 1, '2021-02-10'),
('Idrissi', 'Sara', 's.idrissi@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0664567890', 'validateur', 'Design & UX', 1, '2021-04-15'),
('Fassi', 'Youssef', 'y.fassi@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0665678901', 'validateur', 'DevOps', 1, '2021-06-20'),

-- Demandeurs
('Mansouri', 'Ahmed', 'a.mansouri@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0667890123', 'demandeur', 'Développement', 3, '2022-01-15'),
('Berrada', 'Nadia', 'n.berrada@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0668901234', 'demandeur', 'Développement', 3, '2022-03-10'),
('Kadiri', 'Omar', 'o.kadiri@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0669012345', 'demandeur', 'Développement', 3, '2022-05-20'),
('Sekkat', 'Imane', 'i.sekkat@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0660123456', 'demandeur', 'Design & UX', 4, '2022-07-01'),
('Benjelloun', 'Amine', 'a.benjelloun@rahotech.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0661234560', 'demandeur', 'Design & UX', 4, '2022-09-15');

-- Demandes exemples
INSERT INTO demandes (user_id, type_besoin_id, titre, description, urgence, statut, service_affecte, date_souhaitee, budget_estime, justification) VALUES
(6, 1, 'MacBook Pro M3 pour développement', 'MacBook Pro 16" M3 Max, 32GB RAM, 1TB SSD', 'urgente', 'en_attente', 'DSI', '2024-12-05', 25000.00, 'Mon MacBook actuel ne supporte plus Xcode 15'),
(9, 2, 'Licence Figma Professional', 'Licence annuelle Figma Professional (5 utilisateurs)', 'moyenne', 'en_attente', 'DSI', '2025-01-01', 6000.00, 'Collaboration design temps réel'),
(7, 5, 'Certification AWS', 'Formation AWS Solutions Architect', 'moyenne', 'validee', 'RH', '2025-02-01', 4500.00, 'Monter en compétences cloud'),
(8, 1, 'Écran 4K 32 pouces', 'Dell UltraSharp 32" 4K', 'moyenne', 'traitee', 'Achat', '2024-11-30', 5500.00, 'Productivité développement');

-- Validations
INSERT INTO validations (demande_id, validateur_id, action, commentaire, niveau, date_action) VALUES
(3, 3, 'validee', 'Formation approuvée, budget 2025 disponible', 1, '2024-11-26 10:30:00'),
(4, 3, 'validee', 'Écran commandé', 1, '2024-11-22 09:15:00');

-- Notifications
INSERT INTO notifications (user_id, demande_id, type, titre, message, lu) VALUES
(6, 1, 'nouvelle_demande', 'Demande créée', 'Votre demande a été créée avec succès', FALSE),
(3, 1, 'nouvelle_demande', 'Nouvelle demande à valider', 'Ahmed Mansouri a soumis une demande urgente', FALSE),
(7, 3, 'validation', 'Demande validée', 'Votre certification AWS a été validée', FALSE);

-- Historique
INSERT INTO historique (demande_id, user_id, action, details, ancien_statut, nouveau_statut) VALUES
(1, 6, 'creation', 'Création de la demande MacBook Pro M3', NULL, 'en_attente'),
(2, 9, 'creation', 'Création de la demande Figma', NULL, 'en_attente'),
(3, 7, 'creation', 'Création de la demande certification', NULL, 'en_attente'),
(3, 3, 'validation', 'Validation par le Team Lead', 'en_attente', 'validee'),
(4, 8, 'creation', 'Création de la demande écran', NULL, 'en_attente'),
(4, 3, 'validation', 'Validation', 'en_attente', 'validee'),
(4, 1, 'traitement', 'Écran livré', 'validee', 'traitee');

-- Afficher le résumé
SELECT '✅ Base de données RaHo Tech créée avec succès!' AS Message;
SELECT 
    (SELECT COUNT(*) FROM users) as total_utilisateurs,
    (SELECT COUNT(*) FROM types_besoins) as total_types,
    (SELECT COUNT(*) FROM demandes) as total_demandes;