USE `marea`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_validar_disponibilidad_habitacion`$$
CREATE PROCEDURE `sp_validar_disponibilidad_habitacion`(
    IN p_habitacion_id BIGINT UNSIGNED,
    IN p_fecha_entrada DATE,
    IN p_fecha_salida DATE,
    OUT p_disponible TINYINT
)
BEGIN
    DECLARE v_conflictos INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_conflictos
    FROM `reservas` r
    WHERE r.habitacion_id = p_habitacion_id
      AND LOWER(r.estado) <> 'cancelada'
      AND p_fecha_entrada < r.fecha_salida
      AND p_fecha_salida > r.fecha_entrada;

    SET p_disponible = IF(v_conflictos = 0, 1, 0);
END$$

DELIMITER ;