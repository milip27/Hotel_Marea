DROP PROCEDURE IF EXISTS `eliminar_resena`;

DELIMITER $$
CREATE PROCEDURE `eliminar_resena`(IN p_id BIGINT UNSIGNED)
BEGIN
    DELETE FROM resenas WHERE id = p_id;

    SELECT ROW_COUNT() AS eliminadas;
END$$
DELIMITER ;
