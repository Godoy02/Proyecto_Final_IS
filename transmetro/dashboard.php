<?php
// ============================================================
// dashboard.php — Panel de control principal
// ============================================================
session_start();
require_once 'config/conexion.php';
verificarSesion();

$titulo_pagina = 'Dashboard';

// Obtener KPIs de la base de datos
$conn  = conectar();
$stmt  = ejecutarSP($conn, 'sp_buses_listar');
$buses = obtenerResultados($stmt);

// KPIs desde la vista
$stmt_kpi = sqlsrv_query($conn, "SELECT * FROM v_dashboard_kpis");
$kpis     = obtenerFila($stmt_kpi);

// Alertas recientes
$stmt_alertas = ejecutarSP($conn, 'sp_monitoreo_listar');
$monitoreo    = obtenerResultados($stmt_alertas);
$alertas = array_filter($monitoreo, fn($m) => $m['nivel_alerta'] !== 'Normal');

// Datos para gráfica de ocupación
$baja  = count(array_filter($monitoreo, fn($m) => $m['porcentaje'] <= 80));
$media = count(array_filter($monitoreo, fn($m) => $m['porcentaje'] > 80 && $m['porcentaje'] <= 100));
$alta  = count(array_filter($monitoreo, fn($m) => $m['porcentaje'] > 100));

// Porcentaje promedio de ocupación
$promedio_ocu = 0;
if (!empty($monitoreo)) {
    $promedio_ocu = round(array_sum(array_column($monitoreo, 'porcentaje')) / count($monitoreo));
}

sqlsrv_close($conn);

include_once 'includes/header.php';
?>

<div class="wrapper">

<?php include_once 'includes/sidebar.php'; ?>

<div class="contenido-principal">

  <!-- Topbar -->
  <div class="topbar">
    <button class="btn-topbar d-lg-none"
            onclick="toggleSidebar()"
            style="background:#F5F7FA; color:var(--azul-oscuro);">
      <i class="bi bi-list" style="font-size:20px;"></i>
    </button>
    <div class="topbar-titulo">
      Dashboard
      <small>Resumen general del sistema</small>
    </div>
    <span style="font-size:12px; color:#90A4AE;">
      <i class="bi bi-calendar3 me-1"></i>
      <?= date('d/m/Y H:i') ?>
    </span>
  </div>

  <!-- Área de contenido -->
  <div class="contenido-area">

    <!-- ── KPI CARDS ─────────────────────────────────────── -->
    <div class="kpi-grid">

      <div class="kpi-card azul">
        <div class="kpi-icono"><i class="bi bi-arrow-left-right"></i></div>
        <div class="kpi-info">
          <div class="valor"><?= $kpis['total_lineas'] ?? 0 ?></div>
          <div class="etiqueta">Líneas activas</div>
        </div>
      </div>

      <div class="kpi-card teal">
        <div class="kpi-icono"><i class="bi bi-geo-alt"></i></div>
        <div class="kpi-info">
          <div class="valor"><?= $kpis['total_estaciones'] ?? 0 ?></div>
          <div class="etiqueta">Estaciones</div>
        </div>
      </div>

      <div class="kpi-card verde">
        <div class="kpi-icono"><i class="bi bi-bus-front"></i></div>
        <div class="kpi-info">
          <div class="valor"><?= $kpis['total_buses'] ?? 0 ?></div>
          <div class="etiqueta">Buses totales</div>
        </div>
      </div>

      <div class="kpi-card naranja">
        <div class="kpi-icono"><i class="bi bi-people"></i></div>
        <div class="kpi-info">
          <div class="valor"><?= $kpis['total_operadores'] ?? 0 ?></div>
          <div class="etiqueta">Operadores</div>
        </div>
      </div>

    </div>

    <!-- ── GRÁFICAS ───────────────────────────────────────── -->
    <div class="charts-grid">

      <!-- Gráfica de ocupación -->
      <div class="chart-card">
        <h6><i class="bi bi-pie-chart text-primary"></i> Ocupación Promedio de Buses</h6>
        <div style="display:flex; align-items:center; gap:24px;">
          <div style="position:relative; width:160px; height:160px; flex-shrink:0;">
            <canvas id="graficaOcupacion"></canvas>
            <!-- Porcentaje en el centro del donut -->
            <div style="
              position:absolute; top:50%; left:50%;
              transform:translate(-50%,-50%);
              text-align:center;
            ">
              <div style="font-size:26px; font-weight:800; color:var(--azul-oscuro);">
                <?= $promedio_ocu ?>%
              </div>
              <div style="font-size:10px; color:#90A4AE;">Promedio</div>
            </div>
          </div>
          <div style="flex:1;">
            <div style="margin-bottom:12px;">
              <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
                <span>Baja (0-80%)</span><span style="font-weight:700;"><?= $baja ?> buses</span>
              </div>
              <div class="barra-ocupacion ocupacion-baja">
                <div class="relleno" style="width:<?= $baja > 0 ? round($baja/max(count($monitoreo),1)*100) : 0 ?>%"></div>
              </div>
            </div>
            <div style="margin-bottom:12px;">
              <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
                <span>Media (81-100%)</span><span style="font-weight:700;"><?= $media ?> buses</span>
              </div>
              <div class="barra-ocupacion ocupacion-media">
                <div class="relleno" style="width:<?= $media > 0 ? round($media/max(count($monitoreo),1)*100) : 0 ?>%"></div>
              </div>
            </div>
            <div>
              <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
                <span>Alta (&gt;100%)</span><span style="font-weight:700;"><?= $alta ?> buses</span>
              </div>
              <div class="barra-ocupacion ocupacion-alta">
                <div class="relleno" style="width:<?= $alta > 0 ? round($alta/max(count($monitoreo),1)*100) : 0 ?>%"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Estado de buses -->
      <div class="chart-card">
        <h6><i class="bi bi-bar-chart text-primary"></i> Estado de la Flota</h6>
        <canvas id="graficaFlota" height="160"></canvas>
      </div>

    </div>

    <!-- ── TABLA DE BUSES + ALERTAS ──────────────────────── -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">

      <!-- Estado de buses -->
      <div class="card-custom">
        <div class="card-header-custom">
          <span class="titulo-seccion">
            <i class="bi bi-bus-front text-primary"></i> Estado de Buses
          </span>
          <a href="<?= BASE_URL ?>/modules/monitoreo/index.php"
             style="font-size:12px; color:var(--azul-medio);">
            Ver todos →
          </a>
        </div>
        <div style="overflow-x:auto;">
          <table class="tabla-datos">
            <thead>
              <tr>
                <th>Bus</th>
                <th>Línea</th>
                <th>Ocupación</th>
                <th>Nivel</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $buses_mostrar = array_slice($monitoreo, 0, 5);
              foreach ($buses_mostrar as $m):
                $pct = round($m['porcentaje']);
                $clase_barra = $pct <= 80 ? 'ocupacion-baja' : ($pct <= 100 ? 'ocupacion-media' : 'ocupacion-alta');
                $clase_badge = $m['nivel_alerta'] === 'Alta' ? 'badge-alta' :
                               ($m['nivel_alerta'] === 'Media' ? 'badge-media' : 'badge-normal');
              ?>
              <tr>
                <td><strong><?= htmlspecialchars($m['placa']) ?></strong></td>
                <td style="font-size:12px; color:#90A4AE;"><?= htmlspecialchars($m['linea']) ?></td>
                <td>
                  <div class="barra-ocupacion <?= $clase_barra ?>" style="min-width:80px;">
                    <div class="relleno" style="width:<?= min($pct, 100) ?>%"></div>
                  </div>
                  <small style="font-size:11px;"><?= $pct ?>%</small>
                </td>
                <td>
                  <span class="badge-estado <?= $clase_badge ?>">
                    <?= htmlspecialchars($m['nivel_alerta']) ?>
                  </span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($buses_mostrar)): ?>
              <tr><td colspan="4" class="sin-datos">Sin datos de monitoreo</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Alertas recientes -->
      <div class="card-custom">
        <div class="card-header-custom">
          <span class="titulo-seccion">
            <i class="bi bi-bell text-warning"></i> Alertas Recientes
          </span>
          <span style="
            background:#FFEBEE; color:#C62828;
            padding:3px 10px; border-radius:20px;
            font-size:12px; font-weight:700;
          ">
            <?= count($alertas) ?> activas
          </span>
        </div>
        <div class="card-body-custom" style="padding-top:12px;">
          <?php if (empty($alertas)): ?>
          <div class="alerta-item alerta-normal">
            <div class="alerta-icono" style="background:#C8E6C9;color:#2E7D32;">
              <i class="bi bi-check-circle"></i>
            </div>
            <div>
              <strong style="font-size:13px;">Sin alertas activas</strong>
              <div style="font-size:12px;color:#90A4AE;">Todos los buses operan normalmente</div>
            </div>
          </div>
          <?php else: ?>
          <?php foreach (array_slice($alertas, 0, 4) as $alerta):
            $clase = $alerta['nivel_alerta'] === 'Alta' ? 'alerta-alta' : 'alerta-media';
            $icono = $alerta['nivel_alerta'] === 'Alta' ? 'bi-exclamation-triangle-fill' : 'bi-exclamation-circle';
          ?>
          <div class="alerta-item <?= $clase ?>">
            <div class="alerta-icono">
              <i class="bi <?= $icono ?>"></i>
            </div>
            <div style="flex:1;">
              <strong style="font-size:13px;">
                <?= $alerta['nivel_alerta'] === 'Alta' ? 'Sobreocupación' : 'Ocupación elevada' ?>
                en <?= htmlspecialchars($alerta['placa']) ?>
              </strong>
              <div style="font-size:12px; color:#555;">
                <?= htmlspecialchars($alerta['linea']) ?> —
                <?= round($alerta['porcentaje']) ?>% de ocupación
              </div>
              <div style="font-size:11px; color:#90A4AE;">
                <?= $alerta['fecha_hora'] ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
          <div style="text-align:center; margin-top:8px;">
            <a href="<?= BASE_URL ?>/modules/monitoreo/index.php"
               style="font-size:12.5px; color:var(--azul-medio);">
              Ver todas las alertas →
            </a>
          </div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- ── ACCESOS RÁPIDOS ────────────────────────────────── -->
    <div class="card-custom mt-4">
      <div class="card-header-custom">
        <span class="titulo-seccion">
          <i class="bi bi-lightning text-warning"></i> Accesos Rápidos
        </span>
      </div>
      <div class="card-body-custom">
        <div style="display:flex; flex-wrap:wrap; gap:12px;">
          <?php
          $accesos = [
            ['url' => 'modules/lineas/crear.php',    'icono' => 'bi-plus-circle',       'texto' => 'Nueva Línea',    'color' => 'var(--azul-medio)'],
            ['url' => 'modules/estaciones/crear.php', 'icono' => 'bi-geo-alt',           'texto' => 'Nueva Estación', 'color' => 'var(--teal)'],
            ['url' => 'modules/buses/crear.php',     'icono' => 'bi-bus-front',          'texto' => 'Nuevo Bus',      'color' => 'var(--verde)'],
            ['url' => 'modules/pilotos/crear.php',   'icono' => 'bi-person-badge',       'texto' => 'Nuevo Piloto',   'color' => 'var(--naranja)'],
            ['url' => 'modules/monitoreo/index.php', 'icono' => 'bi-activity',           'texto' => 'Monitoreo',      'color' => 'var(--rojo)'],
            ['url' => 'modules/reportes/index.php',  'icono' => 'bi-file-earmark-text',  'texto' => 'Reportes',       'color' => '#6A1B9A'],
          ];
          foreach ($accesos as $acc):
          ?>
          <a href="<?= BASE_URL ?>/<?= $acc['url'] ?>"
             style="
               display:flex; align-items:center; gap:10px;
               padding:11px 18px;
               background:var(--gris-fondo);
               border:1.5px solid var(--gris-borde);
               border-radius:10px;
               font-size:13.5px; font-weight:600;
               color:var(--azul-oscuro);
               transition:var(--transicion);
               text-decoration:none;
             "
             onmouseover="this.style.borderColor='<?= $acc['color'] ?>';this.style.background='#fff';"
             onmouseout="this.style.borderColor='var(--gris-borde)';this.style.background='var(--gris-fondo)';">
            <i class="bi <?= $acc['icono'] ?>" style="color:<?= $acc['color'] ?>; font-size:18px;"></i>
            <?= $acc['texto'] ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div><!-- /.contenido-area -->
</div><!-- /.contenido-principal -->
</div><!-- /.wrapper -->

<script>
// Gráfica de ocupación (donut)
initGraficaOcupacion(
  'graficaOcupacion',
  <?= $baja ?>,
  <?= $media ?>,
  <?= $alta ?>
);

// Gráfica de estado de flota (barras)
const ctxFlota = document.getElementById('graficaFlota');
if (ctxFlota) {
  new Chart(ctxFlota, {
    type: 'bar',
    data: {
      labels: ['En Servicio', 'Mantenimiento', 'Fuera de Servicio'],
      datasets: [{
        label: 'Buses',
        data: [
          <?= $kpis['buses_en_servicio']  ?? 0 ?>,
          <?= $kpis['buses_mantenimiento'] ?? 0 ?>,
          <?= $kpis['buses_fuera']         ?? 0 ?>
        ],
        backgroundColor: ['#2E7D32', '#F9A825', '#C62828'],
        borderRadius: 8,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, grid: { color: '#EEF1F5' } },
        x: { grid: { display: false } }
      }
    }
  });
}
</script>

<?php include_once 'includes/footer.php'; ?>
