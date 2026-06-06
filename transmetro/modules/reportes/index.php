<?php
// ============================================================
// modules/reportes/index.php — Centro de Reportes
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();
$titulo_pagina = 'Reportes del Sistema';
include_once '../../includes/header.php';
?>
<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button>
    <div class="topbar-titulo">Centro de Reportes<small>Exporta datos en PDF y Excel</small></div>
  </div>
  <div class="contenido-area">

    <!-- Información -->
    <div class="alerta-sistema alerta-info" style="margin-bottom:20px;">
      <i class="bi bi-info-circle-fill"></i>
      Los reportes PDF se generan para impresión directa desde el navegador. Los reportes Excel se descargan en formato CSV compatible con Microsoft Excel.
    </div>

    <!-- Grid de reportes -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px;">

      <!-- Reporte de Líneas -->
      <div class="reporte-card">
        <div class="icono"><i class="bi bi-arrow-left-right"></i></div>
        <h6>Reporte de Líneas</h6>
        <p>Resumen de todas las líneas con distancia, estaciones y buses asignados</p>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
          <a href="pdf_lineas.php" target="_blank" class="btn-export btn-pdf">
            <i class="bi bi-file-earmark-pdf"></i> PDF
          </a>
          <a href="excel_lineas.php" class="btn-export btn-excel">
            <i class="bi bi-file-earmark-excel"></i> Excel
          </a>
        </div>
      </div>

      <!-- Reporte de Estaciones -->
      <div class="reporte-card">
        <div class="icono"><i class="bi bi-geo-alt"></i></div>
        <h6>Reporte de Estaciones</h6>
        <p>Listado de estaciones con municipalidad, accesos y guardias</p>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
          <a href="pdf_estaciones.php" target="_blank" class="btn-export btn-pdf">
            <i class="bi bi-file-earmark-pdf"></i> PDF
          </a>
          <a href="excel_estaciones.php" class="btn-export btn-excel">
            <i class="bi bi-file-earmark-excel"></i> Excel
          </a>
        </div>
      </div>

      <!-- Reporte de Buses -->
      <div class="reporte-card">
        <div class="icono"><i class="bi bi-bus-front"></i></div>
        <h6>Reporte de Buses</h6>
        <p>Estado de la flota con piloto, línea y parqueo asignados</p>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
          <a href="pdf_buses.php" target="_blank" class="btn-export btn-pdf">
            <i class="bi bi-file-earmark-pdf"></i> PDF
          </a>
          <a href="excel_buses.php" class="btn-export btn-excel">
            <i class="bi bi-file-earmark-excel"></i> Excel
          </a>
        </div>
      </div>

      <!-- Reporte de Pilotos -->
      <div class="reporte-card">
        <div class="icono"><i class="bi bi-person-badge"></i></div>
        <h6>Reporte de Pilotos</h6>
        <p>Personal de conducción con datos personales y bus asignado</p>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
          <a href="pdf_pilotos.php" target="_blank" class="btn-export btn-pdf">
            <i class="bi bi-file-earmark-pdf"></i> PDF
          </a>
          <a href="excel_pilotos.php" class="btn-export btn-excel">
            <i class="bi bi-file-earmark-excel"></i> Excel
          </a>
        </div>
      </div>

    </div>

    <!-- Vista previa en pantalla -->
    <div class="card-custom mt-4">
      <div class="card-header-custom">
        <span class="titulo-seccion">
          <i class="bi bi-eye text-primary"></i> Vista Previa — Selecciona un reporte arriba para verlo
        </span>
      </div>
      <div style="padding:40px;text-align:center;color:#B0BEC5;">
        <i class="bi bi-file-earmark-bar-graph" style="font-size:48px;display:block;margin-bottom:14px;"></i>
        <p style="font-size:15px;">Selecciona PDF para abrir el reporte en una nueva pestaña<br>y usa <strong>Ctrl+P</strong> (o el ícono de impresión) para guardar como PDF.</p>
        <p style="font-size:13px;margin-top:8px;">O selecciona Excel para descargar el archivo CSV directamente.</p>
      </div>
    </div>

  </div>
</div>
</div>
<?php include_once '../../includes/footer.php'; ?>
