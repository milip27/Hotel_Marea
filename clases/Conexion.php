<?php
require_once __DIR__ . '/../vendor/autoload.php';
//Es la configuracion de dotenv
//Le estamos diciendo al archivo .env
//que en la carpeta anterior se encuentra el archivo .env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');

//simplemente lee el archivo .env para usar las variables de entorno
$dotenv->load();


//crea la clase llamada Conexion
class Conexion {

    public function conectar() {
        //
            $usuario=$_ENV['DB_USER'];
            $password=$_ENV['DB_PASS'];
            $host=$_ENV['DB_HOST'];
            $dbname=$_ENV['DB_NAME'];

            $conexion= new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4",
             $usuario, $password,
             [
                //configurar manejo de errores 
                //ATTR_ERRMODE ->identifica la configuracion del manejo de errores 
                //ERRMODE_EXCEPTION -> indica que los errores se mostraran como excepciones

                PDO:: ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                //configurar obtencion de registros 
                //FETCH_ASSOC -> MUESTRA los resultados como un arreglo asociativo
                //ejemplo: {nombre => 'ejemplo', apaterno => 'ejemplo2', amaterno => 'ejemplo'}
                PDO:: ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,

                //controlar si PDO simula preparadas 
                //ATTR_EMULATE_PREPARES -> controla si PDO simula sentencias preparadas
                PDO:: ATTR_EMULATE_PREPARES=>false
             ]
             );
             return $conexion;
    }
}