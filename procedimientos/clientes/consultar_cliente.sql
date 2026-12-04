DROP PROCEDURE IF EXISTS `consultar_cliente`;

DELIMITER $$
CREATE PROCEDURE `consultar_cliente`(IN p_id BIGINT UNSIGNED)
BEGIN
    SELECT u.id, u.name, u.email, u.telefono, u.created_at,
           COUNT(r.id) AS total_reservas
    FROM users u
    LEFT JOIN reservas r ON r.user_id = u.id
    WHERE u.id = p_id AND u.rol = 'cliente'
    GROUP BY u.id, u.name, u.email, u.telefono, u.created_at;
END$$
DELIMITER ;