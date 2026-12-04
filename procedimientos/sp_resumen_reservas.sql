USE `marea`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_resumen_reservas`$$
CREATE PROCEDURE `sp_resumen_reservas`()
BEGIN
    SELECT
        COUNT(*) AS total_reservas,
        SUM(CASE WHEN LOWER(estado) = 'confirmada' THEN 1 ELSE 0 END) AS confirmadas,
        SUM(CASE WHEN LOWER(estado) = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
        SUM(CASE WHEN LOWER(estado) = 'cancelada' THEN 1 ELSE 0 END) AS canceladas
    FROM `reservas`;
END$$

DELIMITER ;