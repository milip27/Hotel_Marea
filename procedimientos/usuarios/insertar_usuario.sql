DROP PROCEDURE IF EXISTS `insertar_usuario`;

DELIMITER $$
CREATE PROCEDURE `insertar_usuario`(
    IN p_nombre VARCHAR(255),
    IN p_correo VARCHAR(255),
    IN p_telefono VARCHAR(20),
    IN p_password VARCHAR(255),
    IN p_rol VARCHAR(255)
)
BEGIN
    INSERT INTO users (name, email, telefono, password, rol, created_at, updated_at)
    VALUES (p_nombre, p_correo, p_telefono, p_password, p_rol, NOW(), NOW());

    SELECT LAST_INSERT_ID() AS nuevo_id;
END$$
DELIMITER ;