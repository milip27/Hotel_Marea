DROP PROCEDURE IF EXISTS `listar_clientes`;

DELIMITER $$
CREATE PROCEDURE `listar_clientes`()
BEGIN
    SELECT u.id, u.name, u.email, u.telefono, u.created_at,
           COUNT(r.id) AS total_reservas
    FROM users u
    LEFT JOIN reservas r ON r.user_id = u.id
    WHERE u.rol = 'cliente'
    GROUP BY u.id, u.name, u.email, u.telefono, u.created_at
    ORDER BY u.id DESC;
END$$
DELIMITER ;

