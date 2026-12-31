-- =============================================================================
-- FasoZaka v3.0 — Script SQL complet (schéma + déclencheurs + données initiales)
-- Compatible MariaDB 11.4+ / MySQL 8+
-- Projet : Plateforme burkinabè de l'habitat — Projet d'examen PHP
-- Usage  : mariadb -u root -p < database/fasozaka_schema.sql
-- =============================================================================

/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-11.4.9-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: fasozaka
-- ------------------------------------------------------
-- Server version	11.4.9-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Current Database: `fasozaka`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `fasozaka` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `fasozaka`;

--
-- Table structure for table `actualites`
--

DROP TABLE IF EXISTS `actualites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `actualites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auteur_id` int(11) NOT NULL,
  `bien_id` int(11) DEFAULT NULL,
  `type_actualite` enum('communique','nouveau_bien','alerte') NOT NULL,
  `titre` varchar(255) NOT NULL,
  `contenu` text NOT NULL,
  `est_epingle` tinyint(1) NOT NULL DEFAULT 0,
  `est_publie` tinyint(1) NOT NULL DEFAULT 1,
  `publie_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_actualites_auteur` (`auteur_id`),
  KEY `fk_actualites_bien` (`bien_id`),
  KEY `idx_actualites_type_date` (`est_publie`,`type_actualite`,`publie_le`),
  CONSTRAINT `fk_actualites_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`),
  CONSTRAINT `fk_actualites_bien` FOREIGN KEY (`bien_id`) REFERENCES `biens` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `biens`
--

DROP TABLE IF EXISTS `biens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `biens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proprietaire_id` int(11) NOT NULL,
  `quartier_id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `categorie` enum('appartement_neuf','appartement_ancien','terrain_vide') NOT NULL,
  `operation` enum('location','vente') NOT NULL,
  `typologie` enum('F1','F2','F3','F4','F5','F6_plus') DEFAULT NULL,
  `standing` enum('haut_standing','moyen_standing','economique') DEFAULT NULL,
  `surface_m2` decimal(10,2) DEFAULT NULL,
  `est_lotie` tinyint(1) DEFAULT NULL,
  `prix_xof` int(11) NOT NULL,
  `caution_xof` int(11) NOT NULL DEFAULT 0,
  `caracteristiques` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`caracteristiques`)),
  `reperes` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `code_zaka` varchar(30) NOT NULL,
  `statut` enum('brouillon','en_attente','publie','reserve','conclu','archive') NOT NULL DEFAULT 'brouillon',
  `score_confiance` int(11) NOT NULL DEFAULT 0,
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  `modifie_le` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `publie_le` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code_zaka` (`code_zaka`),
  KEY `fk_biens_proprietaire` (`proprietaire_id`),
  KEY `fk_biens_quartier` (`quartier_id`),
  KEY `idx_biens_statut_publie` (`statut`,`publie_le`),
  KEY `idx_biens_recherche` (`categorie`,`operation`,`quartier_id`,`prix_xof`),
  KEY `idx_biens_typologie_standing` (`typologie`,`standing`),
  CONSTRAINT `fk_biens_proprietaire` FOREIGN KEY (`proprietaire_id`) REFERENCES `utilisateurs` (`id`),
  CONSTRAINT `fk_biens_quartier` FOREIGN KEY (`quartier_id`) REFERENCES `quartiers` (`id`),
  CONSTRAINT `chk_prix_positif` CHECK (`prix_xof` > 0),
  CONSTRAINT `chk_caution_positive` CHECK (`caution_xof` >= 0),
  CONSTRAINT `chk_score_plage` CHECK (`score_confiance` between 0 and 100),
  CONSTRAINT `chk_coherence_categorie` CHECK (`categorie` = 'terrain_vide' and `typologie` is null and `standing` is null and `surface_m2` is not null and `est_lotie` is not null or `categorie` in ('appartement_neuf','appartement_ancien') and `typologie` is not null and `standing` is not null)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_actualite_publication`
AFTER UPDATE ON `biens`
FOR EACH ROW
BEGIN
    IF NEW.statut = 'publie' AND OLD.statut != 'publie' THEN
        INSERT INTO `actualites` (`auteur_id`, `bien_id`, `type_actualite`, `titre`, `contenu`, `est_publie`, `publie_le`)
        VALUES (NEW.proprietaire_id, NEW.id, 'nouveau_bien', CONCAT('Nouveau bien : ', NEW.titre), CONCAT('Bien publie. Code Zaka : ', NEW.code_zaka), 1, NOW());
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `consultations_biens`
--

DROP TABLE IF EXISTS `consultations_biens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultations_biens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bien_id` int(11) NOT NULL,
  `visiteur_token` varchar(64) NOT NULL,
  `consulte_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_consultations_token` (`visiteur_token`),
  KEY `idx_consultations_bien_date` (`bien_id`,`consulte_le`),
  CONSTRAINT `fk_consultations_bien` FOREIGN KEY (`bien_id`) REFERENCES `biens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `journal_actions`
--

DROP TABLE IF EXISTS `journal_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `journal_actions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `objet` varchar(100) NOT NULL,
  `objet_id` int(11) DEFAULT NULL,
  `adresse_ip` varchar(45) NOT NULL,
  `details` text DEFAULT NULL,
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_journal_utilisateur` (`utilisateur_id`),
  KEY `idx_journal_objet` (`objet`,`objet_id`),
  KEY `idx_journal_cree_le` (`cree_le`),
  CONSTRAINT `fk_journal_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_journal_no_update`
BEFORE UPDATE ON `journal_actions`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'SEC-01: Journal immuable - modification interdite.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_journal_no_delete`
BEFORE DELETE ON `journal_actions`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'SEC-01: Journal immuable - suppression interdite.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `leads`
--

DROP TABLE IF EXISTS `leads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `leads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `source` enum('fiche_bien','footer','accueil') NOT NULL DEFAULT 'fiche_bien',
  `consentement` tinyint(1) NOT NULL,
  `jeton` varchar(64) NOT NULL,
  `dernier_bien_id` int(11) DEFAULT NULL,
  `utilisateur_id` int(11) DEFAULT NULL,
  `statut` enum('nouveau','relance','interesse','non_interesse','desabonne') NOT NULL DEFAULT 'nouveau',
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  `derniere_relance_le` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `jeton` (`jeton`),
  KEY `fk_leads_dernier_bien` (`dernier_bien_id`),
  KEY `fk_leads_utilisateur` (`utilisateur_id`),
  KEY `idx_leads_statut_cree` (`statut`,`cree_le`),
  CONSTRAINT `fk_leads_dernier_bien` FOREIGN KEY (`dernier_bien_id`) REFERENCES `biens` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_leads_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_lead_consentement` CHECK (`consentement` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `membres_equipe`
--

DROP TABLE IF EXISTS `membres_equipe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `membres_equipe` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `prenom` varchar(100) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `role_projet` varchar(150) NOT NULL,
  `bio` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `lien_portfolio` varchar(255) DEFAULT NULL,
  `lien_github` varchar(255) DEFAULT NULL,
  `ordre` int(11) NOT NULL DEFAULT 0,
  `est_visible` tinyint(1) NOT NULL DEFAULT 1,
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_equipe_ordre` (`est_visible`,`ordre`),
  CONSTRAINT `chk_equipe_portfolio` CHECK (`lien_portfolio` is null or `lien_portfolio` like 'http://%' or `lien_portfolio` like 'https://%'),
  CONSTRAINT `chk_equipe_github` CHECK (`lien_github` is null or `lien_github` like 'http://%' or `lien_github` like 'https://%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `paiements`
--

DROP TABLE IF EXISTS `paiements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `paiements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reservation_id` int(11) NOT NULL,
  `operateur` enum('orange_money','moov_money','coris_money') NOT NULL,
  `numero_payeur` varchar(20) NOT NULL,
  `reference` varchar(64) NOT NULL,
  `cle_idempotence` varchar(64) NOT NULL,
  `montant_xof` int(11) NOT NULL,
  `statut` enum('initie','reussi','echoue','rembourse') NOT NULL DEFAULT 'initie',
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  UNIQUE KEY `cle_idempotence` (`cle_idempotence`),
  KEY `idx_paiements_reservation` (`reservation_id`),
  KEY `idx_paiements_reference` (`reference`),
  CONSTRAINT `fk_paiements_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`),
  CONSTRAINT `chk_paiement_montant` CHECK (`montant_xof` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_paiements_no_delete`
BEFORE DELETE ON `paiements`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'PAY: Suppression de paiement interdite - conservation des donnees financieres.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `photos_biens`
--

DROP TABLE IF EXISTS `photos_biens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `photos_biens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bien_id` int(11) NOT NULL,
  `chemin` varchar(255) NOT NULL,
  `est_couverture` tinyint(1) NOT NULL DEFAULT 0,
  `ordre` int(11) NOT NULL DEFAULT 0,
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_photos_bien_ordre` (`bien_id`,`ordre`),
  CONSTRAINT `fk_photos_bien` FOREIGN KEY (`bien_id`) REFERENCES `biens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_photos_max_8`
BEFORE INSERT ON `photos_biens`
FOR EACH ROW
BEGIN
    DECLARE total_photos INT;
    SELECT COUNT(*) INTO total_photos FROM `photos_biens` WHERE `bien_id` = NEW.bien_id;
    IF total_photos >= 8 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BIE-04: 8 photos maximum par bien.';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `quartiers`
--

DROP TABLE IF EXISTS `quartiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `quartiers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `ville` varchar(100) NOT NULL DEFAULT 'Ouagadougou',
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_quartier_ville` (`nom`,`ville`),
  KEY `idx_quartiers_ville` (`ville`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `relances`
--

DROP TABLE IF EXISTS `relances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `relances` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `lead_id` int(11) NOT NULL,
  `objet` varchar(255) NOT NULL,
  `corps` text NOT NULL,
  `canal` enum('email','sms','simule') NOT NULL DEFAULT 'simule',
  `reponse_interet` enum('oui','non','stop') DEFAULT NULL,
  `envoyee_le` datetime NOT NULL DEFAULT current_timestamp(),
  `repondue_le` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_relances_lead` (`lead_id`),
  CONSTRAINT `fk_relances_lead` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) NOT NULL,
  `bien_id` int(11) NOT NULL,
  `visite_id` int(11) DEFAULT NULL,
  `type_reservation` enum('location','vente') NOT NULL,
  `montant_xof` int(11) NOT NULL,
  `visite_physique` tinyint(1) NOT NULL DEFAULT 0,
  `date_entree_souhaitee` date DEFAULT NULL,
  `statut` enum('en_attente_paiement','sequestre','finalisee','remboursee','annulee') NOT NULL DEFAULT 'en_attente_paiement',
  `creee_le` datetime NOT NULL DEFAULT current_timestamp(),
  `finalisee_le` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_reservations_visite` (`visite_id`),
  KEY `idx_reservations_bien_statut` (`bien_id`,`statut`),
  KEY `idx_reservations_client` (`client_id`),
  CONSTRAINT `fk_reservations_bien` FOREIGN KEY (`bien_id`) REFERENCES `biens` (`id`),
  CONSTRAINT `fk_reservations_client` FOREIGN KEY (`client_id`) REFERENCES `utilisateurs` (`id`),
  CONSTRAINT `fk_reservations_visite` FOREIGN KEY (`visite_id`) REFERENCES `visites_video` (`id`),
  CONSTRAINT `chk_reservation_montant` CHECK (`montant_xof` > 0),
  CONSTRAINT `chk_reservation_condition_visite` CHECK (`visite_id` is not null or `visite_physique` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `signalements`
--

DROP TABLE IF EXISTS `signalements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `signalements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bien_id` int(11) NOT NULL,
  `auteur_id` int(11) DEFAULT NULL,
  `motif` enum('annonce_frauduleuse','bien_indisponible','prix_incorrect','photos_trompeuses','autre') NOT NULL,
  `commentaire` text DEFAULT NULL,
  `statut` enum('nouveau','en_cours','traite','rejete') NOT NULL DEFAULT 'nouveau',
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_signalements_bien` (`bien_id`),
  KEY `fk_signalements_auteur` (`auteur_id`),
  KEY `idx_signalements_statut` (`statut`),
  CONSTRAINT `fk_signalements_auteur` FOREIGN KEY (`auteur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_signalements_bien` FOREIGN KEY (`bien_id`) REFERENCES `biens` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('client','proprietaire','agent','admin') NOT NULL DEFAULT 'client',
  `ville` varchar(100) NOT NULL DEFAULT 'Ouagadougou',
  `est_actif` tinyint(1) NOT NULL DEFAULT 1,
  `tentatives_echouees` int(11) NOT NULL DEFAULT 0,
  `verrouille_jusqu_a` datetime DEFAULT NULL,
  `cree_le` datetime NOT NULL DEFAULT current_timestamp(),
  `modifie_le` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `telephone` (`telephone`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_utilisateurs_telephone` (`telephone`),
  KEY `idx_utilisateurs_role` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary table structure for view `v_catalogue`
--

DROP TABLE IF EXISTS `v_catalogue`;
/*!50001 DROP VIEW IF EXISTS `v_catalogue`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_catalogue` AS SELECT
 1 AS `id`,
  1 AS `proprietaire_id`,
  1 AS `quartier_id`,
  1 AS `quartier_nom`,
  1 AS `quartier_ville`,
  1 AS `titre`,
  1 AS `description`,
  1 AS `categorie`,
  1 AS `operation`,
  1 AS `typologie`,
  1 AS `standing`,
  1 AS `surface_m2`,
  1 AS `est_lotie`,
  1 AS `prix_xof`,
  1 AS `caution_xof`,
  1 AS `caracteristiques`,
  1 AS `reperes`,
  1 AS `latitude`,
  1 AS `longitude`,
  1 AS `code_zaka`,
  1 AS `statut`,
  1 AS `score_confiance`,
  1 AS `publie_le`,
  1 AS `photo_couverture` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `verifications`
--

DROP TABLE IF EXISTS `verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `verifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bien_id` int(11) NOT NULL,
  `type_verification` enum('identite_bailleur','titre_propriete','visite_agent','position_gps','descriptif_complet') NOT NULL,
  `points` int(11) NOT NULL,
  `verifie_par` int(11) NOT NULL,
  `verifie_le` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_bien_verification` (`bien_id`,`type_verification`),
  KEY `fk_verif_admin` (`verifie_par`),
  CONSTRAINT `fk_verif_admin` FOREIGN KEY (`verifie_par`) REFERENCES `utilisateurs` (`id`),
  CONSTRAINT `fk_verif_bien` FOREIGN KEY (`bien_id`) REFERENCES `biens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_verif_points` CHECK (`points` > 0 and `points` <= 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_recalcul_score_insert`
AFTER INSERT ON `verifications`
FOR EACH ROW
BEGIN
    DECLARE nouveau_score INT;
    SELECT LEAST(SUM(points), 100) INTO nouveau_score FROM `verifications` WHERE `bien_id` = NEW.bien_id;
    UPDATE `biens` SET `score_confiance` = nouveau_score WHERE `id` = NEW.bien_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_recalcul_score_delete`
AFTER DELETE ON `verifications`
FOR EACH ROW
BEGIN
    DECLARE nouveau_score INT;
    SELECT COALESCE(LEAST(SUM(points), 100), 0) INTO nouveau_score FROM `verifications` WHERE `bien_id` = OLD.bien_id;
    UPDATE `biens` SET `score_confiance` = nouveau_score WHERE `id` = OLD.bien_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `visites_video`
--

DROP TABLE IF EXISTS `visites_video`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `visites_video` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` int(11) NOT NULL,
  `agent_id` int(11) DEFAULT NULL,
  `bien_id` int(11) NOT NULL,
  `statut` enum('demandee','acceptee','realisee','validee','refusee','annulee') NOT NULL DEFAULT 'demandee',
  `date_souhaitee` date NOT NULL,
  `instructions` text DEFAULT NULL,
  `video_chemin` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `commentaire_agent` text DEFAULT NULL,
  `latitude_agent` decimal(10,8) DEFAULT NULL,
  `longitude_agent` decimal(11,8) DEFAULT NULL,
  `demandee_le` datetime NOT NULL DEFAULT current_timestamp(),
  `acceptee_le` datetime DEFAULT NULL,
  `realisee_le` datetime DEFAULT NULL,
  `decision_le` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_visites_agent` (`agent_id`),
  KEY `fk_visites_bien` (`bien_id`),
  KEY `idx_visites_statut` (`statut`),
  KEY `idx_visites_client_bien` (`client_id`,`bien_id`),
  CONSTRAINT `fk_visites_agent` FOREIGN KEY (`agent_id`) REFERENCES `utilisateurs` (`id`),
  CONSTRAINT `fk_visites_bien` FOREIGN KEY (`bien_id`) REFERENCES `biens` (`id`),
  CONSTRAINT `fk_visites_client` FOREIGN KEY (`client_id`) REFERENCES `utilisateurs` (`id`),
  CONSTRAINT `chk_visite_video_livree` CHECK (`statut` not in ('realisee','validee','refusee') or `video_chemin` is not null or `video_url` is not null),
  CONSTRAINT `chk_visite_agent_requis` CHECK (`statut` not in ('acceptee','realisee','validee','refusee') or `agent_id` is not null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping routines for database 'fasozaka'
--

--
-- Current Database: `fasozaka`
--

USE `fasozaka`;

--
-- Final view structure for view `v_catalogue`
--

/*!50001 DROP VIEW IF EXISTS `v_catalogue`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = latin1 */;
/*!50001 SET character_set_results     = latin1 */;
/*!50001 SET collation_connection      = latin1_swedish_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_catalogue` AS select `b`.`id` AS `id`,`b`.`proprietaire_id` AS `proprietaire_id`,`b`.`quartier_id` AS `quartier_id`,`q`.`nom` AS `quartier_nom`,`q`.`ville` AS `quartier_ville`,`b`.`titre` AS `titre`,`b`.`description` AS `description`,`b`.`categorie` AS `categorie`,`b`.`operation` AS `operation`,`b`.`typologie` AS `typologie`,`b`.`standing` AS `standing`,`b`.`surface_m2` AS `surface_m2`,`b`.`est_lotie` AS `est_lotie`,`b`.`prix_xof` AS `prix_xof`,`b`.`caution_xof` AS `caution_xof`,`b`.`caracteristiques` AS `caracteristiques`,`b`.`reperes` AS `reperes`,`b`.`latitude` AS `latitude`,`b`.`longitude` AS `longitude`,`b`.`code_zaka` AS `code_zaka`,`b`.`statut` AS `statut`,`b`.`score_confiance` AS `score_confiance`,`b`.`publie_le` AS `publie_le`,coalesce(`p`.`chemin`,'assets/img/default-bien.jpg') AS `photo_couverture` from ((`biens` `b` join `quartiers` `q` on(`b`.`quartier_id` = `q`.`id`)) left join `photos_biens` `p` on(`b`.`id` = `p`.`bien_id` and `p`.`est_couverture` = 1)) where `b`.`statut` = 'publie' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-11-15 23:39:30

-- ===== DONNÉES DE RÉFÉRENCE (SEEDS) =====
-- Quartiers et compte administrateur initial

/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-11.4.9-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: fasozaka
-- ------------------------------------------------------
-- Server version	11.4.9-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Dumping data for table `quartiers`
--

LOCK TABLES `quartiers` WRITE;
/*!40000 ALTER TABLE `quartiers` DISABLE KEYS */;
INSERT INTO `quartiers` VALUES
(2,'Zogona','Ouagadougou',12.37890000,-1.50230000,'2026-11-15 23:37:09'),
(3,'Ouaga 2000','Ouagadougou',12.30210000,-1.51240000,'2026-11-15 23:37:09'),
(4,'Gounghin','Ouagadougou',12.35670000,-1.54320000,'2026-11-15 23:37:09'),
(5,'Kalgondin','Ouagadougou',12.34120000,-1.51890000,'2026-11-15 23:37:09'),
(6,'Somgande','Ouagadougou',12.40890000,-1.48760000,'2026-11-15 23:37:09'),
(7,'Dassasgho','Ouagadougou',12.37120000,-1.48210000,'2026-11-15 23:37:09'),
(8,'Pissy','Ouagadougou',12.33980000,-1.57120000,'2026-11-15 23:37:09'),
(9,'Tampouy','Ouagadougou',12.41230000,-1.54890000,'2026-11-15 23:37:09'),
(10,'Koko','Bobo-Dioulasso',11.17890000,-4.29870000,'2026-11-15 23:37:09'),
(11,'Bindougousso','Bobo-Dioulasso',11.19210000,-4.31240000,'2026-11-15 23:37:09');
/*!40000 ALTER TABLE `quartiers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `utilisateurs`
--

LOCK TABLES `utilisateurs` WRITE;
/*!40000 ALTER TABLE `utilisateurs` DISABLE KEYS */;
INSERT INTO `utilisateurs` VALUES
(2,'Administrateur','FasoZaka','+22670000001','admin@fasozaka.bf','$2y$12$2X8v.9bqGm6.Z3fJq9WgoeQ5kL1Fqn9zY2gHk3yP4mL5sN6oP7qRS','admin','Ouagadougou',1,0,NULL,'2026-11-15 23:37:09','2026-11-15 23:37:09');
/*!40000 ALTER TABLE `utilisateurs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-11-15 23:39:30
