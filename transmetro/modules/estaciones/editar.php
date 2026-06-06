<?php
session_start();
require_once '../../config/conexion.php';
verificarSesion();
$titulo_pagina = 'Editar Estación';
$error = '';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) redirigir('index.php','error','ID no válido.');
$conn = conectar();
$stmt = ejecutarSP($conn,'sp_estaciones_obtener',[$id]);
$est  = obtenerFila($stmt);
if (!$est) { sqlsrv_close($conn); redirigir('index.php','error','Estación no encontrada.'); }
$stmt2 = ejecutarSP($conn,'sp_municipalidades_listar');
$municipalidades = obtenerResultados($stmt2);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $ubicacion = trim($_POST['ubicacion'] ?? '');
    $orden = (int)($_POST['orden'] ?? 1);
    $id_municipalidad = (int)($_POST['id_municipalidad'] ?? 0);
    if (empty($nombre) || $id_municipalidad <= 0) { $error = 'Nombre y municipalidad son obligatorios.'; }
    else {
        $stmt3 = ejecutarSP($conn,'sp_estaciones_editar',[$id,$nombre,$ubicacion,$orden,$id_municipalidad]);
        $res = obtenerFila($stmt3); sqlsrv_close($conn);
        if ($res && $res['resultado'] > 0) redirigir('index.php','success',$res['mensaje']);
        else $error = $res['mensaje'] ?? 'Error al actualizar.';
    }
} else sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
<div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Editar Estación<small><?= htmlspecialchars($est['nombre']) ?></small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area">
<?php if ($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:600px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-pencil text-primary"></i> Modificar estación</span></div><div class="card-body-custom">
<form method="POST" action="editar.php" class="form-custom"><input type="hidden" name="id" value="<?= $id ?>">
<div class="mb-4"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre'] ?? $est['nombre']) ?>" required></div>
<div class="mb-4"><label class="form-label">Municipalidad *</label><select name="id_municipalidad" class="form-select" required><?php foreach ($municipalidades as $m): ?><option value="<?= $m['id_municipalidad'] ?>" <?= ($est['id_municipalidad']==$m['id_municipalidad'])?'selected':'' ?>><?= htmlspecialchars($m['nombre']) ?></option><?php endforeach; ?></select></div>
<div class="mb-4"><label class="form-label">Ubicación</label><input type="text" name="ubicacion" class="form-control" value="<?= htmlspecialchars($_POST['ubicacion'] ?? $est['ubicacion']) ?>"></div>
<div class="mb-4"><label class="form-label">Orden</label><input type="number" name="orden" class="form-control" value="<?= htmlspecialchars($_POST['orden'] ?? $est['orden']) ?>" min="1"></div>
<div style="display:flex;gap:12px;margin-top:24px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Actualizar</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
