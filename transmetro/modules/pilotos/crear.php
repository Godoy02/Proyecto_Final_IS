<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$titulo_pagina = 'Nuevo Piloto'; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre=$trim=trim($_POST['nombre']??''); $dpi=trim($_POST['dpi']??'');
    $telefono=trim($_POST['telefono']??''); $direccion=trim($_POST['direccion']??'');
    $fecha_nac=trim($_POST['fecha_nacimiento']??''); $nivel=trim($_POST['nivel_educativo']??'');
    if (empty($nombre)||empty($dpi)) { $error='Nombre y DPI son obligatorios.'; }
    else {
        $conn=conectar();
        $res=obtenerFila(ejecutarSP($conn,'sp_pilotos_crear',[$nombre,$dpi,$telefono,$direccion,$fecha_nac?:null,$nivel]));
        sqlsrv_close($conn);
        if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
        else $error=$res['mensaje']??'Error al registrar piloto.';
    }
}
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
<div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Nuevo Piloto<small>Registra un conductor del sistema</small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area">
<?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:660px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-person-badge text-primary"></i> Datos del Piloto</span></div><div class="card-body-custom">
<form method="POST" action="crear.php" class="form-custom">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Nombre Completo *</label><input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($_POST['nombre']??'') ?>" required></div>
<div><label class="form-label">DPI (13 dígitos) *</label><input type="text" name="dpi" class="form-control" placeholder="1234567890101" value="<?= htmlspecialchars($_POST['dpi']??'') ?>" maxlength="13" pattern="[0-9]{13}" required></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Teléfono</label><input type="text" name="telefono" class="form-control" placeholder="5555-1234" value="<?= htmlspecialchars($_POST['telefono']??'') ?>"></div>
<div><label class="form-label">Fecha de Nacimiento</label><input type="date" name="fecha_nacimiento" class="form-control" value="<?= htmlspecialchars($_POST['fecha_nacimiento']??'') ?>"></div>
</div>
<div class="mb-3"><label class="form-label">Dirección</label><input type="text" name="direccion" class="form-control" value="<?= htmlspecialchars($_POST['direccion']??'') ?>"></div>
<div class="mb-4"><label class="form-label">Nivel Educativo</label>
<select name="nivel_educativo" class="form-select">
<option value="">-- Seleccionar --</option>
<?php foreach(['Básico','Diversificado','Universitario','Técnico'] as $n): ?>
<option value="<?=$n?>" <?= ($_POST['nivel_educativo']??'')===$n?'selected':'' ?>><?=$n?></option>
<?php endforeach; ?>
</select></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Guardar Piloto</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
