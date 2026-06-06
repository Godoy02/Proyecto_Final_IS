<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$titulo_pagina='Editar Parqueo'; $error='';
$id=(int)($_GET['id']??$_POST['id']??0); if($id<=0) redirigir('index.php','error','ID no válido.');
$conn=conectar(); $parqueo=obtenerFila(ejecutarSP($conn,'sp_parqueos_obtener',[$id]));
if(!$parqueo){sqlsrv_close($conn);redirigir('index.php','error','No encontrado.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $nombre=trim($_POST['nombre']??''); $ubicacion=trim($_POST['ubicacion']??''); $capacidad=(int)($_POST['capacidad']??10);
    if(empty($nombre)){$error='El nombre es obligatorio.';}
    else{
        $res=obtenerFila(ejecutarSP($conn,'sp_parqueos_editar',[$id,$nombre,$ubicacion,$capacidad])); sqlsrv_close($conn);
        if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
        else $error=$res['mensaje']??'Error.';
    }
} else sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal"><div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Editar Parqueo<small><?= htmlspecialchars($parqueo['nombre']) ?></small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area"><?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:560px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-pencil text-primary"></i> Modificar parqueo</span></div><div class="card-body-custom">
<form method="POST" action="editar.php" class="form-custom"><input type="hidden" name="id" value="<?=$id?>">
<div class="mb-3"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??$parqueo['nombre']) ?>" required></div>
<div class="mb-3"><label class="form-label">Ubicación</label><input type="text" name="ubicacion" class="form-control" value="<?= htmlspecialchars($_POST['ubicacion']??$parqueo['ubicacion']) ?>"></div>
<div class="mb-4"><label class="form-label">Capacidad (buses)</label><input type="number" name="capacidad" class="form-control" value="<?= htmlspecialchars($_POST['capacidad']??$parqueo['capacidad']) ?>" min="1"></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Actualizar</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
