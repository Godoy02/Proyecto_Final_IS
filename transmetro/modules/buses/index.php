<?php
// ============================================================
// modules/buses/index.php — Gestión de Buses
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();
$titulo_pagina = 'Gestión de Buses';
$alerta_tipo    = $_SESSION['alerta_tipo']    ?? '';
$alerta_mensaje = $_SESSION['alerta_mensaje'] ?? '';
unset($_SESSION['alerta_tipo'], $_SESSION['alerta_mensaje']);
$conn  = conectar();
$stmt  = ejecutarSP($conn, 'sp_buses_listar');
$buses = obtenerResultados($stmt);
sqlsrv_close($conn);
include_once '../../includes/header.php';
?>
<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button>
    <div class="topbar-titulo">Gestión de Buses<small>Administra las unidades de transporte</small></div>
    <a href="crear.php" class="btn-topbar btn-nuevo"><i class="bi bi-plus-lg"></i> Nuevo Bus</a>
  </div>
  <div class="contenido-area">
    <?php if ($alerta_mensaje): ?>
    <div class="alerta-sistema alerta-<?= $alerta_tipo ?>">
      <i class="bi <?= $alerta_tipo==='success'?'bi-check-circle-fill':'bi-exclamation-triangle-fill'?>"></i>
      <?= htmlspecialchars($alerta_mensaje) ?>
    </div>
    <?php endif; ?>
    <div class="card-custom">
      <div class="card-header-custom">
        <span class="titulo-seccion">
          <i class="bi bi-bus-front text-primary"></i> Buses registrados
          <span style="background:var(--gris-fondo);color:#546E7A;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:400;margin-left:8px;"><?= count($buses) ?></span>
        </span>
        <div class="buscador-wrap">
          <i class="bi bi-search"></i>
          <input type="text" id="busqueda" class="form-control" placeholder="Buscar bus..." style="font-size:13px;">
        </div>
      </div>
      <div style="overflow-x:auto;">
        <table class="tabla-datos" id="tablaDatos">
          <thead>
            <tr>
              <th>Número de Unidad</th>
              <th>Capacidad</th>
              <th>Estado</th>
              <th>Línea Asignada</th>
              <th>Piloto</th>
              <th>Parqueo</th>
              <th style="text-align:center;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($buses)): ?>
            <tr><td colspan="7" class="sin-datos"><i class="bi bi-bus-front" style="font-size:28px;display:block;margin-bottom:8px;"></i>No hay buses registrados. <a href="crear.php">Agregar primer bus</a></td></tr>
            <?php else: ?>
            <?php foreach ($buses as $bus):
              $clase_badge = match($bus['estado']) {
                'En Servicio'    => 'badge-servicio',
                'Mantenimiento'  => 'badge-mantenimiento',
                default          => 'badge-fuera',
              };
            ?>
            <tr>
              <td><strong style="color:var(--azul-oscuro);"><?= htmlspecialchars($bus['placa']) ?></strong></td>
              <td><?= $bus['capacidad'] ?> <span style="font-size:11px;color:#90A4AE;">pasajeros</span></td>
              <td><span class="badge-estado <?= $clase_badge ?>"><?= htmlspecialchars($bus['estado']) ?></span></td>
              <td>
                <?php if ($bus['linea'] && $bus['linea'] !== 'Sin línea'): ?>
                <span style="font-size:12.5px;"><?= htmlspecialchars($bus['linea']) ?></span>
                <?php else: ?>
                <span style="color:#90A4AE;font-size:12px;font-style:italic;">Sin asignar</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($bus['piloto'] && $bus['piloto'] !== 'Sin piloto'): ?>
                <?= htmlspecialchars($bus['piloto']) ?>
                <?php else: ?>
                <span style="color:#90A4AE;font-size:12px;font-style:italic;">Sin asignar</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($bus['parqueo']) ?></td>
              <td style="text-align:center;white-space:nowrap;">
                <a href="editar.php?id=<?= $bus['id_bus'] ?>" class="btn-accion btn-editar me-1" title="Editar"><i class="bi bi-pencil"></i></a>
                <button class="btn-accion btn-eliminar" title="Eliminar"
                  onclick="confirmarEliminar(<?= $bus['id_bus'] ?>,'<?= addslashes($bus['placa']) ?>','eliminar.php')">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr><td colspan="7"><div class="paginacion" id="tablaDatos_paginacion"></div></td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
</div>
</div>
<!-- Modal eliminar -->
<div class="modal fade" id="modalEliminar" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content modal-custom"><div class="modal-header"><h6 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar eliminación</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body" style="padding:20px;"><p style="margin:0;font-size:14px;">¿Eliminar bus <strong id="nombreEliminar"></strong>?</p></div><div class="modal-footer" style="border-top:1px solid #eee;padding:14px 20px;"><button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="border-radius:8px;padding:7px 16px;">Cancelar</button><form id="formEliminar" method="POST" action="eliminar.php" style="display:inline;"><input type="hidden" id="idEliminar" name="id"><button type="submit" class="btn btn-sm btn-danger" style="border-radius:8px;padding:7px 16px;"><i class="bi bi-trash me-1"></i>Eliminar</button></form></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
