<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
if($_SESSION['rol']!=='Administrador') redirigir(BASE_URL.'/dashboard.php','error','Sin permiso.');
$titulo_pagina='Nuevo Operador'; $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $nombre=trim($_POST['nombre']??''); $usuario=trim($_POST['usuario']??'');
    $contrasena=trim($_POST['contrasena']??''); $confirmar=trim($_POST['confirmar']??'');
    $rol=trim($_POST['rol']??'Operador');
    if(empty($nombre)||empty($usuario)||empty($contrasena)){$error='Todos los campos son obligatorios.';}
    elseif($contrasena!==$confirmar){$error='Las contraseñas no coinciden.';}
    elseif(strlen($contrasena)<6){$error='La contraseña debe tener al menos 6 caracteres.';}
    else{
        $hash=hash('sha256',$contrasena);
        $conn=conectar(); $res=obtenerFila(ejecutarSP($conn,'sp_operadores_crear',[$nombre,$usuario,$hash,$rol])); sqlsrv_close($conn);
        if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
        else $error=$res['mensaje']??'Error al crear operador.';
    }
}
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal"><div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Nuevo Operador</div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area"><?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:580px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-person-plus text-primary"></i> Datos del Operador</span></div><div class="card-body-custom">
<form method="POST" action="crear.php" class="form-custom">
<div class="mb-3"><label class="form-label">Nombre Completo *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??'') ?>" required></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Usuario *</label><input type="text" name="usuario" class="form-control" value="<?= htmlspecialchars($_POST['usuario']??'') ?>" required autocomplete="off"></div>
<div><label class="form-label">Rol *</label><select name="rol" class="form-select">
<?php foreach(['Administrador','Supervisor','Operador'] as $r): ?><option value="<?=$r?>" <?= ($_POST['rol']??'Operador')===$r?'selected':'' ?>><?=$r?></option><?php endforeach; ?>
</select></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-4">
<div><label class="form-label">Contraseña *</label><input type="password" name="contrasena" class="form-control" required autocomplete="new-password"><div class="form-text">Mínimo 6 caracteres</div></div>
<div><label class="form-label">Confirmar contraseña *</label><input type="password" name="confirmar" class="form-control" required></div>
</div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Crear Operador</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
