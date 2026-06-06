<?php
// ============================================================
// modules/pilotos/index.php — Gestión de Pilotos
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();
$titulo_pagina = 'Gestión de Pilotos';
$alerta_tipo    = $_SESSION['alerta_tipo']    ?? '';
$alerta_mensaje = $_SESSION['alerta_mensaje'] ?? '';
unset($_SESSION['alerta_tipo'], $_SESSION['alerta_mensaje']);
$conn    = conectar();
$stmt    = ejecutarSP($conn, 'sp_pilotos_listar');
$pilotos = obtenerResultados($stmt);
sqlsrv_close($conn);
include_once '../../includes/header.php';
?>
<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button>
    <div class="topbar-titulo">Gestión de Pilotos<small>Administra el personal de conducción</small></div>
    <a href="crear.php" class="btn-topbar btn-nuevo"><i class="bi bi-plus-lg"></i> Nuevo Piloto</a>
  </div>
  <div class="contenido-area">
    <?php if ($alerta_mensaje): ?>
    <div class="alerta-sistema alerta-<?= $alerta_tipo ?>">
      <i class="bi <?= $alerta_tipo==='success'?'bi-check-circle-fill':'bi-exclamation-triangle-fill' ?>"></i>
      <?= htmlspecialchars($alerta_mensaje) ?>
    </div>
    <?php endif; ?>
    <div class="card-custom">
      <div class="card-header-custom">
        <span class="titulo-seccion">
          <i class="bi bi-person-badge text-primary"></i> Pilotos registrados
          <span style="background:var(--gris-fondo);color:#546E7A;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:400;margin-left:8px;"><?= count($pilotos) ?></span>
        </span>
        <div class="buscador-wrap">
          <i class="bi bi-search"></i>
          <input type="text" id="busqueda" class="form-control" placeholder="Buscar piloto..." style="font-size:13px;">
        </div>
      </div>
      <div style="overflow-x:auto;">
        <table class="tabla-datos" id="tablaDatos">
          <thead>
            <tr>
              <th>#</th>
              <th>Nombre Completo</th>
              <th>DPI</th>
              <th>Teléfono</th>
              <th>Nivel Educativo</th>
              <th>Fecha Nacimiento</th>
              <th>Bus Asignado</th>
              <th style="text-align:center;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pilotos)): ?>
            <tr><td colspan="8" class="sin-datos">
              <i class="bi bi-person-badge" style="font-size:28px;display:block;margin-bottom:8px;"></i>
              No hay pilotos registrados. <a href="crear.php">Registrar primer piloto</a>
            </td></tr>
            <?php else: ?>
            <?php foreach ($pilotos as $piloto): ?>
            <tr>
              <td style="color:#90A4AE;font-size:12px;"><?= str_pad($piloto['id_piloto'],2,'0',STR_PAD_LEFT) ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div style="width:34px;height:34px;border-radius:50%;background:var(--azul-medio);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0;">
                    <?= strtoupper(substr($piloto['nombre'],0,1)) ?>
                  </div>
                  <strong><?= htmlspecialchars($piloto['nombre']) ?></strong>
                </div>
              </td>
              <td><code style="background:#F5F7FA;padding:2px 8px;border-radius:4px;font-size:12px;"><?= htmlspecialchars($piloto['dpi']) ?></code></td>
              <td><?= htmlspecialchars($piloto['telefono'] ?? '-') ?></td>
              <td><?= htmlspecialchars($piloto['nivel_educativo'] ?? '-') ?></td>
              <td><?= htmlspecialchars($piloto['fecha_nacimiento'] ?? '-') ?></td>
              <td>
                <?php if ($piloto['bus_asignado'] !== 'Sin asignar'): ?>
                <span class="badge-estado badge-servicio"><?= htmlspecialchars($piloto['bus_asignado']) ?></span>
                <?php else: ?>
                <span style="color:#90A4AE;font-size:12px;font-style:italic;">Sin asignar</span>
                <?php endif; ?>
              </td>
              <td style="text-align:center;white-space:nowrap;">
                <a href="editar.php?id=<?= $piloto['id_piloto'] ?>" class="btn-accion btn-editar me-1" title="Editar"><i class="bi bi-pencil"></i></a>
                <button class="btn-accion btn-eliminar" title="Eliminar"
                  onclick="confirmarEliminar(<?= $piloto['id_piloto'] ?>,'<?= addslashes($piloto['nombre']) ?>','eliminar.php')">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr><td colspan="8"><div class="paginacion" id="tablaDatos_paginacion"></div></td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
</div>
</div>
<div class="modal fade" id="modalEliminar" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content modal-custom"><div class="modal-header"><h6 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar eliminación</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body" style="padding:20px;"><p style="margin:0;font-size:14px;">¿Eliminar piloto <strong id="nombreEliminar"></strong>?</p></div><div class="modal-footer" style="border-top:1px solid #eee;padding:14px 20px;"><button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="border-radius:8px;padding:7px 16px;">Cancelar</button><form id="formEliminar" method="POST" action="eliminar.php" style="display:inline;"><input type="hidden" id="idEliminar" name="id"><button type="submit" class="btn btn-sm btn-danger" style="border-radius:8px;padding:7px 16px;"><i class="bi bi-trash me-1"></i>Eliminar</button></form></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
