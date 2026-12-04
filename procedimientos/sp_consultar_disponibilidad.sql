USE `marea`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_consultar_disponibilidad`$$
CREATE PROCEDURE `sp_consultar_disponibilidad`(
    IN p_fecha_entrada DATE,
    IN p_fecha_salida DATE,
    IN p_total_huespedes INT
)
BEGIN
    SELECT
        h.id,
        h.tipo_habitacion_id,
        th.nombre AS tipo_nombre,
        th.descripcion AS tipo_descripcion,
        h.numero,
        h.capacidad,
        h.precio,
        h.descripcion,
        h.estado
    FROM `habitaciones` h
    INNER JOIN `tipos_habitacion` th ON th.id = h.tipo_habitacion_id
    WHERE LOWER(h.estado) <> 'mantenimiento'
      AND h.capacidad >= p_total_huespedes
      AND NOT EXISTS (
          SELECT 1
          FROM `reservas` r
          WHERE r.habitacion_id = h.id
            AND LOWER(r.estado) <> 'cancelada'
            AND p_fecha_entrada < r.fecha_salida
            AND p_fecha_salida > r.fecha_entrada
      )
    ORDER BY h.precio ASC, h.numero ASC;
END$$

DELIMITER ;