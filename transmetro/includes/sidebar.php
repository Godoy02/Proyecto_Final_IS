<?php
// ============================================================
// includes/sidebar.php
// Barra lateral de navegación
// ============================================================

// Determinar la página activa comparando la URL actual
$uri_actual = $_SERVER['REQUEST_URI'];

function esActivo($ruta) {
    global $uri_actual;
    return (strpos($uri_actual, $ruta) !== false) ? 'activo' : '';
}

// Obtener inicial del nombre del usuario para el avatar
$nombre_usuario = $_SESSION['nombre'] ?? 'Usuario';
$rol_usuario    = $_SESSION['rol']    ?? 'Operador';
$inicial = strtoupper(substr($nombre_usuario, 0, 1));
?>

<!-- Overlay para móvil -->
<div id="sidebarOverlay" style="
  display:none; position:fixed; inset:0;
  background:rgba(0,0,0,.5); z-index:999;
  transition:opacity .3s;
" onclick="toggleSidebar()"></div>

<style>
  #sidebarOverlay.activo { display:block !important; }
</style>

<aside class="sidebar" id="sidebar">

  <!-- Logo -->
  <a href="<?= BASE_URL ?>/dashboard.php" class="sidebar-logo">
    <div class="logo-icon">🚌</div>
    <div class="logo-texto">
      <span class="nombre">TRANSMETRO</span>
      <span class="subtitulo">Control y Gestión</span>
    </div>
  </a>

  <!-- Navegación -->
  <nav class="sidebar-nav">

    <!-- PRINCIPAL -->
    <p class="nav-seccion-titulo">Principal</p>
    <ul style="list-style:none; padding:0; margin:0;">
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/dashboard.php"
           class="nav-link <?= (strpos($uri_actual, 'dashboard') !== false) ? 'activo' : '' ?>">
          <i class="bi bi-speedometer2"></i> Dashboard
        </a>
      </li>
    </ul>

    <!-- OPERACIONES -->
    <p class="nav-seccion-titulo">Operaciones</p>
    <ul style="list-style:none; padding:0; margin:0;">
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/lineas/index.php"
           class="nav-link <?= esActivo('/lineas/') ?>">
          <i class="bi bi-arrow-left-right"></i> Líneas
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/estaciones/index.php"
           class="nav-link <?= esActivo('/estaciones/') ?>">
          <i class="bi bi-geo-alt"></i> Estaciones
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/buses/index.php"
           class="nav-link <?= esActivo('/buses/') ?>">
          <i class="bi bi-bus-front"></i> Buses
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/pilotos/index.php"
           class="nav-link <?= esActivo('/pilotos/') ?>">
          <i class="bi bi-person-badge"></i> Pilotos
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/parqueos/index.php"
           class="nav-link <?= esActivo('/parqueos/') ?>">
          <i class="bi bi-p-square"></i> Parqueos
        </a>
      </li>
    </ul>

    <!-- SEGURIDAD -->
    <p class="nav-seccion-titulo">Seguridad</p>
    <ul style="list-style:none; padding:0; margin:0;">
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/accesos/index.php"
           class="nav-link <?= esActivo('/accesos/') ?>">
          <i class="bi bi-door-open"></i> Accesos
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/guardias/index.php"
           class="nav-link <?= esActivo('/guardias/') ?>">
          <i class="bi bi-shield-check"></i> Guardias
        </a>
      </li>
    </ul>

    <!-- CONTROL -->
    <p class="nav-seccion-titulo">Control</p>
    <ul style="list-style:none; padding:0; margin:0;">
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/monitoreo/index.php"
           class="nav-link <?= esActivo('/monitoreo/') ?>">
          <i class="bi bi-activity"></i> Monitoreo y Alertas
        </a>
      </li>
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/reportes/index.php"
           class="nav-link <?= esActivo('/reportes/') ?>">
          <i class="bi bi-file-earmark-bar-graph"></i> Reportes
        </a>
      </li>
    </ul>

    <!-- ADMINISTRACIÓN -->
    <?php if ($rol_usuario === 'Administrador'): ?>
    <p class="nav-seccion-titulo">Administración</p>
    <ul style="list-style:none; padding:0; margin:0;">
      <li class="nav-item">
        <a href="<?= BASE_URL ?>/modules/operadores/index.php"
           class="nav-link <?= esActivo('/operadores/') ?>">
          <i class="bi bi-people"></i> Operadores
        </a>
      </li>
    </ul>
    <?php endif; ?>

  </nav>

  <!-- Usuario activo -->
  <div class="sidebar-usuario">
    <div class="avatar"><?= $inicial ?></div>
    <div class="info">
      <span class="nombre"><?= htmlspecialchars($nombre_usuario) ?></span>
      <span class="rol"><?= htmlspecialchars($rol_usuario) ?></span>
    </div>
    <a href="<?= BASE_URL ?>/logout.php"
       title="Cerrar sesión"
       style="margin-left:auto; color:rgba(255,255,255,.5); font-size:18px;"
       data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="Cerrar sesión">
      <i class="bi bi-box-arrow-right"></i>
    </a>
  </div>

</aside>
