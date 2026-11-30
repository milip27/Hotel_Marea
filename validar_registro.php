
<?php
session_start();

require_once __DIR__ . '/clases/Conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: registro.php');
    exit();
}

$nombre = trim($_POST['name'] ?? '');
$correo = trim($_POST['email'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$password = $_POST['password'] ?? '';
$passwordConfirmacion = $_POST['password_confirmation'] ?? '';
$terminos = $_POST['terminos'] ?? '';

$errores = [];

if ($nombre === '') {
    $errores[] = 'El nombre es obligatorio.';
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El correo electrónico no es válido.';
}

if (strlen($password) < 8) {
    $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
}

if ($password !== $passwordConfirmacion) {
    $errores[] = 'Las contraseñas no coinciden.';
}

if ($terminos !== '1') {
    $errores[] = 'Debes aceptar los términos y condiciones.';
}

if (!empty($errores)) {
    $_SESSION['error_registro'] = implode(' ', $errores);
    header('Location: registro.php');
    exit();
}

try {
    $conexion = (new Conexion())->conectar();

    $consulta = $conexion->prepare(
        "SELECT id FROM users WHERE email = :email LIMIT 1"
    );

    $consulta->execute(['email' => $correo]);

    if ($consulta->fetch()) {
        $_SESSION['error_registro'] = 'Este correo ya está registrado.';
        header('Location: registro.php');
        exit();
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insertar = $conexion->prepare(
        "INSERT INTO users (name, email, telefono, password, rol, created_at, updated_at)
         VALUES (:name, :email, :telefono, :password, 'cliente', NOW(), NOW())"
    );

    $insertar->execute([
        'name' => $nombre,
        'email' => $correo,
        'telefono' => $telefono !== '' ? $telefono : null,
        'password' => $passwordHash
    ]);

    $_SESSION['mensaje_registro'] = 'Tu cuenta se creó correctamente. Ya puedes iniciar sesión.';

    header('Location: login.php');
    exit();

} catch (Throwable $e) {
    error_log('Error al registrar usuario: ' . $e->getMessage());

    $_SESSION['error_registro'] = 'No se pudo crear tu cuenta. Inténtalo nuevamente.';
    header('Location: registro.php');
    exit();
}
