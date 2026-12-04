USE `marea`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_cancelar_reserva`$$
CREATE PROCEDURE `sp_cancelar_reserva`(
    IN p_reserva_id BIGINT UNSIGNED
)
BEGIN
    DECLARE v_estado_actual VARCHAR(30);

    SELECT estado
    INTO v_estado_actual
    FROM `reservas`
    WHERE id = p_reserva_id
    LIMIT 1;

    IF v_estado_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La reservación no existe.';
    END IF;

    IF LOWER(v_estado_actual) = 'cancelada' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La reservación ya está cancelada.';
    END IF;

    UPDATE `reservas`
    SET `estado` = 'cancelada',
        `updated_at` = NOW()
    WHERE id = p_reserva_id;
END$$

DELIMITER ;