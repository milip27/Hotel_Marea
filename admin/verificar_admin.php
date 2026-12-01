<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$rol = strtolower(trim($_SESSION['rol'] ?? ''));

if (!isset($_SESSION['id']) || !in_array($rol, ['administrador', 'admin'], true)) {
    header("Location: ../login.php");
    exit();
}