<?php
// ============================================================
// logout.php — Cerrar sesión
// ============================================================
session_start();

// Destruir todos los datos de sesión
$_SESSION = [];
session_destroy();

// Eliminar la cookie de sesión
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirigir al login
header('Location: login.php?logout=1');
exit;
