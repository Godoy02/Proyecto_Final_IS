<?php
// ============================================================
// modules/lineas/crear.php — Crear nueva línea
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();

$titulo_pagina = 'Nueva Línea';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre          = trim($_POST['nombre']          ?? '');
    $color           = trim($_POST['color']           ?? '#1565C0');
    $distancia_total = trim($_POST['distancia_total'] ?? '0');

    if (empty($nombre)) {
        $error = 'El nombre de la línea es obligatorio.';
    } elseif (!is_numeric($distancia_total) || $distancia_total < 0) {
        $error = 'La distancia debe ser un número positivo.';
    } else {
        $conn = conectar();
        $stmt = ejecutarSP($conn, 'sp_lineas_crear', [
            $nombre,
            $color,
            (float)$distancia_total
        ]);
        $resultado = obtenerFila($stmt);
        sqlsrv_close($conn);

        if ($resultado && $resultado['resultado'] > 0) {
            redirigir('index.php', 'success', $resultado['mensaje']);
        } else {
            $error = $resultado['mensaje'] ?? 'Error al crear la línea.';
        }
    }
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
      Nueva Línea
      <small>Registra una nueva ruta del Transmetro</small>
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
          <i class="bi bi-plus-circle text-primary"></i> Datos de la Línea
        </span>
      </div>
      <div class="card-body-custom">
        <form method="POST" action="crear.php" class="form-custom">

          <!-- Nombre -->
          <div class="mb-4">
            <label for="nombre" class="form-label">
              Nombre de la Línea <span style="color:red;">*</span>
            </label>
            <input type="text" id="nombre" name="nombre"
                   class="form-control"
                   placeholder="Ej: Línea 1 - Central"
                   value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
                   maxlength="100" required>
            <div class="form-text">Nombre descriptivo de la ruta</div>
          </div>

          <!-- Color -->
          <div class="mb-4">
            <label for="color" class="form-label">Color identificador</label>
            <div style="display:flex; align-items:center; gap:14px;">
              <input type="color" id="color" name="color"
                     value="<?= htmlspecialchars($_POST['color'] ?? '#1565C0') ?>"
                     style="
                       width:52px; height:42px;
                       border:1.5px solid #CFD8DC;
                       border-radius:8px; padding:4px;
                       cursor:pointer;
                     ">
              <div>
                <div style="font-size:13px; color:#546E7A; margin-bottom:2px;">
                  Color seleccionado:
                </div>
                <div id="colorPreview" style="
                  display:flex; align-items:center; gap:8px;
                  font-size:13px; font-weight:600;
                ">
                  <span id="colorSwatch"
                        style="width:20px; height:20px; border-radius:4px;
                               background:<?= $_POST['color'] ?? '#1565C0' ?>;
                               display:inline-block;"></span>
                  <span id="colorHex"><?= $_POST['color'] ?? '#1565C0' ?></span>
                </div>
              </div>
            </div>
            <div class="form-text">Color usado para identificar visualmente la línea</div>
          </div>

          <!-- Distancia -->
          <div class="mb-4">
            <label for="distancia_total" class="form-label">Distancia Total (km)</label>
            <div class="input-group">
              <input type="number" id="distancia_total" name="distancia_total"
                     class="form-control"
                     placeholder="0.0"
                     value="<?= htmlspecialchars($_POST['distancia_total'] ?? '0') ?>"
                     min="0" step="0.1">
              <span class="input-group-text" style="background:#F5F7FA;">km</span>
            </div>
            <div class="form-text">Longitud total del recorrido de la línea</div>
          </div>

          <!-- Botones -->
          <div style="display:flex; gap:12px; margin-top:24px; padding-top:20px; border-top:1px solid var(--gris-borde);">
            <button type="submit" class="btn-topbar btn-nuevo" style="padding:10px 24px;">
              <i class="bi bi-check-lg"></i> Guardar Línea
            </button>
            <a href="index.php"
               class="btn-topbar"
               style="background:#F5F7FA; color:var(--gris-texto); padding:10px 24px;">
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
// Actualizar preview de color en tiempo real
const colorInput  = document.getElementById('color');
const colorSwatch = document.getElementById('colorSwatch');
const colorHex    = document.getElementById('colorHex');

colorInput.addEventListener('input', function() {
  colorSwatch.style.background = this.value;
  colorHex.textContent = this.value;
});
</script>

<?php include_once '../../includes/footer.php'; ?>
