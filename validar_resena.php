<?php
// Inicia sesion y/o recupera una sesion existente
session_start();

// Incluir el archivo de Conexion.php
require __DIR__ . '/clases/Conexion.php';

// Si no llegan los datos por POST, nos manda al inicio
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Si no ha iniciado sesion, nos manda al login
if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$idUsuario = (int)$_SESSION['id'];
$idReserva = filter_input(INPUT_POST, 'reserva_id', FILTER_VALIDATE_INT);
$calificacion = filter_input(INPUT_POST, 'calificacion', FILTER_VALIDATE_INT);
$comentario = mb_substr(trim($_POST['comentario'] ?? ''), 0, 1000);

// sin reserva no hay a donde regresar
if (!$idReserva) {
    header("Location: index.php");
    exit;
}

// pagina del formulario a la que se regresa
$volver = 'resenar_clientes.php?reserva=' . $idReserva;

// aqui se guardan los mensajes de error
$errores = [];

if (!$calificacion || $calificacion < 1 || $calificacion > 5) {
    $errores[] = 'Elige una calificación de 1 a 5 estrellas.';
}

// si hubo errores, regresamos al formulario con los mensajes
if ($errores) {
    $_SESSION['errores'] = $errores;
    $_SESSION['viejo'] = ['calificacion' => $calificacion, 'comentario' => $comentario];

    header("Location: " . $volver);
    exit;
}

// si no escribio comentario se guarda como null
$comentario = $comentario === '' ? null : $comentario;

// creacion de una instancia de la clase de conexion
$db = new Conexion();

// llamamos al metodo conectar() del archivo Conexion.php
$conn = $db->conectar();

// procedimiento almacenado para insertar la resena
$sql_Insertar = "CALL insertar_resena(:usuario, :reserva, :calificacion, :comentario)";
$stmt_Insertar = $conn->prepare($sql_Insertar);
$stmt_Insertar->bindParam(':usuario', $idUsuario, PDO::PARAM_INT);
$stmt_Insertar->bindParam(':reserva', $idReserva, PDO::PARAM_INT);
$stmt_Insertar->bindParam(':calificacion', $calificacion, PDO::PARAM_INT);
$stmt_Insertar->bindParam(':comentario', $comentario, PDO::PARAM_STR);
$stmt_Insertar->execute();

// el procedimiento devuelve 'ok' o 'error' junto con un mensaje
$resultado = $stmt_Insertar->fetch(PDO::FETCH_ASSOC);
$stmt_Insertar->closeCursor();

if ($resultado['resultado'] === 'ok') {
    $_SESSION['exito'] = $resultado['mensaje'];
} else {
    $_SESSION['errores'] = [$resultado['mensaje']];
    $_SESSION['viejo'] = ['calificacion' => $calificacion, 'comentario' => $comentario];
}

header("Location: " . $volver);
exit;
?>