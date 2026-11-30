
<?php
session_start();

require_once __DIR__ . '/clases/Conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

$correo = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $password === '') {
    $_SESSION['error_login'] = 'Ingresa un correo y una contraseña válidos.';
    header('Location: login.php');
    exit();
}

try {
    $conexion = (new Conexion())->conectar();

    $consulta = $conexion->prepare(
        "SELECT id, name, email, password, rol
         FROM users
         WHERE email = :email
         LIMIT 1"
    );

    $consulta->execute(['email' => $correo]);

    $usuario = $consulta->fetch();

    if (!$usuario || !password_verify($password, $usuario['password'])) {
        $_SESSION['error_login'] = 'El correo o la contraseña son incorrectos.';
        header('Location: login.php');
        exit();
    }

    session_regenerate_id(true);

    $_SESSION['id'] = $usuario['id'];
    $_SESSION['nombre'] = $usuario['name'];
    $_SESSION['correo'] = $usuario['email'];
    $_SESSION['rol'] = $usuario['rol'];

    if ($usuario['rol'] === 'administrador') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: index.php');
    }

    exit();

} catch (Throwable $e) {
    error_log('Error al iniciar sesión: ' . $e->getMessage());

    $_SESSION['error_login'] = 'Ocurrió un error al iniciar sesión. Inténtalo nuevamente.';
    header('Location: login.php');
    exit();
}
