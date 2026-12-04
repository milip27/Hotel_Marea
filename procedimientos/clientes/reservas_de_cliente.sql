DROP PROCEDURE IF EXISTS `reservas_de_cliente`;

DELIMITER $$
CREATE PROCEDURE `reservas_de_cliente`(IN p_id BIGINT UNSIGNED)
BEGIN
    SELECT r.id, h.numero AS habitacion, t.nombre AS tipo,
           r.fecha_entrada, r.fecha_salida, r.total, r.estado
    FROM reservas r
    JOIN habitaciones h ON h.id = r.habitacion_id
    JOIN tipos_habitacion t ON t.id = h.tipo_habitacion_id
    WHERE r.user_id = p_id
    ORDER BY r.fecha_entrada DESC;
END$$
DELIMITER ;