DROP PROCEDURE IF EXISTS `resumen_clientes`;

DELIMITER $$
CREATE PROCEDURE `resumen_clientes`()
BEGIN
    SELECT COUNT(*) AS total,
           COALESCE(SUM(created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS nuevos
    FROM users
    WHERE rol = 'cliente';
END$$
DELIMITER ;
