<?php
// ============================================================
// modules/lineas/eliminar.php — Eliminar línea
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php', 'error', 'Acción no permitida.');
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) redirigir('index.php', 'error', 'ID no válido.');

$conn      = conectar();
$stmt      = ejecutarSP($conn, 'sp_lineas_eliminar', [$id]);
$resultado = obtenerFila($stmt);
sqlsrv_close($conn);

if ($resultado && $resultado['resultado'] > 0) {
    redirigir('index.php', 'success', $resultado['mensaje']);
} else {
    redirigir('index.php', 'error', $resultado['mensaje'] ?? 'Error al eliminar la línea.');
}
