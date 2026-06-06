<?php
// ============================================================
// modules/lineas/editar.php — Editar línea existente
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();

$titulo_pagina = 'Editar Línea';
$error = '';
$id    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) redirigir('index.php', 'error', 'ID de línea no válido.');

$conn  = conectar();
$stmt  = ejecutarSP($conn, 'sp_lineas_obtener', [$id]);
$linea = obtenerFila($stmt);

if (!$linea) {
    sqlsrv_close($conn);
    redirigir('index.php', 'error', 'La línea no existe o fue eliminada.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre          = trim($_POST['nombre']          ?? '');
    $color           = trim($_POST['color']           ?? '#1565C0');
    $distancia_total = trim($_POST['distancia_total'] ?? '0');

    if (empty($nombre)) {
        $error = 'El nombre de la línea es obligatorio.';
    } else {
        $stmt2    = ejecutarSP($conn, 'sp_lineas_editar', [
            $id, $nombre, $color, (float)$distancia_total
        ]);
        $resultado = obtenerFila($stmt2);
        sqlsrv_close($conn);

        if ($resultado && $resultado['resultado'] > 0) {
            redirigir('index.php', 'success', $resultado['mensaje']);
        } else {
            $error = $resultado['mensaje'] ?? 'Error al actualizar la línea.';
        }
    }
} else {
    sqlsrv_close($conn);
}

include_once '../../includes/header.php';
?>

<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>

<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()"
            style="background:#F5F7FA; color:var(--azul-oscuro);">
      <i class="bi bi-list" style="font-size:20px;"></i>
    </button>
    <div class="topbar-titulo">
      Editar Línea
      <small><?= htmlspecialchars($linea['nombre']) ?></small>
    </div>
    <a href="index.php" class="btn-topbar" style="background:#F5F7FA; color:var(--azul-oscuro);">
      <i class="bi bi-arrow-left"></i> Volver
    </a>
  </div>

  <div class="contenido-area">

    <?php if ($error): ?>
    <div class="alerta-sistema alerta-error">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <div class="card-custom" style="max-width:600px;">
      <div class="card-header-custom">
        <span class="titulo-seccion">
          <i class="bi bi-pencil text-primary"></i> Modificar datos de la línea
        </span>
        <span style="
          background:#E3F2FD; color:var(--azul-medio);
          padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600;
        ">ID: <?= $id ?></span>
      </div>
      <div class="card-body-custom">
        <form method="POST" action="editar.php" class="form-custom">
          <input type="hidden" name="id" value="<?= $id ?>">

          <div class="mb-4">
            <label for="nombre" class="form-label">
              Nombre de la Línea <span style="color:red;">*</span>
            </label>
            <input type="text" id="nombre" name="nombre"
                   class="form-control"
                   value="<?= htmlspecialchars($_POST['nombre'] ?? $linea['nombre']) ?>"
                   maxlength="100" required>
          </div>

          <div class="mb-4">
            <label for="color" class="form-label">Color identificador</label>
            <div style="display:flex; align-items:center; gap:14px;">
              <input type="color" id="color" name="color"
                     value="<?= htmlspecialchars($_POST['color'] ?? $linea['color']) ?>"
                     style="width:52px;height:42px;border:1.5px solid #CFD8DC;border-radius:8px;padding:4px;">
              <div>
                <div style="font-size:13px;color:#546E7A;margin-bottom:2px;">Color seleccionado:</div>
                <div style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;">
                  <span id="colorSwatch"
                        style="width:20px;height:20px;border-radius:4px;
                               background:<?= $_POST['color'] ?? $linea['color'] ?>;
                               display:inline-block;"></span>
                  <span id="colorHex"><?= $_POST['color'] ?? $linea['color'] ?></span>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-4">
            <label for="distancia_total" class="form-label">Distancia Total (km)</label>
            <div class="input-group">
              <input type="number" id="distancia_total" name="distancia_total"
                     class="form-control"
                     value="<?= htmlspecialchars($_POST['distancia_total'] ?? $linea['distancia_total']) ?>"
                     min="0" step="0.1">
              <span class="input-group-text" style="background:#F5F7FA;">km</span>
            </div>
          </div>

          <div style="display:flex;gap:12px;margin-top:24px;padding-top:20px;border-top:1px solid var(--gris-borde);">
            <button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;">
              <i class="bi bi-check-lg"></i> Actualizar Línea
            </button>
            <a href="index.php" class="btn-topbar"
               style="background:#F5F7FA;color:var(--gris-texto);padding:10px 24px;">
              Cancelar
            </a>
          </div>
        </form>
      </div>
    </div>

  </div>
</div>
</div>

<script>
const colorInput  = document.getElementById('color');
const colorSwatch = document.getElementById('colorSwatch');
const colorHex    = document.getElementById('colorHex');
colorInput.addEventListener('input', function() {
  colorSwatch.style.background = this.value;
  colorHex.textContent = this.value;
});
</script>

<?php include_once '../../includes/footer.php'; ?>
