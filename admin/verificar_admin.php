
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar que exista una sesión de administrador
if (
    !isset($_SESSION['id']) ||
    ($_SESSION['rol'] ?? '') !== 'administrador'
) {
    header("Location: ../login.php");
    exit();
}
