<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$titulo_pagina = 'Nuevo Bus'; $error = '';
$conn = conectar();
$lineas   = obtenerResultados(ejecutarSP($conn,'sp_lineas_listar'));
$pilotos  = obtenerResultados(ejecutarSP($conn,'sp_pilotos_listar'));
$parqueos = obtenerResultados(ejecutarSP($conn,'sp_parqueos_listar'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $placa      = trim($_POST['placa'] ?? '');
    $capacidad  = (int)($_POST['capacidad'] ?? 100);
    $estado     = trim($_POST['estado'] ?? 'En Servicio');
    $id_linea   = (int)($_POST['id_linea'] ?? 0);
    $id_piloto  = (int)($_POST['id_piloto'] ?? 0);
    $id_parqueo = (int)($_POST['id_parqueo'] ?? 0);
    if (empty($placa) || $id_parqueo <= 0) { $error = 'La placa y el parqueo son obligatorios.'; }
    else {
        $stmt = ejecutarSP($conn,'sp_buses_crear',[$placa,$capacidad,$estado,$id_linea,$id_piloto,$id_parqueo]);
        $res  = obtenerFila($stmt); sqlsrv_close($conn);
        if ($res && $res['resultado'] > 0) redirigir('index.php','success',$res['mensaje']);
        else $error = $res['mensaje'] ?? 'Error al registrar el bus.';
    }
}
if (isset($conn)) sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
<div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Nuevo Bus<small>Registra una nueva unidad de transporte</small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area">
<?php if ($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:660px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-bus-front text-primary"></i> Datos del Bus</span></div><div class="card-body-custom">
<form method="POST" action="crear.php" class="form-custom">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Placa / Número de Unidad *</label><input type="text" name="placa" class="form-control" placeholder="Ej: BUS-001" value="<?= htmlspecialchars($_POST['placa']??'') ?>" required></div>
<div><label class="form-label">Capacidad (pasajeros)</label><input type="number" name="capacidad" class="form-control" value="<?= htmlspecialchars($_POST['capacidad']??'100') ?>" min="1"></div>
</div>
<div class="mb-3"><label class="form-label">Estado</label>
<select name="estado" class="form-select">
<option value="En Servicio" <?= ($_POST['estado']??'En Servicio')==='En Servicio'?'selected':'' ?>>En Servicio</option>
<option value="Mantenimiento" <?= ($_POST['estado']??'')==='Mantenimiento'?'selected':'' ?>>Mantenimiento</option>
<option value="Fuera de Servicio" <?= ($_POST['estado']??'')==='Fuera de Servicio'?'selected':'' ?>>Fuera de Servicio</option>
</select></div>
<div class="mb-3"><label class="form-label">Línea asignada</label>
<select name="id_linea" class="form-select"><option value="0">-- Sin línea --</option>
<?php foreach ($lineas as $l): ?><option value="<?= $l['id_linea'] ?>" <?= ($_POST['id_linea']??0)==$l['id_linea']?'selected':'' ?>><?= htmlspecialchars($l['nombre']) ?></option><?php endforeach; ?>
</select></div>
<div class="mb-3"><label class="form-label">Piloto asignado</label>
<select name="id_piloto" class="form-select"><option value="0">-- Sin piloto --</option>
<?php foreach ($pilotos as $p): ?><option value="<?= $p['id_piloto'] ?>" <?= ($_POST['id_piloto']??0)==$p['id_piloto']?'selected':'' ?>><?= htmlspecialchars($p['nombre']) ?></option><?php endforeach; ?>
</select></div>
<div class="mb-4"><label class="form-label">Parqueo *</label>
<select name="id_parqueo" class="form-select" required><option value="">-- Seleccionar parqueo --</option>
<?php foreach ($parqueos as $pk): ?><option value="<?= $pk['id_parqueo'] ?>" <?= ($_POST['id_parqueo']??0)==$pk['id_parqueo']?'selected':'' ?>><?= htmlspecialchars($pk['nombre']) ?></option><?php endforeach; ?>
</select><div class="form-text">RN-004: Todo bus debe tener parqueo asignado</div></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Guardar Bus</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
