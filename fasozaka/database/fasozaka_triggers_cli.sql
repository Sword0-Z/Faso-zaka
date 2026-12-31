-- Généré à partir de fasozaka_triggers.sql : version utilisable avec  mariadb --delimiter=$$
-- =============================================================================
-- FasoZaka — Déclencheurs (Triggers) d'intégrité métier
-- Compatible MariaDB 10.5+ / MySQL 8+ — Sans DELIMITER (exécution directe CLI)
-- =============================================================================

USE `fasozaka`$$

-- Déclencheur 1 : Plafond strict de 8 photos par bien (règle BIE-04)
DROP TRIGGER IF EXISTS `trg_photos_max_8`$$
CREATE TRIGGER `trg_photos_max_8`
BEFORE INSERT ON `photos_biens`
FOR EACH ROW
BEGIN
    DECLARE total_photos INT;
    SELECT COUNT(*) INTO total_photos FROM `photos_biens` WHERE `bien_id` = NEW.bien_id;
    IF total_photos >= 8 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'BIE-04: Un bien ne peut pas comporter plus de 8 photographies.';
    END IF;
END$$

-- Déclencheur 2 : Immutabilité du journal — Interdiction de mise à jour (règle SEC-01)
DROP TRIGGER IF EXISTS `trg_journal_no_update`$$
CREATE TRIGGER `trg_journal_no_update`
BEFORE UPDATE ON `journal_actions`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' 
    SET MESSAGE_TEXT = 'SEC-01: Le journal des actions est immuable. Modification interdite.';
END$$

-- Déclencheur 3 : Immutabilité du journal — Interdiction de suppression (règle SEC-01)
DROP TRIGGER IF EXISTS `trg_journal_no_delete`$$
CREATE TRIGGER `trg_journal_no_delete`
BEFORE DELETE ON `journal_actions`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' 
    SET MESSAGE_TEXT = 'SEC-01: Le journal des actions est immuable. Suppression interdite.';
END$$

-- Déclencheur 4 : Immutabilité des paiements réussis — Interdiction de suppression (données financières)
DROP TRIGGER IF EXISTS `trg_paiements_no_delete`$$
CREATE TRIGGER `trg_paiements_no_delete`
BEFORE DELETE ON `paiements`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' 
    SET MESSAGE_TEXT = 'PAY: Les enregistrements de paiement ne peuvent pas être supprimés (conservation des données financières).';
END$$

-- Déclencheur 5 : Recalcul automatique du score de confiance après insertion/màj d'une vérification
DROP TRIGGER IF EXISTS `trg_recalcul_score_insert`$$
CREATE TRIGGER `trg_recalcul_score_insert`
AFTER INSERT ON `verifications`
FOR EACH ROW
BEGIN
    DECLARE nouveau_score INT;
    SELECT LEAST(SUM(points), 100) INTO nouveau_score 
    FROM `verifications` 
    WHERE `bien_id` = NEW.bien_id;
    UPDATE `biens` SET `score_confiance` = nouveau_score WHERE `id` = NEW.bien_id;
END$$

-- Déclencheur 6 : Recalcul automatique du score de confiance après suppression d'une vérification
DROP TRIGGER IF EXISTS `trg_recalcul_score_delete`$$
CREATE TRIGGER `trg_recalcul_score_delete`
AFTER DELETE ON `verifications`
FOR EACH ROW
BEGIN
    DECLARE nouveau_score INT;
    SELECT COALESCE(LEAST(SUM(points), 100), 0) INTO nouveau_score 
    FROM `verifications` 
    WHERE `bien_id` = OLD.bien_id;
    UPDATE `biens` SET `score_confiance` = nouveau_score WHERE `id` = OLD.bien_id;
END$$

-- Déclencheur 7 : Création automatique d'une actualité "nouveau_bien" lors de la publication
DROP TRIGGER IF EXISTS `trg_actualite_publication`$$
CREATE TRIGGER `trg_actualite_publication`
AFTER UPDATE ON `biens`
FOR EACH ROW
BEGIN
    IF NEW.statut = 'publie' AND OLD.statut != 'publie' THEN
        INSERT INTO `actualites` (`auteur_id`, `bien_id`, `type_actualite`, `titre`, `contenu`, `est_publie`, `publie_le`)
        VALUES (
            NEW.proprietaire_id,
            NEW.id,
            'nouveau_bien',
            CONCAT('Nouveau bien disponible : ', NEW.titre),
            CONCAT('Un nouveau bien vient d\'être publié dans le quartier. Référence Code Zaka : ', NEW.code_zaka, '. Consultez la fiche complète pour plus de détails.'),
            1,
            NOW()
        );
    END IF;
END$$
