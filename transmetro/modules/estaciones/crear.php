<?php
// ============================================================
// modules/estaciones/crear.php
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();
$titulo_pagina = 'Nueva Estación';
$error = '';

// Cargar municipalidades para el select
$conn  = conectar();
$stmt  = ejecutarSP($conn, 'sp_municipalidades_listar');
$municipalidades = obtenerResultados($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre           = trim($_POST['nombre']           ?? '');
    $ubicacion        = trim($_POST['ubicacion']        ?? '');
    $orden            = (int)($_POST['orden']           ?? 1);
    $id_municipalidad = (int)($_POST['id_municipalidad'] ?? 0);

    if (empty($nombre) || $id_municipalidad <= 0) {
        $error = 'El nombre y la municipalidad son obligatorios.';
    } else {
        $stmt2     = ejecutarSP($conn, 'sp_estaciones_crear', [$nombre, $ubicacion, $orden, $id_municipalidad]);
        $resultado = obtenerFila($stmt2);
        sqlsrv_close($conn);
        if ($resultado && $resultado['resultado'] > 0) {
            redirigir('index.php', 'success', $resultado['mensaje']);
        } else {
            $error = $resultado['mensaje'] ?? 'Error al crear la estación.';
        }
    }
}
if (isset($conn)) sqlsrv_close($conn);
include_once '../../includes/header.php';
?>
<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button>
    <div class="topbar-titulo">Nueva Estación<small>Registra una nueva estación</small></div>
    <a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-arrow-left"></i> Volver</a>
  </div>
  <div class="contenido-area">
    <?php if ($error): ?><div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <div class="card-custom" style="max-width:600px;">
      <div class="card-header-custom"><span class="titulo-seccion"><i class="bi bi-geo-alt text-primary"></i> Datos de la Estación</span></div>
      <div class="card-body-custom">
        <form method="POST" action="crear.php" class="form-custom">
          <div class="mb-4">
            <label class="form-label">Nombre <span style="color:red;">*</span></label>
            <input type="text" name="nombre" class="form-control" placeholder="Ej: Estación Central" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" maxlength="100" required>
          </div>
          <div class="mb-4">
            <label class="form-label">Municipalidad <span style="color:red;">*</span></label>
            <select name="id_municipalidad" class="form-select" required>
              <option value="">-- Seleccionar municipalidad --</option>
              <?php foreach ($municipalidades as $m): ?>
              <option value="<?= $m['id_municipalidad'] ?>" <?= ($_POST['id_municipalidad'] ?? '') == $m['id_municipalidad'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($m['nombre']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-4">
            <label class="form-label">Ubicación</label>
            <input type="text" name="ubicacion" class="form-control" placeholder="Ej: Zona 1, Guatemala" value="<?= htmlspecialchars($_POST['ubicacion'] ?? '') ?>" maxlength="200">
          </div>
          <div class="mb-4">
            <label class="form-label">Orden en la ruta</label>
            <input type="number" name="orden" class="form-control" value="<?= htmlspecialchars($_POST['orden'] ?? '1') ?>" min="1">
            <div class="form-text">Posición de esta estación en el recorrido</div>
          </div>
          <div style="display:flex;gap:12px;margin-top:24px;padding-top:20px;border-top:1px solid var(--gris-borde);">
            <button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;"><i class="bi bi-check-lg"></i> Guardar</button>
            <a href="index.php" class="btn-topbar" style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">Cancelar</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
</div>
<?php include_once '../../includes/footer.php'; ?>
