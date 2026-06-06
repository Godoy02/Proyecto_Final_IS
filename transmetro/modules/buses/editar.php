<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$titulo_pagina = 'Editar Bus'; $error = '';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) redirigir('index.php','error','ID no válido.');
$conn = conectar();
$stmt = ejecutarSP($conn,'sp_buses_obtener',[$id]);
$bus  = obtenerFila($stmt);
if (!$bus) { sqlsrv_close($conn); redirigir('index.php','error','Bus no encontrado.'); }
$lineas   = obtenerResultados(ejecutarSP($conn,'sp_lineas_listar'));
$pilotos  = obtenerResultados(ejecutarSP($conn,'sp_pilotos_listar'));
$parqueos = obtenerResultados(ejecutarSP($conn,'sp_parqueos_listar'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $placa=$_POST['placa']??''; $capacidad=(int)($_POST['capacidad']??100);
    $estado=$_POST['estado']??'En Servicio'; $id_linea=(int)($_POST['id_linea']??0);
    $id_piloto=(int)($_POST['id_piloto']??0); $id_parqueo=(int)($_POST['id_parqueo']??0);
    if (empty($placa)||$id_parqueo<=0){$error='Placa y parqueo son obligatorios.';}
    else {
        $res=obtenerFila(ejecutarSP($conn,'sp_buses_editar',[$id,$placa,$capacidad,$estado,$id_linea,$id_piloto,$id_parqueo]));
        sqlsrv_close($conn);
        if($res&&$res['resultado']>0) redirigir('index.php','success',$res['mensaje']);
        else $error=$res['mensaje']??'Error al actualizar.';
    }
} else sqlsrv_close($conn);
include_once '../../includes/header.php'; ?>
<div class="wrapper"><?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
<div class="topbar"><button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button><div class="topbar-titulo">Editar Bus<small><?= htmlspecialchars($bus['placa']) ?></small></div><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a></div>
<div class="contenido-area">
<?php if($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card-custom" style="max-width:660px;"><div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-pencil text-primary"></i> Modificar Bus</span></div><div class="card-body-custom">
<form method="POST" action="editar.php" class="form-custom"><input type="hidden" name="id" value="<?= $id ?>">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;" class="mb-3">
<div><label class="form-label">Placa *</label><input type="text" name="placa" class="form-control" value="<?= htmlspecialchars($_POST['placa']??$bus['placa']) ?>" required></div>
<div><label class="form-label">Capacidad</label><input type="number" name="capacidad" class="form-control" value="<?= htmlspecialchars($_POST['capacidad']??$bus['capacidad']) ?>" min="1"></div>
</div>
<div class="mb-3"><label class="form-label">Estado</label><select name="estado" class="form-select">
<?php foreach(['En Servicio','Mantenimiento','Fuera de Servicio'] as $e): ?>
<option value="<?=$e?>" <?= ($bus['estado']===$e)?'selected':'' ?>><?=$e?></option>
<?php endforeach; ?>
</select></div>
<div class="mb-3"><label class="form-label">Línea</label><select name="id_linea" class="form-select"><option value="0">-- Sin línea --</option>
<?php foreach($lineas as $l): ?><option value="<?=$l['id_linea']?>" <?= ($bus['id_linea']==$l['id_linea'])?'selected':'' ?>><?= htmlspecialchars($l['nombre']) ?></option><?php endforeach; ?>
</select></div>
<div class="mb-3"><label class="form-label">Piloto</label><select name="id_piloto" class="form-select"><option value="0">-- Sin piloto --</option>
<?php foreach($pilotos as $p): ?><option value="<?=$p['id_piloto']?>" <?= ($bus['id_piloto']==$p['id_piloto'])?'selected':'' ?>><?= htmlspecialchars($p['nombre']) ?></option><?php endforeach; ?>
</select></div>
<div class="mb-4"><label class="form-label">Parqueo *</label><select name="id_parqueo" class="form-select" required>
<?php foreach($parqueos as $pk): ?><option value="<?=$pk['id_parqueo']?>" <?= ($bus['id_parqueo']==$pk['id_parqueo'])?'selected':'' ?>><?= htmlspecialchars($pk['nombre']) ?></option><?php endforeach; ?>
</select></div>
<div style="display:flex;gap:12px;padding-top:20px;border-top:1px solid var(--gris-borde);"><button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Actualizar</button><a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a></div>
</form></div></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
