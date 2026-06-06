<?php
// ============================================================
// index.php — Punto de entrada del sistema
// Redirige automáticamente al dashboard o al login
// ============================================================
session_start();

if (isset($_SESSION['id_operador'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
