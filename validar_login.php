<?php
// Inicia sesion y/o recupera una sesion existente
// Tambien permite guardar datos de un usuario
session_start();

// Incluir el archivo de Conexion.php
require './clases/Conexion.php';

// Si no llegan los datos por POST, nos manda al login.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Redirige al login.php
    header("Location: login.php");
    // Detiene la ejecucion del resto del codigo
    exit;
}

// ?? Significa "Si el valor no existe o es null, usa el valor de la derecha"
$correo = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// creacion de una instancia de la clase de conexion
$db = new Conexion();

// llamamos al metodo conectar() del archivo Conexion.php
$conn = $db->conectar();

// consulta para buscar un usuario por su correo
$sql_Login = "SELECT id, name, email, password, rol FROM users WHERE email = :correo LIMIT 1";
// prepare() prepara la consulta para ejecutarla
$stmt_Login = $conn->prepare($sql_Login);
// bindParam vincula una variable con un parametro en la consulta
$stmt_Login->bindParam(':correo', $correo, PDO::PARAM_STR);
// execute() ejecuta la consulta preparada
$stmt_Login->execute();
// se obtiene la fila como un arreglo asociativo
$user = $stmt_Login->fetch(PDO::FETCH_ASSOC);
// closeCursor() libera el resultado actual
$stmt_Login->closeCursor();

// comprueba si se encontro el usuario y si la contraseña coincide con el hash
if ($user && password_verify($password, $user['password'])) {

    // genera un nuevo id de sesion para evitar robo de sesion
    session_regenerate_id(true);

    // Guardamos los datos del usuario en la sesion
    $_SESSION['id'] = $user['id'];
    $_SESSION['correo'] = $user['email'];
    $_SESSION['nombre'] = $user['name'];
    $_SESSION['rol'] = $user['rol'];

    // Redirigir según el rol del usuario
    if ($_SESSION['rol'] === 'administrador') {
        // el administrador va al panel
        header("Location: admin/dashboard.php");
    } else {
        // el cliente regresa a donde iba (por ejemplo, a reservar) o al inicio
        $destino = $_SESSION['volver_a'] ?? 'index.php';
        unset($_SESSION['volver_a']);
        header("Location: " . $destino);
    }
    exit;

} else {
    // Si no coincide, guardamos el mensaje para mostrarlo en login.php
    $_SESSION['errores'] = ['Las credenciales no coinciden con nuestros registros.'];
    $_SESSION['viejo'] = ['email' => $correo];

    header("Location: login.php");
    exit;
}
?>