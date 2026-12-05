USE `marea`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_listar_reservas_cliente`$$

CREATE PROCEDURE `sp_listar_reservas_cliente`(
    IN p_user_id BIGINT UNSIGNED
)
BEGIN
    SELECT
        r.id,
        r.user_id,
        h.numero AS habitacion_numero,
        th.nombre AS tipo_habitacion,
        r.fecha_entrada,
        r.fecha_salida,
        r.adultos,
        r.ninos,
        DATEDIFF(r.fecha_salida, r.fecha_entrada) AS noches,
        r.total,
        r.estado,
        r.created_at,
        re.id AS resena_id
    FROM reservas r
    INNER JOIN habitaciones h
        ON h.id = r.habitacion_id
    INNER JOIN tipos_habitacion th
        ON th.id = h.tipo_habitacion_id
    LEFT JOIN resenas re
        ON re.reserva_id = r.id
    WHERE r.user_id = p_user_id
    ORDER BY r.id DESC;
END$$

DELIMITER ;