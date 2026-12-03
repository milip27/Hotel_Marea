DROP PROCEDURE IF EXISTS `resumen_resenas`;

DELIMITER $$
CREATE PROCEDURE `resumen_resenas`()
BEGIN
    SELECT COUNT(*) AS total,
           COALESCE(ROUND(AVG(calificacion), 1), 0) AS promedio,
           COALESCE(SUM(calificacion >= 4), 0) AS positivas
    FROM resenas;
END$$
DELIMITER ;
