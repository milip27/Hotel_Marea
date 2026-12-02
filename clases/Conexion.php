
<?php

require_once __DIR__ . '/../vendor/autoload.php';

// Cargar las variables del archivo .env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

class Conexion
{
    public function conectar()
    {
        $host = $_ENV['DB_HOST'];
        $dbname = $_ENV['DB_NAME'];
        $usuario = $_ENV['DB_USER'];
$password = $_ENV['DB_PASSWORD'] ?? $_ENV['DB_PASS'] ?? '';
        try {
            $conexion = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $usuario,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

            return $conexion;

        } catch (PDOException $e) {
            error_log("Error de conexión: " . $e->getMessage());
            throw new RuntimeException("No se pudo conectar con la base de datos.");
        }
    }
}
