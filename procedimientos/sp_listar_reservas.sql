USE `marea`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_listar_reservas`$$
CREATE PROCEDURE `sp_listar_reservas`(
    IN p_busqueda VARCHAR(150),
    IN p_estado VARCHAR(30)
)
BEGIN
    SELECT
        r.id,
        r.user_id,
        u.name AS cliente_nombre,
        u.email AS cliente_email,
        r.habitacion_id,
        h.numero AS habitacion_numero,
        th.nombre AS tipo_habitacion,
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
    WHERE (p_estado IS NULL OR p_estado = '' OR LOWER(r.estado) = LOWER(p_estado))
      AND (
          p_busqueda IS NULL OR p_busqueda = '' OR
          CAST(r.id AS CHAR) LIKE CONCAT('%', p_busqueda, '%') OR
          u.name LIKE CONCAT('%', p_busqueda, '%') OR
          u.email LIKE CONCAT('%', p_busqueda, '%') OR
          h.numero LIKE CONCAT('%', p_busqueda, '%') OR
          th.nombre LIKE CONCAT('%', p_busqueda, '%')
      )
    ORDER BY r.id DESC;
END$$

DELIMITER ;