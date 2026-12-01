
-- ============================================
-- PROCEDIMIENTOS ALMACENADOS
-- MÓDULO: TIPOS DE HABITACIÓN
-- BASE DE DATOS: MAREA
-- ============================================

DELIMITER //

-- 1. LISTAR TIPOS DE HABITACIÓN
CREATE PROCEDURE sp_listar_tipos_habitacion()
BEGIN
    SELECT *
    FROM tipos_habitacion
    ORDER BY id DESC;
END //

-- 2. OBTENER UN TIPO DE HABITACIÓN POR ID
CREATE PROCEDURE sp_obtener_tipo_habitacion(
    IN p_id BIGINT
)
BEGIN
    SELECT *
    FROM tipos_habitacion
    WHERE id = p_id;
END //

-- 3. REGISTRAR UN TIPO DE HABITACIÓN
CREATE PROCEDURE sp_registrar_tipo_habitacion(
    IN p_nombre VARCHAR(100),
    IN p_descripcion TEXT
)
BEGIN
    INSERT INTO tipos_habitacion (
        nombre,
        descripcion,
        created_at,
        updated_at
    )
    VALUES (
        p_nombre,
        p_descripcion,
        NOW(),
        NOW()
    );
END //

-- 4. ACTUALIZAR UN TIPO DE HABITACIÓN
CREATE PROCEDURE sp_actualizar_tipo_habitacion(
    IN p_id BIGINT,
    IN p_nombre VARCHAR(100),
    IN p_descripcion TEXT
)
BEGIN
    UPDATE tipos_habitacion
    SET nombre = p_nombre,
        descripcion = p_descripcion,
        updated_at = NOW()
    WHERE id = p_id;
END //

-- 5. ELIMINAR UN TIPO DE HABITACIÓN
CREATE PROCEDURE sp_eliminar_tipo_habitacion(
    IN p_id BIGINT
)
BEGIN
    IF EXISTS (
        SELECT 1
        FROM habitaciones
        WHERE tipo_habitacion_id = p_id
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede eliminar porque existen habitaciones asociadas';
    ELSE
        DELETE FROM tipos_habitacion
        WHERE id = p_id;
    END IF;
END //

DELIMITER ;
