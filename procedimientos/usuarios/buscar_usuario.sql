DROP PROCEDURE IF EXISTS `buscar_usuario`;

DELIMITER $$
CREATE PROCEDURE `buscar_usuario`(IN p_correo VARCHAR(255))
BEGIN
    SELECT id, name, email, password, rol
    FROM users
    WHERE email = p_correo COLLATE utf8mb4_unicode_ci
    LIMIT 1;
END$$
DELIMITER ;