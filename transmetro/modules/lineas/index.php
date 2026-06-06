<?php
// ============================================================
// modules/lineas/index.php — Gestión de Líneas
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();

$titulo_pagina = 'Gestión de Líneas';

// Mostrar mensaje de alerta si fue redirigido desde una acción
$alerta_tipo    = $_SESSION['alerta_tipo']    ?? '';
$alerta_mensaje = $_SESSION['alerta_mensaje'] ?? '';
unset($_SESSION['alerta_tipo'], $_SESSION['alerta_mensaje']);

// Obtener todas las líneas
$conn   = conectar();
$stmt   = ejecutarSP($conn, 'sp_lineas_listar');
$lineas = obtenerResultados($stmt);
sqlsrv_close($conn);

include_once '../../includes/header.php';
?>

<div class="wrapper">

<?php include_once '../../includes/sidebar.php'; ?>

<div class="contenido-principal">

  <!-- Topbar -->
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()"
            style="background:#F5F7FA; color:var(--azul-oscuro);">
      <i class="bi bi-list" style="font-size:20px;"></i>
    </button>
    <div class="topbar-titulo">
      Gestión de Líneas
      <small>Administra las líneas del Transmetro</small>
    </div>
    <a href="crear.php" class="btn-topbar btn-nuevo">
      <i class="bi bi-plus-lg"></i> Nueva Línea
    </a>
  </div>

  <div class="contenido-area">

    <!-- Alerta de resultado -->
    <?php if ($alerta_mensaje): ?>
    <div class="alerta-sistema alerta-<?= $alerta_tipo ?>">
      <i class="bi <?= $alerta_tipo === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
      <?= htmlspecialchars($alerta_mensaje) ?>
    </div>
    <?php endif; ?>

    <!-- Tabla principal -->
    <div class="card-custom">
      <div class="card-header-custom">
        <span class="titulo-seccion">
          <i class="bi bi-arrow-left-right text-primary"></i>
          Líneas registradas
          <span style="
            background:var(--gris-fondo); color:#546E7A;
            padding:2px 10px; border-radius:20px;
            font-size:12px; font-weight:400;
            margin-left:8px;
          "><?= count($lineas) ?></span>
        </span>
        <!-- Buscador -->
        <div class="buscador-wrap">
          <i class="bi bi-search"></i>
          <input type="text" id="busqueda" class="form-control"
                 placeholder="Buscar línea..." style="font-size:13px;">
        </div>
      </div>

      <div style="overflow-x:auto;">
        <table class="tabla-datos" id="tablaDatos">
          <thead>
            <tr>
              <th>#</th>
              <th>Nombre de la Línea</th>
              <th>Color</th>
              <th>Distancia Total (km)</th>
              <th>Estaciones</th>
              <th>Buses</th>
              <th style="text-align:center;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($lineas)): ?>
            <tr>
              <td colspan="7" class="sin-datos">
                <i class="bi bi-inbox" style="font-size:28px; display:block; margin-bottom:8px;"></i>
                No hay líneas registradas. <a href="crear.php">Crea la primera línea</a>.
              </td>
            </tr>
            <?php else: ?>
            <?php foreach ($lineas as $i => $linea): ?>
            <tr>
              <td style="color:#90A4AE; font-size:12px;">
                <?= str_pad($linea['id_linea'], 2, '0', STR_PAD_LEFT) ?>
              </td>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <span class="color-swatch"
                        style="background:<?= htmlspecialchars($linea['color']) ?>;
                               width:16px; height:16px; border-radius:4px; flex-shrink:0;"></span>
                  <strong><?= htmlspecialchars($linea['nombre']) ?></strong>
                </div>
              </td>
              <td>
                <code style="background:#F5F7FA; padding:2px 8px; border-radius:4px; font-size:12px;">
                  <?= htmlspecialchars($linea['color']) ?>
                </code>
              </td>
              <td><?= number_format($linea['distancia_total'], 1) ?> km</td>
              <td>
                <span style="font-weight:600; color:var(--teal);">
                  <?= $linea['total_estaciones'] ?>
                </span>
              </td>
              <td>
                <span style="font-weight:600; color:var(--azul-medio);">
                  <?= $linea['total_buses'] ?>
                </span>
              </td>
              <td style="text-align:center; white-space:nowrap;">
                <a href="editar.php?id=<?= $linea['id_linea'] ?>"
                   class="btn-accion btn-editar me-1"
                   title="Editar línea"
                   data-bs-toggle="tooltip">
                  <i class="bi bi-pencil"></i>
                </a>
                <button
                  class="btn-accion btn-eliminar"
                  title="Eliminar línea"
                  data-bs-toggle="tooltip"
                  onclick="confirmarEliminar(
                    <?= $linea['id_linea'] ?>,
                    '<?= addslashes($linea['nombre']) ?>',
                    'eliminar.php'
                  )">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <?php if (!empty($lineas)): ?>
          <tfoot>
            <tr>
              <td colspan="7">
                <div class="paginacion" id="tablaDatos_paginacion"></div>
              </td>
            </tr>
          </tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>

  </div>
</div>
</div>

<!-- Modal de confirmación para eliminar -->
<div class="modal fade" id="modalEliminar" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content modal-custom">
      <div class="modal-header">
        <h6 class="modal-title">
          <i class="bi bi-exclamation-triangle me-2"></i>Confirmar eliminación
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px;">
        <p style="margin:0; font-size:14px;">
          ¿Estás seguro de eliminar la línea
          <strong id="nombreEliminar"></strong>?
        </p>
        <p style="margin-top:8px; font-size:12px; color:#90A4AE;">
          Esta acción es irreversible.
        </p>
      </div>
      <div class="modal-footer" style="border-top:1px solid #eee; padding:14px 20px;">
        <button type="button" class="btn btn-sm btn-light"
                data-bs-dismiss="modal" style="border-radius:8px; padding:7px 16px;">
          Cancelar
        </button>
        <form id="formEliminar" method="POST" action="eliminar.php" style="display:inline;">
          <input type="hidden" id="idEliminar" name="id">
          <button type="submit" class="btn btn-sm btn-danger"
                  style="border-radius:8px; padding:7px 16px;">
            <i class="bi bi-trash me-1"></i> Eliminar
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include_once '../../includes/footer.php'; ?>
