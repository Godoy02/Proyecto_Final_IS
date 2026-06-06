<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$titulo_pagina='Nuevo Guardia'; $error='';
$conn=conectar();
$accesos=obtenerResultados(ejecutarSP($conn,'sp_accesos_listar'));
if($_SERVER['REQUEST_METHOD']==='POST'){
    $nombre=trim($_POST['nombre']??''); $dpi=trim($_POST['dpi']??''); $telefono=trim($_POST['telefono']??''); $id_acceso=(int)($_POST['id_acceso']??0);
    if(empty($nombre)||empty($dpi)||$id_acceso<=0){$error='Nombre, DPI y acceso son obligatorios.';}
    else{
        $res=obtenerFila(ejecutarSP($conn,'sp_guardias_crear',[$nombre,$dpi,$telefono,$id_acceso])); sqlsrv_close($conn);
        if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
        else $error=$res['mensaje']??'Error.';
    }
}
if(isset($conn)) sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal"><div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Nuevo Guardia</div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area"><?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:560px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-shield-check text-primary"></i> Datos del Guardia</span></div><div class="card-body-custom">
<form method="POST" action="crear.php" class="form-custom">
<div class="mb-3"><label class="form-label">Nombre Completo *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??'') ?>" required></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">DPI *</label><input type="text" name="dpi" class="form-control" value="<?= htmlspecialchars($_POST['dpi']??'') ?>" required></div>
<div><label class="form-label">Teléfono</label><input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($_POST['telefono']??'') ?>"></div>
</div>
<div class="mb-4"><label class="form-label">Acceso asignado *</label><select name="id_acceso" class="form-select" required><option value="">-- Seleccionar acceso --</option>
<?php foreach($accesos as $a): ?><option value="<?=$a['id_acceso']?>" <?= ($_POST['id_acceso']??0)==$a['id_acceso']?'selected':'' ?>><?= htmlspecialchars($a['nombre'].' — '.$a['estacion']) ?></option><?php endforeach; ?>
</select></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Guardar</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
