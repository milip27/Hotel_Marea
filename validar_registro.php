<?php
// Inicia sesion y/o recupera una sesion existente
session_start();

// Incluir el archivo de Conexion.php
require './clases/Conexion.php';

// Si no llegan los datos por POST, nos manda al registro.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: registro.php");
    exit;
}

$nombre = trim($_POST['name'] ?? '');
$correo = trim($_POST['email'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$password = $_POST['password'] ?? '';
$confirmar = $_POST['password_confirmation'] ?? '';
$terminos = isset($_POST['terminos']);

// aqui se guardan los mensajes de error
$errores = [];

if ($nombre === '') {
    $errores[] = 'Escribe tu nombre completo.';
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El correo no tiene un formato válido.';
}

// el telefono es opcional, pero si lo escriben tiene que ser valido
if ($telefono !== '') {

    // solo se permiten numeros, espacios, guiones, parentesis y el +
    if (!preg_match('/^[0-9\s\+\-\(\)]+$/', $telefono)) {
        $errores[] = 'El teléfono solo puede llevar números.';
    } else {
        // nos quedamos unicamente con los digitos
        $soloNumeros = preg_replace('/\D/', '', $telefono);

        // si viene con la lada de Mexico (52), se la quitamos
        if (strlen($soloNumeros) === 12 && substr($soloNumeros, 0, 2) === '52') {
            $soloNumeros = substr($soloNumeros, 2);
        }

        if (strlen($soloNumeros) !== 10) {
            $errores[] = 'El teléfono debe tener 10 dígitos.';
        } else {
            // se guarda solo con los 10 numeros
            $telefono = $soloNumeros;
        }
    }
}

if (strlen($password) < 8) {
    $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
}
if ($password !== $confirmar) {
    $errores[] = 'Las contraseñas no coinciden.';
}
if (!$terminos) {
    $errores[] = 'Debes aceptar los términos y condiciones.';
}

// creacion de una instancia de la clase de conexion
$db = new Conexion();

// llamamos al metodo conectar() del archivo Conexion.php
$conn = $db->conectar();

// si no hay errores, revisamos que el correo no exista
if (!$errores) {
    $sql_Buscar = "CALL buscar_usuario(:correo)";
    $stmt_Buscar = $conn->prepare($sql_Buscar);
    $stmt_Buscar->bindParam(':correo', $correo, PDO::PARAM_STR);
    $stmt_Buscar->execute();
    $existe = $stmt_Buscar->fetch(PDO::FETCH_ASSOC);
    $stmt_Buscar->closeCursor();

    if ($existe) {
        $errores[] = 'Ese correo ya está registrado.';
    }
}

// si hubo errores, regresamos al registro.php con los mensajes
if ($errores) {
    $_SESSION['errores'] = $errores;
    $_SESSION['viejo'] = ['name' => $nombre, 'email' => $correo, 'telefono' => $telefono];

    header("Location: registro.php");
    exit;
}

// password_hash convierte la contraseña en un hash seguro
$hash = password_hash($password, PASSWORD_DEFAULT);
// si el telefono viene vacio se guarda como null
$telefono = $telefono === '' ? null : $telefono;
// todos los que se registran por aqui son clientes
$rol = 'cliente';

// procedimiento almacenado para insertar el usuario
$sql_Insertar = "CALL insertar_usuario(:nombre, :correo, :telefono, :password, :rol)";
$stmt_Insertar = $conn->prepare($sql_Insertar);
$stmt_Insertar->bindParam(':nombre', $nombre, PDO::PARAM_STR);
$stmt_Insertar->bindParam(':correo', $correo, PDO::PARAM_STR);
$stmt_Insertar->bindParam(':telefono', $telefono, PDO::PARAM_STR);
$stmt_Insertar->bindParam(':password', $hash, PDO::PARAM_STR);
$stmt_Insertar->bindParam(':rol', $rol, PDO::PARAM_STR);
$stmt_Insertar->execute();

// el procedimiento devuelve el id del usuario nuevo en la columna nuevo_id
$resultado = $stmt_Insertar->fetch(PDO::FETCH_ASSOC);
$stmt_Insertar->closeCursor();
$idUsuario = $resultado['nuevo_id'];

// Guardamos los datos del usuario en la sesion
session_regenerate_id(true);
$_SESSION['id'] = $idUsuario;
$_SESSION['correo'] = $correo;
$_SESSION['nombre'] = $nombre;
$_SESSION['rol'] = $rol;

// si venia de reservar, lo regresamos ahi; si no, al inicio
$destino = $_SESSION['volver_a'] ?? 'index.php';
unset($_SESSION['volver_a']);

header("Location: " . $destino);
exit;
?>