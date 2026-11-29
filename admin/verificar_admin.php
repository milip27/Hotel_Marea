<?php
session_start();

// Si no inició sesión o no es administrador, lo mandamos al login
if (!isset($_SESSION['id']) || ($_SESSION['rol'] ?? '') !== 'administrador') {
    header("Location: ../login.php");
    exit();
}