<?php
// ============================================================
// modules/operadores/index.php — Gestión de Operadores
// Solo accesible para Administradores
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();

// Verificar que solo el Administrador puede acceder
if ($_SESSION['rol'] !== 'Administrador') {
    redirigir(BASE_URL . '/dashboard.php', 'error', 'No tienes permiso para acceder a esta sección.');
}

$titulo_pagina   = 'Gestión de Operadores';
$alerta_tipo    = $_SESSION['alerta_tipo']    ?? '';
$alerta_mensaje = $_SESSION['alerta_mensaje'] ?? '';
unset($_SESSION['alerta_tipo'], $_SESSION['alerta_mensaje']);

$conn       = conectar();
$stmt       = ejecutarSP($conn, 'sp_operadores_listar');
$operadores = obtenerResultados($stmt);
sqlsrv_close($conn);

include_once '../../includes/header.php';
?>
<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button>
    <div class="topbar-titulo">Gestión de Operadores<small>Usuarios del sistema</small></div>
    <a href="crear.php" class="btn-topbar btn-nuevo"><i class="bi bi-plus-lg"></i> Nuevo Operador</a>
  </div>
  <div class="contenido-area">
    <?php if ($alerta_mensaje): ?>
    <div class="alerta-sistema alerta-<?= $alerta_tipo ?>">
      <i class="bi <?= $alerta_tipo==='success'?'bi-check-circle-fill':'bi-exclamation-triangle-fill' ?>"></i>
      <?= htmlspecialchars($alerta_mensaje) ?>
    </div>
    <?php endif; ?>

    <!-- Aviso de sección sensible -->
    <div class="alerta-sistema alerta-warning" style="margin-bottom:16px;">
      <i class="bi bi-shield-lock-fill"></i>
      <strong>Sección de Administración:</strong> Los cambios en operadores afectan el acceso al sistema. Procede con cuidado.
    </div>

    <div class="card-custom">
      <div class="card-header-custom">
        <span class="titulo-seccion">
          <i class="bi bi-people text-primary"></i> Operadores registrados
          <span style="background:var(--gris-fondo);color:#546E7A;padding:2px 10px;border-radius:20px;font-size:12px;font-weight:400;margin-left:8px;"><?= count($operadores) ?></span>
        </span>
        <div class="buscador-wrap">
          <i class="bi bi-search"></i>
          <input type="text" id="busqueda" class="form-control" placeholder="Buscar operador..." style="font-size:13px;">
        </div>
      </div>
      <div style="overflow-x:auto;">
        <table class="tabla-datos" id="tablaDatos">
          <thead>
            <tr>
              <th>#</th>
              <th>Nombre</th>
              <th>Usuario</th>
              <th>Rol</th>
              <th>Fecha Registro</th>
              <th style="text-align:center;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($operadores)): ?>
            <tr><td colspan="6" class="sin-datos">No hay operadores registrados.</td></tr>
            <?php else: ?>
            <?php foreach ($operadores as $op):
              $clase_rol = match($op['rol']) {
                'Administrador' => 'badge-admin',
                'Supervisor'    => 'badge-supervisor',
                default         => 'badge-operador',
              };
              // No permitir eliminar al propio usuario
              $es_yo = ($op['id_operador'] == $_SESSION['id_operador']);
            ?>
            <tr>
              <td style="color:#90A4AE;font-size:12px;"><?= str_pad($op['id_operador'],2,'0',STR_PAD_LEFT) ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div style="width:32px;height:32px;border-radius:50%;background:var(--teal);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:12px;flex-shrink:0;">
                    <?= strtoupper(substr($op['nombre'],0,1)) ?>
                  </div>
                  <?= htmlspecialchars($op['nombre']) ?>
                  <?php if ($es_yo): ?>
                  <span style="background:#E3F2FD;color:var(--azul-medio);padding:1px 8px;border-radius:10px;font-size:11px;">Tú</span>
                  <?php endif; ?>
                </div>
              </td>
              <td><code style="background:#F5F7FA;padding:2px 8px;border-radius:4px;font-size:12px;"><?= htmlspecialchars($op['usuario']) ?></code></td>
              <td><span class="badge-estado <?= $clase_rol ?>"><?= htmlspecialchars($op['rol']) ?></span></td>
              <td style="font-size:12px;color:#90A4AE;"><?= htmlspecialchars($op['fecha_creacion']) ?></td>
              <td style="text-align:center;white-space:nowrap;">
                <a href="editar.php?id=<?= $op['id_operador'] ?>" class="btn-accion btn-editar me-1" title="Editar"><i class="bi bi-pencil"></i></a>
                <?php if (!$es_yo): ?>
                <button class="btn-accion btn-eliminar" title="Eliminar"
                  onclick="confirmarEliminar(<?= $op['id_operador'] ?>,'<?= addslashes($op['nombre']) ?>','eliminar.php')">
                  <i class="bi bi-trash"></i>
                </button>
                <?php else: ?>
                <button class="btn-accion" style="background:#F5F7FA;color:#CFD8DC;cursor:not-allowed;" disabled title="No puedes eliminarte a ti mismo">
                  <i class="bi bi-trash"></i>
                </button>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr><td colspan="6"><div class="paginacion" id="tablaDatos_paginacion"></div></td></tr></tfoot>
        </table>
      </div>
    </div>
  </div>
</div>
</div>
<div class="modal fade" id="modalEliminar" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content modal-custom"><div class="modal-header"><h6 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar eliminación</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body" style="padding:20px;"><p style="margin:0;font-size:14px;">¿Eliminar operador <strong id="nombreEliminar"></strong>?</p></div><div class="modal-footer" style="border-top:1px solid #eee;padding:14px 20px;"><button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="border-radius:8px;padding:7px 16px;">Cancelar</button><form id="formEliminar" method="POST" action="eliminar.php" style="display:inline;"><input type="hidden" id="idEliminar" name="id"><button type="submit" class="btn btn-sm btn-danger" style="border-radius:8px;padding:7px 16px;"><i class="bi bi-trash me-1"></i>Eliminar</button></form></div></div></div></div>
<?php include_once '../../includes/footer.php'; ?>
