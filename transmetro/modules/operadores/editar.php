<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
if($_SESSION['rol']!=='Administrador') redirigir(BASE_URL.'/dashboard.php','error','Sin permiso.');
$titulo_pagina='Editar Operador'; $error='';
$id=(int)($_GET['id']??$_POST['id']??0); if($id<=0) redirigir('index.php','error','ID no válido.');
$conn=conectar(); $op=obtenerFila(ejecutarSP($conn,'sp_operadores_obtener',[$id]));
if(!$op){sqlsrv_close($conn);redirigir('index.php','error','No encontrado.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $nombre=trim($_POST['nombre']??''); $usuario=trim($_POST['usuario']??''); $rol=trim($_POST['rol']??'Operador');
    $nueva_pass=trim($_POST['nueva_pass']??''); $confirmar=trim($_POST['confirmar']??'');
    if(empty($nombre)||empty($usuario)){$error='Nombre y usuario son obligatorios.';}
    else{
        $res=obtenerFila(ejecutarSP($conn,'sp_operadores_editar',[$id,$nombre,$usuario,$rol]));
        if($res&&$res['resultado']>0){
            if(!empty($nueva_pass)){
                if(strlen($nueva_pass)<6){$error='La contraseña debe tener al menos 6 caracteres.';}
                elseif($nueva_pass!==$confirmar){$error='Las contraseñas no coinciden.';}
                else{
                    $hash=hash('sha256',$nueva_pass);
                    ejecutarSP($conn,'sp_operadores_cambiar_contrasena',[$id,$hash]);
                }
            }
            if(empty($error)){sqlsrv_close($conn);redirigir('index.php','success',$res['mensaje']);}
        } else $error=$res['mensaje']??'Error al actualizar.';
    }
} else sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal"><div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Editar Operador<small><?= htmlspecialchars($op['nombre']) ?></small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area"><?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:580px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-pencil text-primary"></i> Modificar operador</span></div><div class="card-body-custom">
<form method="POST" action="editar.php" class="form-custom"><input type="hidden" name="id" value="<?=$id?>">
<div class="mb-3"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??$op['nombre']) ?>" required></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Usuario *</label><input type="text" name="usuario" class="form-control" value="<?= htmlspecialchars($_POST['usuario']??$op['usuario']) ?>" required></div>
<div><label class="form-label">Rol</label><select name="rol" class="form-select">
<?php foreach(['Administrador','Supervisor','Operador'] as $r): ?><option value="<?=$r?>" <?= ($op['rol']===$r)?'selected':'' ?>><?=$r?></option><?php endforeach; ?>
</select></div>
</div>
<div style="background:#F5F7FA;padding:14px 16px;border-radius:10px;margin-bottom:16px;">
<div style="font-size:12px;color:#78909C;margin-bottom:10px;font-weight:600;">CAMBIAR CONTRASEÑA (dejar en blanco para mantener la actual)</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
<div><label class="form-label">Nueva contraseña</label><input type="password" name="nueva_pass" class="form-control"></div>
<div><label class="form-label">Confirmar</label><input type="password" name="confirmar" class="form-control"></div>
</div></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Actualizar</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
