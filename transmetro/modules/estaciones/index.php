<?php
session_start();
require_once '../../config/conexion.php';
verificarSesion();
$titulo_pagina = 'Gestión de Estaciones';
$alerta_tipo    = $_SESSION['alerta_tipo']    ?? '';
$alerta_mensaje = $_SESSION['alerta_mensaje'] ?? '';
unset($_SESSION['alerta_tipo'], $_SESSION['alerta_mensaje']);
$conn   = conectar();
$stmt   = ejecutarSP($conn, 'sp_estaciones_listar');
$filas  = obtenerResultados($stmt);
sqlsrv_close($conn);
include_once '../../includes/header.php';
?>
<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button>
    <div class="topbar-titulo">Gestión de Estaciones<small>Administra los registros del sistema</small></div>
    <a href="crear.php" class="btn-topbar btn-nuevo"><i class="bi bi-plus-lg"></i> Nuevo</a>
  </div>
  <div class="contenido-area">
    <?php if ($alerta_mensaje): ?>
    <div class="alerta-sistema alerta-<?= $alerta_tipo ?>">
      <i class="bi <?= $alerta_tipo === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
      <?= htmlspecialchars($alerta_mensaje) ?>
    </div>
    <?php endif; ?>
    <div class="card-custom">
      <div class="card-header-custom">
        <span class="titulo-seccion"><i class="bi bi-geo-alt text-primary"></i> Registros <span style="background:var(--gris-fondo);color:#546E7A;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:400;margin-left:8px;"><?= count($filas) ?></span></span>
        <div class="buscador-wrap"><i class="bi bi-search"></i><input type="text" id="busqueda" class="form-control" placeholder="Buscar..." style="font-size:13px;"></div>
      </div>
      <div style="overflow-x:auto;">
        <table class="tabla-datos" id="tablaDatos">
          <thead><tr><th>Código</th><th>Nombre</th><th>Ubicación</th><th>Municipalidad</th><th>Accesos</th><th>Guardias</th><th style="text-align:center;">Acciones</th></tr></thead>
          <tbody>
            <?php if (empty($filas)): ?>
            <tr><td colspan="20" class="sin-datos"><i class="bi bi-inbox" style="font-size:28px;display:block;margin-bottom:8px;"></i>No hay registros. <a href="crear.php">Crear nuevo</a></td></tr>
            <?php else: foreach ($filas as $fila): ?>
            <tr>
              <td><?= htmlspecialchars($fila['id_estacion'] ?? '') ?></td>
              <td><?= htmlspecialchars($fila['estacion'] ?? '') ?></td>
              <td><?= htmlspecialchars($fila['ubicacion'] ?? '') ?></td>
              <td><?= htmlspecialchars($fila['municipalidad'] ?? '') ?></td>
              <td><?= htmlspecialchars($fila['total_accesos'] ?? '') ?></td>
              <td><?= htmlspecialchars($fila['total_guardias'] ?? '') ?></td>
              <td style="text-align:center;white-space:nowrap;">
                <a href="editar.php?id=<?= $fila[array_key_first($fila)] ?>" class="btn-accion btn-editar me-1" title="Editar"><i class="bi bi-pencil"></i></a>
                <button class="btn-accion btn-eliminar" title="Eliminar" onclick="confirmarEliminar(<?= $fila[array_key_first($fila)] ?>,'<?= addslashes($fila[array_values(array_keys($fila))[1]] ?? '') ?>','eliminar.php')"><i class="bi bi-trash"></i></button>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
          <tfoot><tr><td colspan="20"><div class="paginacion" id="tablaDatos_paginacion"></div></td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
</div>
</div>
<!-- Modal eliminar -->
<div class="modal fade" id="modalEliminar" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content modal-custom"><div class="modal-header"><h6 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar eliminación</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body" style="padding:20px;"><p style="margin:0;font-size:14px;">¿Eliminar <strong id="nombreEliminar"></strong>?</p></div><div class="modal-footer" style="border-top:1px solid #eee;padding:14px 20px;"><button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="border-radius:8px;padding:7px 16px;">Cancelar</button><form id="formEliminar" method="POST" action="eliminar.php" style="display:inline;"><input type="hidden" id="idEliminar" name="id"><button type="submit" class="btn btn-sm btn-danger" style="border-radius:8px;padding:7px 16px;"><i class="bi bi-trash me-1"></i>Eliminar</button></form></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
