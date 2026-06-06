<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$titulo_pagina='Editar Piloto'; $error='';
$id=(int)($_GET['id']??$_POST['id']??0);
if($id<=0) redirigir('index.php','error','ID no válido.');
$conn=conectar(); $stmt=ejecutarSP($conn,'sp_pilotos_obtener',[$id]); $piloto=obtenerFila($stmt);
if(!$piloto){sqlsrv_close($conn);redirigir('index.php','error','Piloto no encontrado.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $nombre=trim($_POST['nombre']??''); $dpi=trim($_POST['dpi']??'');
    $telefono=trim($_POST['telefono']??''); $direccion=trim($_POST['direccion']??'');
    $fecha_nac=trim($_POST['fecha_nacimiento']??''); $nivel=trim($_POST['nivel_educativo']??'');
    if(empty($nombre)||empty($dpi)){$error='Nombre y DPI son obligatorios.';}
    else{
        $res=obtenerFila(ejecutarSP($conn,'sp_pilotos_editar',[$id,$nombre,$dpi,$telefono,$direccion,$fecha_nac?:null,$nivel]));
        sqlsrv_close($conn);
        if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
        else $error=$res['mensaje']??'Error al actualizar.';
    }
} else sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
<div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Editar Piloto<small><?= htmlspecialchars($piloto['nombre']) ?></small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area">
<?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:660px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-pencil text-primary"></i> Modificar datos del piloto</span></div><div class="card-body-custom">
<form method="POST" action="editar.php" class="form-custom"><input type="hidden" name="id" value="<?=$id?>">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??$piloto['nombre']) ?>" required></div>
<div><label class="form-label">DPI *</label><input type="text" name="dpi" class="form-control" value="<?= htmlspecialchars($_POST['dpi']??$piloto['dpi']) ?>" required></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Teléfono</label><input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($_POST['telefono']??$piloto['telefono']) ?>"></div>
<div><label class="form-label">Fecha Nacimiento</label><input type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($_POST['fecha_nacimiento']??$piloto['fecha_nacimiento']) ?>"></div>
</div>
<div class="mb-3"><label class="form-label">Dirección</label><input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($_POST['direccion']??$piloto['direccion']) ?>"></div>
<div class="mb-4"><label class="form-label">Nivel Educativo</label><select name="nivel_educativo" class="form-select">
<?php foreach(['Básico','Diversificado','Universitario','Técnico'] as $n): ?>
<option value="<?=$n?>" <?= ($piloto['nivel_educativo']===$n)?'selected':'' ?>><?=$n?></option>
<?php endforeach; ?>
</select></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Actualizar</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
