
DELIMITER //

-- 1. LISTAR TODAS LAS HABITACIONES
CREATE PROCEDURE sp_listar_habitaciones()
BEGIN
    SELECT
        h.id,
        h.tipo_habitacion_id,
        t.nombre AS tipo_habitacion,
        h.numero,
        h.capacidad,
        h.precio,
        h.descripcion,
        h.estado,
        h.created_at,
        h.updated_at
    FROM habitaciones h
    INNER JOIN tipos_habitacion t
        ON h.tipo_habitacion_id = t.id
    ORDER BY h.numero ASC;
END //


-- 2. OBTENER UNA HABITACIÓN POR ID
CREATE PROCEDURE sp_obtener_habitacion(
    IN p_id BIGINT UNSIGNED
)
BEGIN
    SELECT
        h.id,
        h.tipo_habitacion_id,
        t.nombre AS tipo_habitacion,
        h.numero,
        h.capacidad,
        h.precio,
        h.descripcion,
        h.estado
    FROM habitaciones h
    INNER JOIN tipos_habitacion t
        ON h.tipo_habitacion_id = t.id
    WHERE h.id = p_id;
END //


-- 3. REGISTRAR UNA HABITACIÓN
CREATE PROCEDURE sp_registrar_habitacion(
    IN p_tipo_habitacion_id BIGINT UNSIGNED,
    IN p_numero VARCHAR(20),
    IN p_capacidad INT,
    IN p_precio DECIMAL(10,2),
    IN p_descripcion TEXT,
    IN p_estado VARCHAR(255)
)
BEGIN
    INSERT INTO habitaciones (
        tipo_habitacion_id,
        numero,
        capacidad,
        precio,
        descripcion,
        estado,
        created_at,
        updated_at
    )
    VALUES (
        p_tipo_habitacion_id,
        p_numero,
        p_capacidad,
        p_precio,
        p_descripcion,
        p_estado,
        NOW(),
        NOW()
    );
END //


-- 4. ACTUALIZAR UNA HABITACIÓN
CREATE PROCEDURE sp_actualizar_habitacion(
    IN p_id BIGINT UNSIGNED,
    IN p_tipo_habitacion_id BIGINT UNSIGNED,
    IN p_numero VARCHAR(20),
    IN p_capacidad INT,
    IN p_precio DECIMAL(10,2),
    IN p_descripcion TEXT,
    IN p_estado VARCHAR(255)
)
BEGIN
    UPDATE habitaciones
    SET
        tipo_habitacion_id = p_tipo_habitacion_id,
        numero = p_numero,
        capacidad = p_capacidad,
        precio = p_precio,
        descripcion = p_descripcion,
        estado = p_estado,
        updated_at = NOW()
    WHERE id = p_id;
END //


-- 5. ELIMINAR UNA HABITACIÓN
CREATE PROCEDURE sp_eliminar_habitacion(
    IN p_id BIGINT UNSIGNED
)
BEGIN
    IF EXISTS (
        SELECT 1
        FROM reservas
        WHERE habitacion_id = p_id
    ) THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'No se puede eliminar la habitacion porque tiene reservas asociadas';

    ELSE

        DELETE FROM habitaciones
        WHERE id = p_id;

    END IF;
END //


-- 6. CONSULTAR ESTADÍSTICAS DE HABITACIONES
CREATE PROCEDURE sp_estadisticas_habitaciones()
BEGIN
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(estado = 'disponible'), 0) AS disponibles,
        COALESCE(SUM(estado = 'ocupada'), 0) AS ocupadas,
        COALESCE(SUM(estado = 'mantenimiento'), 0) AS mantenimiento
    FROM habitaciones;
END //

DELIMITER ;
