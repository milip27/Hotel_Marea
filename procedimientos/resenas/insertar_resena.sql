DROP PROCEDURE IF EXISTS `insertar_resena`;

DELIMITER $$
CREATE PROCEDURE `insertar_resena`(
    IN p_user_id BIGINT UNSIGNED,
    IN p_reserva_id BIGINT UNSIGNED,
    IN p_calificacion TINYINT UNSIGNED,
    IN p_comentario TEXT
)
BEGIN
    DECLARE v_valida INT DEFAULT 0;
    DECLARE v_existe INT DEFAULT 0;

    -- la reserva debe ser del cliente y estar confirmada
    SELECT COUNT(*) INTO v_valida
    FROM reservas
    WHERE id = p_reserva_id AND user_id = p_user_id AND estado = 'confirmada';

    -- solo se permite una reseña por reserva
    SELECT COUNT(*) INTO v_existe
    FROM resenas
    WHERE reserva_id = p_reserva_id;

    IF v_valida = 0 THEN
        SELECT 'error' AS resultado,
               'Solo puedes reseñar tus reservas confirmadas.' AS mensaje;
    ELSEIF v_existe > 0 THEN
        SELECT 'error' AS resultado,
               'Esta reserva ya tiene una reseña.' AS mensaje;
    ELSEIF p_calificacion < 1 OR p_calificacion > 5 THEN
        SELECT 'error' AS resultado,
               'La calificación debe ser de 1 a 5 estrellas.' AS mensaje;
    ELSE
        INSERT INTO resenas (user_id, reserva_id, calificacion, comentario, created_at, updated_at)
        VALUES (p_user_id, p_reserva_id, p_calificacion, p_comentario, NOW(), NOW());

        SELECT 'ok' AS resultado,
               'Gracias por compartir tu opinión.' AS mensaje;
    END IF;
END$$
DELIMITER ;
