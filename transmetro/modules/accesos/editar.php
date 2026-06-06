<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$titulo_pagina='Editar Acceso'; $error='';
$id=(int)($_GET['id']??$_POST['id']??0); if($id<=0) redirigir('index.php','error','ID no válido.');
$conn=conectar(); $acceso=obtenerFila(ejecutarSP($conn,'sp_accesos_obtener',[$id]));
if(!$acceso){sqlsrv_close($conn);redirigir('index.php','error','No encontrado.');}
$estaciones=obtenerResultados(ejecutarSP($conn,'sp_estaciones_listar'));
if($_SERVER['REQUEST_METHOD']==='POST'){
    $nombre=trim($_POST['nombre']??''); $descripcion=trim($_POST['descripcion']??''); $id_estacion=(int)($_POST['id_estacion']??0);
    if(empty($nombre)||$id_estacion<=0){$error='Nombre y estación son obligatorios.';}
    else{
        $res=obtenerFila(ejecutarSP($conn,'sp_accesos_editar',[$id,$nombre,$descripcion,$id_estacion])); sqlsrv_close($conn);
        if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
        else $error=$res['mensaje']??'Error.';
    }
} else sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal"><div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Editar Acceso<small><?= htmlspecialchars($acceso['nombre']) ?></small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area"><?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:560px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-pencil text-primary"></i> Modificar acceso</span></div><div class="card-body-custom">
<form method="POST" action="editar.php" class="form-custom"><input type="hidden" name="id" value="<?=$id?>">
<div class="mb-3"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??$acceso['nombre']) ?>" required></div>
<div class="mb-3"><label class="form-label">Estación *</label><select name="id_estacion" class="form-select" required>
<?php foreach($estaciones as $e): ?><option value="<?=$e['id_estacion']?>" <?= ($acceso['id_estacion']==$e['id_estacion'])?'selected':'' ?>><?= htmlspecialchars($e['estacion'].' - '.$e['municipalidad']) ?></option><?php endforeach; ?>
</select></div>
<div class="mb-4"><label class="form-label">Descripción</label><textarea name="descripcion" class="form-control" rows="3"><?= htmlspecialchars($_POST['descripcion']??$acceso['descripcion']) ?></textarea></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Actualizar</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
