USE `marea`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_registrar_reserva`$$
CREATE PROCEDURE `sp_registrar_reserva`(
    IN p_user_id BIGINT UNSIGNED,
    IN p_habitacion_id BIGINT UNSIGNED,
    IN p_fecha_entrada DATE,
    IN p_fecha_salida DATE,
    IN p_adultos INT UNSIGNED,
    IN p_ninos INT UNSIGNED
)
BEGIN
    DECLARE v_precio DECIMAL(10,2);
    DECLARE v_capacidad INT UNSIGNED;
    DECLARE v_estado_hab VARCHAR(30);
    DECLARE v_noches INT;
    DECLARE v_total DECIMAL(10,2);
    DECLARE v_conflictos INT DEFAULT 0;
    DECLARE v_reserva_id BIGINT UNSIGNED;

    IF p_fecha_entrada IS NULL OR p_fecha_salida IS NULL OR p_fecha_salida <= p_fecha_entrada THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La fecha de salida debe ser posterior a la fecha de entrada.';
    END IF;

    IF p_adultos < 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Debe haber al menos 1 adulto.';
    END IF;

    SELECT precio, capacidad, estado
    INTO v_precio, v_capacidad, v_estado_hab
    FROM `habitaciones`
    WHERE id = p_habitacion_id
    LIMIT 1;

    IF v_precio IS NULL OR LOWER(v_estado_hab) = 'mantenimiento' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La habitación seleccionada no existe o no está disponible.';
    END IF;

    IF (p_adultos + p_ninos) > v_capacidad THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La cantidad de huéspedes supera la capacidad de la habitación.';
    END IF;

    SELECT COUNT(*)
    INTO v_conflictos
    FROM `reservas`
    WHERE habitacion_id = p_habitacion_id
      AND LOWER(estado) <> 'cancelada'
      AND p_fecha_entrada < fecha_salida
      AND p_fecha_salida > fecha_entrada;

    IF v_conflictos > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La habitación ya está reservada en las fechas seleccionadas.';
    END IF;

    SET v_noches = DATEDIFF(p_fecha_salida, p_fecha_entrada);
    SET v_total = v_noches * v_precio;

    INSERT INTO `reservas` (
        `user_id`,
        `habitacion_id`,
        `fecha_entrada`,
        `fecha_salida`,
        `adultos`,
        `ninos`,
        `total`,
        `estado`,
        `created_at`,
        `updated_at`
    ) VALUES (
        p_user_id,
        p_habitacion_id,
        p_fecha_entrada,
        p_fecha_salida,
        p_adultos,
        p_ninos,
        v_total,
        'pendiente',
        NOW(),
        NOW()
    );

    SET v_reserva_id = LAST_INSERT_ID();

    SELECT
        r.id,
        r.user_id,
        u.name AS cliente_nombre,
        u.email AS cliente_email,
        r.habitacion_id,
        h.numero AS habitacion_numero,
        th.nombre AS tipo_habitacion,
        h.precio,
        r.fecha_entrada,
        r.fecha_salida,
        r.adultos,
        r.ninos,
        DATEDIFF(r.fecha_salida, r.fecha_entrada) AS noches,
        r.total,
        r.estado,
        r.created_at
    FROM `reservas` r
    INNER JOIN `users` u ON u.id = r.user_id
    INNER JOIN `habitaciones` h ON h.id = r.habitacion_id
    INNER JOIN `tipos_habitacion` th ON th.id = h.tipo_habitacion_id
    WHERE r.id = v_reserva_id;
END$$

DELIMITER ;