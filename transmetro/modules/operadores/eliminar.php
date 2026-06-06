<?php session_start(); require_once '../../config/conexion.php'; verificarSesion();
if($_SESSION['rol']!=='Administrador') redirigir(BASE_URL.'/dashboard.php','error','Sin permiso.');
if($_SERVER['REQUEST_METHOD']!=='POST') redirigir('index.php','error','No permitido.');
$id=(int)($_POST['id']??0); if($id<=0) redirigir('index.php','error','ID no válido.');
if($id==$_SESSION['id_operador']) redirigir('index.php','error','No puedes eliminarte a ti mismo.');
$conn=conectar(); $res=obtenerFila(ejecutarSP($conn,'sp_operadores_eliminar',[$id])); sqlsrv_close($conn);
if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
else redirigir('index.php','error',$res['mensaje']??'Error al eliminar.');
