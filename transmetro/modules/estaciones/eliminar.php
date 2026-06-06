<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirigir('index.php','error','Acción no permitida.');
$id = (int)($_POST['id'] ?? 0); if ($id <= 0) redirigir('index.php','error','ID no válido.');
$conn = conectar(); $stmt = ejecutarSP($conn,'sp_estaciones_eliminar',[$id]); $res = obtenerFila($stmt); sqlsrv_close($conn);
if ($res && $res['resultado'] > 0) redirigir('index.php','success',$res['mensaje']);
else redirigir('index.php','error',$res['mensaje'] ?? 'Error al eliminar.');
