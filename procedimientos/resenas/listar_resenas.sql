DROP PROCEDURE IF EXISTS `listar_resenas`;

DELIMITER $$
CREATE PROCEDURE `listar_resenas`()
BEGIN
    SELECT r.id, u.name AS cliente, r.reserva_id,
           r.calificacion, r.comentario, r.created_at
    FROM resenas r
    JOIN users u ON u.id = r.user_id
    ORDER BY r.created_at DESC;
END$$
DELIMITER ;
