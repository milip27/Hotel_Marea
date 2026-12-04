DROP PROCEDURE IF EXISTS `resenas_de_cliente`;

DELIMITER $$
CREATE PROCEDURE `resenas_de_cliente`(IN p_user_id BIGINT UNSIGNED)
BEGIN
    SELECT reserva_id, calificacion, comentario, created_at
    FROM resenas
    WHERE user_id = p_user_id
    ORDER BY created_at DESC;
END$$
DELIMITER ;
