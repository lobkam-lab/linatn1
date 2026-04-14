======= =====================================================
-- Lina Travel - Base de Données Complète
-- SGBD: MySQL / MariaDB
-- =====================================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS `lina_travel` 
  DEFAULT CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE `lina_travel`;

-- =====================================================
-- TABLE: admin_users
-- =====================================================
DROP TABLE IF EXISTS `admin_users`;
CREATE TABLE `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `telephone` VARCHAR(30) DEFAULT NULL,
  `adresse` TEXT DEFAULT NULL,
  `role` ENUM('super_admin', 'admin', 'moderator') NOT NULL DEFAULT 'admin',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mot de passe: ilndodo (hashé avec bcrypt)
INSERT INTO `admin_users` (`username`, `password`, `email`, `telephone`, `adresse`, `role`) VALUES
('Skalina', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'skalina@linatravel.tn', '+216 51 521 112', 'Route Aéroport Oued Chaabouni km 3.5, Sfax', 'super_admin'),
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@linatravel.tn', '+216 28 201 2035', 'Route Aéroport Oued Chaabouni km 3.5, Sfax', 'admin');

-- =====================================================
-- TABLE: villes
-- =====================================================
DROP TABLE IF EXISTS `villes`;
CREATE TABLE `villes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `region` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `villes` (`id`, `nom`, `region`, `description`, `image`) VALUES
(1, 'Tunis', 'Grand Tunis', 'Capitale dynamique et historique de la Tunisie', 'http://static.photos/nature/640x360/10'),
(2, 'Hammamet', 'Cap Bon', 'Station balnéaire par excellence', 'http://static.photos/nature/640x360/20'),
(3, 'Sousse', 'Sahel', 'Perle du Sahel tunisien', 'http://static.photos/nature/640x360/30'),
(4, 'Djerba', 'Sud-Est', 'L\'île aux rêves', 'http://static.photos/nature/640x360/40'),
(5, 'Monastir', 'Sahel', 'Ville côtière historique', 'http://static.photos/nature/640x360/50'),
(6, 'Tozeur', 'Sud-Ouest', 'Porte du Sahara', 'http://static.photos/nature/640x360/60'),
(7, 'Tabarka', 'Nord-Ouest', 'Corail et montagnes', 'http://static.photos/nature/640x360/70'),
(8, 'Mahdia', 'Sahel', 'Ancienne capitale fatimide', 'http://static.photos/nature/640x360/80');

-- =====================================================
-- TABLE: hotels
-- =====================================================
DROP TABLE IF EXISTS `hotels`;
CREATE TABLE `hotels` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(150) NOT NULL,
  `ville_id` INT UNSIGNED NOT NULL,
  `etoiles` TINYINT UNSIGNED NOT NULL DEFAULT 3 COMMENT 'Nombre d\'étoiles (2-5)',
  `prix_nuit` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Prix par nuit en DT',
  `en_promo` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 si en promotion',
  `prix_promo` DECIMAL(10,2) DEFAULT NULL COMMENT 'Prix promo par nuit en DT',
  `nb_chambres` INT UNSIGNED NOT NULL DEFAULT 1,
  `description` TEXT DEFAULT NULL,
  `equipements` TEXT DEFAULT NULL COMMENT 'Séparés par des virgules',
  `image` VARCHAR(255) DEFAULT NULL,
  `images` TEXT DEFAULT NULL COMMENT 'Images supplémentaires séparées par virgules',
  `statut` ENUM('active', 'inactive', 'maintenance') NOT NULL DEFAULT 'active',
  `rating` DECIMAL(3,2) DEFAULT 0.00 COMMENT 'Note sur 5',
  `adresse` VARCHAR(255) DEFAULT NULL,
  `telephone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ville` (`ville_id`),
  KEY `idx_statut` (`statut`),
  KEY `idx_prix` (`prix_nuit`),
  KEY `idx_etoiles` (`etoiles`),
  KEY `idx_promo` (`en_promo`),
  CONSTRAINT `fk_hotels_ville` FOREIGN KEY (`ville_id`) REFERENCES `villes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `hotels` (`id`, `nom`, `ville_id`, `etoiles`, `prix_nuit`, `en_promo`, `prix_promo`, `nb_chambres`, `description`, `equipements`, `image`, `statut`, `rating`, `adresse`) VALUES
(1,  'La Maison Dorée',          1, 5, 280.00, 1, 199.00, 120, 'Hôtel luxueux au cœur de Tunis avec vue panoramique sur la ville.', 'WiFi, Piscine, Spa, Restaurant, Parking, Room Service', 'http://static.photos/nature/640x360/10',  'active', 4.90, '12 Avenue Habib Bourguiba, Tunis'),
(2,  'Les Jardins d''Hammamet',   2, 5, 220.00, 1, 159.00, 85,  'Resort 5 étoiles avec plage privée et jardins méditerranéens.', 'WiFi, Piscine, Spa, Plage privée, Restaurant, Bar', 'http://static.photos/nature/640x360/20',  'active', 4.85, 'Route Touristique, Hammamet'),
(3,  'Sousse Palace',            3, 4, 150.00, 0, NULL,    95,  'Face à la mer, ce palace vous offre un séjour inoubliable.', 'WiFi, Piscine, Restaurant, Parking, Animation', 'http://static.photos/nature/640x360/30',  'active', 4.50, 'Boulevard du 7 Novembre, Sousse'),
(4,  'Djerba Blue Resort',       4, 5, 195.00, 1, 139.00, 150, 'Resort tout-inclus sur l''île de Djerba, paradis des vacances.', 'WiFi, Piscine, Tout-inclus, Plage, Spa, Restaurant, Kids Club', 'http://static.photos/nature/640x360/40',  'active', 4.80, 'Zone Touristique, Djerba'),
(5,  'Monastir Marina',          5, 4, 120.00, 0, NULL,    60,  'Au bord de la marina, un cadre idyllique pour vos vacances.', 'WiFi, Piscine, Restaurant, Marina, Parking', 'http://static.photos/nature/640x360/50',  'active', 4.30, 'Marina de Monastir, Monastir'),
(6,  'Sahara Oasis Hotel',       6, 4, 110.00, 1, 79.00,  45,  'Porte d''entrée du désert, expérience authentique saharienne.', 'WiFi, Piscine, Restaurant, Excursions, Parking', 'http://static.photos/nature/640x360/60',  'active', 4.40, 'Route de Tozeur, Tozeur'),
(7,  'Tabarka Coral',            7, 3, 75.00,  0, NULL,    40,  'Paradis de la plongée dans le nord de la Tunisie.', 'WiFi, Restaurant, Plongée, Parking', 'http://static.photos/nature/640x360/70',  'active', 4.10, 'Côte Corallienne, Tabarka'),
(8,  'Mahdia Riviera',           8, 3, 85.00,  0, NULL,    55,  'Charmant hôtel face à la mer dans la pittoresque Mahdia.', 'WiFi, Piscine, Restaurant, Plage, Parking', 'http://static.photos/nature/640x360/80',  'active', 4.20, 'Promenade de la Corniche, Mahdia'),
(9,  'Tunis Business Hotel',     1, 4, 160.00, 0, NULL,    80,  'Idéal pour les voyageurs d''affaires, au centre-ville.', 'WiFi, Salle de réunion, Restaurant, Parking, Room Service', 'http://static.photos/nature/640x360/90',  'active', 4.35, 'Avenue Mohammed V, Tunis'),
(10, 'Hammamet Medina Resort',   2, 3, 95.00,  1, 65.00,   70,  'Architecture traditionnelle et modernité au cœur d''Hammamet.', 'WiFi, Piscine, Restaurant, Animation, Parking', 'http://static.photos/nature/640x360/100', 'active', 4.00, 'Yasmine Hammamet, Hammamet'),
(11, 'Sousse Beach Club',        3, 3, 80.00,  0, NULL,    90,  'Ambiance festive et plage de sable fin garanties.', 'WiFi, Piscine, Restaurant, Animation, Plage', 'http://static.photos/nature/640x360/110', 'active', 3.90, 'Port El Kantaoui, Sousse'),
(12, 'Djerba Lagoon',           4, 4, 175.00, 1, 125.00, 100, 'Sur les rives de la lagune, un havre de paix et de beauté.', 'WiFi, Piscine, Spa, Restaurant, Plage, Bar', 'http://static.photos/nature/640x360/120', 'active', 4.60, 'Sidi Mehrez, Djerba');

-- =====================================================
-- TABLE: clients
-- =====================================================
DROP TABLE IF EXISTS `clients`;
CREATE TABLE `clients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `telephone` VARCHAR(30) NOT NULL,
  `adresse` TEXT DEFAULT NULL,
  `pays` VARCHAR(60) DEFAULT 'Tunisie',
  `cin_passeport` VARCHAR(30) DEFAULT NULL COMMENT 'Numéro CIN ou passeport',
  `date_naissance` DATE DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `actif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_nom` (`nom`),
  KEY `idx_pays` (`pays`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `clients` (`id`, `nom`, `email`, `telephone`, `adresse`, `pays`, `cin_passeport`, `date_naissance`, `created_at`) VALUES
(1, 'Sophie Martin',          'sophie@email.com',  '+33 6 12 34 56 78', '12 Rue de Paris, 75001 Paris',   'France',   'P123456',  '1990-03-15', '2024-01-15 10:30:00'),
(2, 'Ahmed Ben Ali',          'ahmed@email.tn',    '+216 22 334 556',   '45 Ave. Bourguiba, Tunis',        'Tunisie',  'CIN123456','1985-07-22', '2024-02-10 14:00:00'),
(3, 'Marie Dupont',           'marie@email.com',   '+33 7 98 76 54 32', '8 Rue Pasteur, 69003 Lyon',      'France',   'P789012',  '1988-11-08', '2024-03-05 09:15:00'),
(4, 'Karim Bouazizi',         'karim@email.tn',    '+216 98 765 432',   '22 Rue Ibn Khaldoun, Sousse',    'Tunisie',  'CIN789012','1992-05-30', '2024-03-20 16:45:00'),
(5, 'Laura Rossi',            'laura@email.it',    '+39 333 456 7890',  'Via Roma 45, Rome',              'Italie',   'PITA456',  '1995-01-12', '2024-04-01 11:00:00'),
(6, 'Jean-Pierre Leclerc',    'jp@email.com',      '+33 6 55 44 33 22', '15 Blvd Victor Hugo, Marseille', 'France',   'PFR345',   '1980-09-25', '2024-04-15 08:30:00');

-- =====================================================
-- TABLE: reservations
-- =====================================================
DROP TABLE IF EXISTS `reservations`;
CREATE TABLE `reservations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `hotel_id` INT UNSIGNED NOT NULL,
  `date_arrivee` DATE NOT NULL,
  `date_depart` DATE NOT NULL,
  `nb_personnes` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `nb_chambres` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `type_chambre` ENUM('standard', 'superieure', 'deluxe', 'suite') NOT NULL DEFAULT 'standard',
  `prix_nuit` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Prix au moment de la réservation',
  `nb_nuits` INT UNSIGNED NOT NULL DEFAULT 1,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `statut` ENUM('pending', 'confirmed', 'cancelled', 'completed', 'no_show') NOT NULL DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL,
  `source` ENUM('site_web', 'telephone', 'agence', 'autre') NOT NULL DEFAULT 'site_web',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_client` (`client_id`),
  KEY `idx_hotel` (`hotel_id`),
  KEY `idx_statut` (`statut`),
  KEY `idx_dates` (`date_arrivee`, `date_depart`),
  CONSTRAINT `fk_reservations_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_hotel` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reservations` (`id`, `client_id`, `hotel_id`, `date_arrivee`, `date_depart`, `nb_personnes`, `nb_chambres`, `type_chambre`, `prix_nuit`, `nb_nuits`, `total`, `statut`, `notes`, `source`, `created_at`) VALUES
(1001, 1, 2,  '2024-07-10', '2024-07-17', 2, 1, 'deluxe',    220.00, 7, 1540.00, 'confirmed', 'Chambre vue mer SVP',           'site_web', '2024-06-15 10:00:00'),
(1002, 2, 4,  '2024-08-01', '2024-08-10', 3, 2, 'superieure', 195.00, 9, 1755.00, 'confirmed', '',                                'site_web', '2024-07-01 14:30:00'),
(1003, 3, 1,  '2024-09-05', '2024-09-08', 1, 1, 'standard',   280.00, 3,  840.00, 'pending',   'Arrivée tardive',               'telephone','2024-08-20 09:00:00'),
(1004, 4, 3,  '2024-07-20', '2024-07-25', 2, 1, 'superieure', 150.00, 5,  750.00, 'confirmed', '',                                'agence',   '2024-07-10 16:00:00'),
(1005, 5, 6,  '2024-10-15', '2024-10-20', 2, 1, 'standard',   110.00, 5,  550.00, 'cancelled', 'Annulation suite à imprévu',     'site_web', '2024-09-25 11:15:00');

-- =====================================================
-- TABLE: billets
-- =====================================================
DROP TABLE IF EXISTS `billets`;
CREATE TABLE `billets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `type_transport` ENUM('avion', 'train', 'bus') NOT NULL DEFAULT 'avion',
  `compagnie` VARCHAR(100) DEFAULT NULL,
  `ville_depart` VARCHAR(100) NOT NULL,
  `ville_arrivee` VARCHAR(100) NOT NULL,
  `date_depart` DATE NOT NULL,
  `heure_depart` TIME DEFAULT NULL,
  `duree` DECIMAL(4,1) DEFAULT NULL COMMENT 'Durée en heures',
  `classe` ENUM('economique', 'affaire', 'premiere') NOT NULL DEFAULT 'economique',
  `nb_passagers` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `prix_unitaire` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `statut` ENUM('pending', 'confirmed', 'cancelled', 'used') NOT NULL DEFAULT 'pending',
  `code_reservation` VARCHAR(20) DEFAULT NULL COMMENT 'Code PNR ou réservation',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_client` (`client_id`),
  KEY `idx_type` (`type_transport`),
  KEY `idx_statut` (`statut`),
  KEY `idx_date` (`date_depart`),
  CONSTRAINT `fk_billets_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `billets` (`id`, `client_id`, `type_transport`, `compagnie`, `ville_depart`, `ville_arrivee`, `date_depart`, `heure_depart`, `duree`, `classe`, `nb_passagers`, `prix_unitaire`, `total`, `statut`, `code_reservation`, `created_at`) VALUES
(5001, 1, 'avion', 'Tunisair',       'Paris',  'Tunis',     '2024-07-10', '08:30:00', 2.5, 'economique', 1, 350.00, 350.00, 'confirmed', 'PNR-A8F3K', '2024-06-15 10:05:00'),
(5002, 2, 'avion', 'Nouvelair',      'Tunis',  'Istanbul',  '2024-08-01', '14:00:00', 3.0, 'economique', 1, 280.00, 280.00, 'confirmed', 'PNR-B2M7X', '2024-07-01 14:35:00'),
(5003, 3, 'avion', 'Air France',     'Lyon',   'Tunis',     '2024-09-05', '06:45:00', 2.0, 'affaire',    1, 320.00, 320.00, 'pending',   'PNR-C5N9P', '2024-08-20 09:10:00'),
(5004, 4, 'train', 'SNCFT',          'Tunis',  'Sousse',    '2024-07-20', '09:00:00', 3.5, 'economique', 2,  25.00,  50.00, 'confirmed', 'TRN-D1Q4W', '2024-07-10 16:05:00'),
(5005, 5, 'avion', 'Transavia',      'Rome',   'Tunis',     '2024-10-15', '11:30:00', 2.0, 'economique', 1, 290.00, 290.00, 'cancelled', 'PNR-E7R2Y', '2024-09-25 11:20:00'),
(5006, 6, 'avion', 'Tunisair',       'Marseille','Tunis',   '2024-08-15', '10:00:00', 2.0, 'economique', 1, 310.00, 310.00, 'confirmed', 'PNR-F3T6V', '2024-07-20 08:35:00');

-- =====================================================
-- TABLE: messages_contact
-- =====================================================
DROP TABLE IF EXISTS `messages_contact`;
CREATE TABLE `messages_contact` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `sujet` VARCHAR(200) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `statut` ENUM('nouveau', 'lu', 'traite', 'archive') NOT NULL DEFAULT 'nouveau',
  `repondu` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_statut` (`statut`),
  KEY `idx_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: chat_messages
-- =====================================================
DROP TABLE IF EXISTS `chat_messages`;
CREATE TABLE `chat_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` VARCHAR(50) NOT NULL,
  `client_nom` VARCHAR(100) DEFAULT NULL,
  `client_email` VARCHAR(100) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `expediteur` ENUM('client', 'bot', 'agent') NOT NULL DEFAULT 'client',
  `agent_id` INT UNSIGNED DEFAULT NULL,
  `lu` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_session` (`session_id`),
  KEY `idx_expediteur` (`expediteur`),
  KEY `idx_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: services
-- =====================================================
DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `prix` DECIMAL(10,2) DEFAULT 0.00,
  `categorie` ENUM('transfert', 'assurance', 'excursion', 'visa', 'autre') NOT NULL DEFAULT 'autre',
  `icone` VARCHAR(50) DEFAULT NULL,
  `actif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `services` (`id`, `nom`, `description`, `prix`, `categorie`, `icone`, `actif`) VALUES
(1, 'Transfert Aéroport',    'Service de transfert privé depuis/vers l\'aéroport',       40.00,  'transfert', 'car',       1),
(2, 'Assurance Voyage',      'Assurance voyage complète pour partir l\'esprit tranquille', 25.00,  'assurance', 'shield-check', 1),
(3, 'Excursion Sahara',      'Journée excursion dans le désert tunisien',               85.00,  'excursion', 'compass',  1),
(4, 'Excursion Carthage',    'Visite guidée des ruines de Carthage',                     45.00,  'excursion', 'landmark', 1),
(5, 'Assistance Visa',       'Aide aux démarches de visa pour la Tunisie',              60.00,  'visa',      'file-text',1);

-- =====================================================
-- TABLE: logs_activite
-- =====================================================
DROP TABLE IF EXISTS `logs_activite`;
CREATE TABLE `logs_activite` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(50) NOT NULL,
  `table_concernee` VARCHAR(50) DEFAULT NULL,
  `enregistrement_id` INT UNSIGNED DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin` (`admin_id`),
  KEY `idx_action` (`action`),
  KEY `idx_date` (`created_at`),
  CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- VUES UTILES
-- =====================================================

-- Vue: réservations complètes avec noms
CREATE OR REPLACE VIEW `v_reservations_completes` AS
SELECT 
  r.id, r.date_arrivee, r.date_depart, r.nb_personnes, r.nb_nuits,
  r.total, r.statut, r.notes, r.source, r.type_chambre, r.created_at,
  c.nom AS client_nom, c.email AS client_email, c.telephone AS client_telephone, c.pays AS client_pays,
  h.nom AS hotel_nom, h.prix_nuit AS hotel_prix_nuit,
  v.nom AS ville_nom
FROM reservations r
JOIN clients c ON r.client_id = c.id
JOIN hotels h ON r.hotel_id = h.id
JOIN villes v ON h.ville_id = v.id;

-- Vue: billets complets avec noms
CREATE OR REPLACE VIEW `v_billets_complets` AS
SELECT 
  b.id, b.type_transport, b.compagnie, b.ville_depart, b.ville_arrivee,
  b.date_depart, b.heure_depart, b.duree, b.classe, b.nb_passagers,
  b.prix_unitaire, b.total, b.statut, b.code_reservation, b.created_at,
  c.nom AS client_nom, c.email AS client_email, c.telephone AS client_telephone
FROM billets b
JOIN clients c ON b.client_id = c.id;

-- Vue: statistiques par hôtel
CREATE OR REPLACE VIEW `v_stats_hotels` AS
SELECT 
  h.id, h.nom AS hotel_nom, v.nom AS ville_nom, h.etoiles, h.prix_nuit, h.statut,
  COUNT(r.id) AS nb_reservations,
  COALESCE(SUM(CASE WHEN r.statut IN ('confirmed','completed') THEN r.total ELSE 0 END), 0) AS ca_total,
  COALESCE(AVG(CASE WHEN r.statut IN ('confirmed','completed') THEN r.total ELSE NULL END), 0) AS panier_moyen
FROM hotels h
JOIN villes v ON h.ville_id = v.id
LEFT JOIN reservations r ON r.hotel_id = h.id
GROUP BY h.id, h.nom, v.nom, h.etoiles, h.prix_nuit, h.statut;

-- =====================================================
-- PROCÉDURES STOCKÉES
-- =====================================================

DELIMITER //

-- Procédure: statistiques du dashboard
CREATE PROCEDURE IF NOT EXISTS `sp_dashboard_stats`()
BEGIN
  SELECT 
    (SELECT COUNT(*) FROM hotels WHERE statut = 'active') AS nb_hotels_actifs,
    (SELECT COUNT(*) FROM clients WHERE actif = 1) AS nb_clients_actifs,
    (SELECT COUNT(*) FROM reservations) AS nb_reservations_total,
    (SELECT COALESCE(SUM(total), 0) FROM reservations WHERE statut IN ('confirmed','completed')) AS ca_reservations,
    (SELECT COUNT(*) FROM billets) AS nb_billets_total,
    (SELECT COALESCE(SUM(total), 0) FROM billets WHERE statut IN ('confirmed','used')) AS ca_billets,
    (SELECT COUNT(*) FROM messages_contact WHERE statut = 'nouveau') AS nb_messages_nouveaux,
    (SELECT COUNT(*) FROM reservations WHERE statut = 'pending') AS nb_reservations_en_attente,
    (SELECT COUNT(*) FROM billets WHERE statut = 'pending') AS nb_billets_en_attente;
END //

-- Procédure: rechercher hôtel
CREATE PROCEDURE IF NOT EXISTS `sp_search_hotels`(
  IN p_ville VARCHAR(100),
  IN p_etoiles TINYINT,
  IN p_prix_max DECIMAL(10,2),
  IN p_search VARCHAR(150)
)
BEGIN
  SELECT h.*, v.nom AS ville_nom
  FROM hotels h
  JOIN villes v ON h.ville_id = v.id
  WHERE h.statut = 'active'
    AND (p_ville IS NULL OR p_ville = '' OR v.nom = p_ville)
    AND (p_etoiles IS NULL OR p_etoiles = 0 OR h.etoiles = p_etoiles)
    AND (p_prix_max IS NULL OR p_prix_max = 0 OR h.prix_nuit <= p_prix_max)
    AND (p_search IS NULL OR p_search = '' OR h.nom LIKE CONCAT('%', p_search, '%') OR v.nom LIKE CONCAT('%', p_search, '%'))
  ORDER BY h.etoiles DESC, h.prix_nuit ASC;
END //

-- =====================================================
-- TABLE: voyages_organises
-- =====================================================
DROP TABLE IF EXISTS `voyages_organises`;
CREATE TABLE `voyages_organises` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(150) NOT NULL,
  `destination` VARCHAR(100) NOT NULL,
  `pays` VARCHAR(100) DEFAULT NULL,
  `duree_jours` INT UNSIGNED NOT NULL DEFAULT 7,
  `prix` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Prix par personne en DT',
  `en_promo` TINYINT(1) NOT NULL DEFAULT 0,
  `prix_promo` DECIMAL(10,2) DEFAULT NULL COMMENT 'Prix promo par personne en DT',
  `description` TEXT DEFAULT NULL,
  `inclut` TEXT DEFAULT NULL COMMENT 'Ce qui est inclus dans le voyage',
  `image` VARCHAR(255) DEFAULT NULL,
  `places_disponibles` INT UNSIGNED DEFAULT 30,
  `statut` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_statut` (`statut`),
  KEY `idx_promo` (`en_promo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `voyages_organises` (`id`, `nom`, `destination`, `pays`, `duree_jours`, `prix`, `en_promo`, `prix_promo`, `description`, `inclut`, `image`, `places_disponibles`, `statut`) VALUES
(1, 'Istanbul — Trésor du Bosphore', 'Istanbul', 'Turquie', 8, 1890.00, 1, 1590.00, 'Vivez la magie d\'Istanbul entre Orient et Occident. Visitez Sainte-Sophie, le Grand Bazar, une croisière sur le Bosphore et les palais ottomans.', 'Vol aller-retour, Hôtel 4★, Petit-déjeuner, Transferts, Guide francophone', 'http://static.photos/nature/640x360/10', 30, 'active'),
(2, 'Maroc — Mille et Une Nuits', 'Maroc', 'Maroc', 6, 1290.00, 0, NULL, 'Explorez Marrakech, Fès et le désert du Sahara. Nuits en riad traditionnel, promenade en chameau et découverte de la médina.', 'Vol aller-retour, Riad 3★, Petit-déjeuner, Excursions, Guide', 'http://static.photos/nature/640x360/20', 25, 'active'),
(3, 'Bali — Paradis Tropical', 'Bali', 'Indonésie', 10, 2890.00, 1, 2490.00, 'Évadez-vous à Bali entre rizières, temples et plages de rêve. Séjour tout-inclus dans un resort face à l\'océan Indien.', 'Vol aller-retour, Resort 5★, Tout-inclus, Spa, Excursions', 'http://static.photos/nature/640x360/30', 20, 'active'),
(4, 'Égypte — Terre des Pharaons', 'Egypte', 'Egypte', 7, 1590.00, 0, NULL, 'Découvrez les pyramides de Gizeh, le musée du Caire et une croisière sur le Nil. Un voyage au cœur de la civilisation égyptienne.', 'Vol aller-retour, Hôtel 4★+ Croisière, Demi-pension, Excursions', 'http://static.photos/nature/640x360/40', 25, 'active'),
(5, 'Omra — Voyage Spirituel', 'Omra', 'Arabie Saoudite', 10, 4990.00, 1, 4490.00, 'Accomplissez l\'Omra dans les meilleures conditions. Hébergement à proximité de la Mosquée Sacrée, accompagnement spirituel complet.', 'Vol aller-retour, Hôtel 5★ à La Mecque & Médine, Demi-pension, Guide religieux, Transferts VIP', 'http://static.photos/nature/640x360/50', 15, 'active');

DELIMITER ;

-- =====================================================
-- TRIGGERS
-- =====================================================

DELIMITER //

-- Trigger: calculer le total d'une réservation avant insertion
CREATE TRIGGER IF NOT EXISTS `tr_calcul_total_reservation_before_insert`
BEFORE INSERT ON `reservations`
FOR EACH ROW
BEGIN
  IF NEW.total = 0 OR NEW.total IS NULL THEN
    SET NEW.total = NEW.nb_nuits * NEW.prix_nuit * NEW.nb_chambres;
  END IF;
END //

-- Trigger: calculer le total d'une réservation avant mise à jour
CREATE TRIGGER IF NOT EXISTS `tr_calcul_total_reservation_before_update`
BEFORE UPDATE ON `reservations`
FOR EACH ROW
BEGIN
  IF NEW.total = 0 OR NEW.total IS NULL THEN
    SET NEW.total = NEW.nb_nuits * NEW.prix_nuit * NEW.nb_chambres;
  END IF;
END //

-- Trigger: calculer le total d'un billet avant insertion
CREATE TRIGGER IF NOT EXISTS `tr_calcul_total_billet_before_insert`
BEFORE INSERT ON `billets`
FOR EACH ROW
BEGIN
  IF NEW.total = 0 OR NEW.total IS NULL THEN
    SET NEW.total = NEW.prix_unitaire * NEW.nb_passagers;
  END IF;
END //

-- Trigger: log activité admin - insertion
CREATE TRIGGER IF NOT EXISTS `tr_log_hotel_insert`
AFTER INSERT ON `hotels`
FOR EACH ROW
BEGIN
  INSERT INTO logs_activite (action, table_concernee, enregistrement_id, details)
  VALUES ('INSERT', 'hotels', NEW.id, CONCAT('Hôtel ajouté: ', NEW.nom));
END //

-- Trigger: log activité admin - suppression
CREATE TRIGGER IF NOT EXISTS `tr_log_hotel_delete`
AFTER DELETE ON `hotels`
FOR EACH ROW
BEGIN
  INSERT INTO logs_activite (action, table_concernee, enregistrement_id, details)
  VALUES ('DELETE', 'hotels', OLD.id, CONCAT('Hôtel supprimé: ', OLD.nom));
END //

DELIMITER ;