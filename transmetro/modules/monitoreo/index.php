<?php
// ============================================================
// modules/monitoreo/index.php — Monitoreo en Tiempo Real
// ============================================================
session_start();
require_once '../../config/conexion.php';
verificarSesion();
$titulo_pagina = 'Monitoreo y Alertas';
$error = '';
$alerta_tipo    = $_SESSION['alerta_tipo']    ?? '';
$alerta_mensaje = $_SESSION['alerta_mensaje'] ?? '';
unset($_SESSION['alerta_tipo'], $_SESSION['alerta_mensaje']);

$conn = conectar();

// Procesar nuevo registro de monitoreo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_bus          = (int)($_POST['id_bus']          ?? 0);
    $ocupacion_actual = (int)($_POST['ocupacion_actual'] ?? 0);
    $id_estacion     = (int)($_POST['id_estacion']     ?? 0);

    if ($id_bus <= 0 || $ocupacion_actual < 0) {
        $error = 'Selecciona un bus y una ocupación válida.';
    } else {
        $stmt = ejecutarSP($conn, 'sp_monitoreo_registrar', [$id_bus, $ocupacion_actual, $id_estacion]);
        $res  = obtenerFila($stmt);
        if ($res) {
            $mensaje_nivel = match($res['nivel_alerta']) {
                'Alta'  => '⚠️ ALERTA ALTA: Bus con sobreocupación ('.round($res['porcentaje']).'%)',
                'Media' => '⚡ Alerta Media: Ocupación elevada ('.round($res['porcentaje']).'%)',
                default => '✅ Monitoreo registrado correctamente ('.round($res['porcentaje']).'%)',
            };
            $tipo = $res['nivel_alerta'] === 'Alta' ? 'error' : ($res['nivel_alerta'] === 'Media' ? 'warning' : 'success');
            if ($res['requiere_espera']) $mensaje_nivel .= ' — RN-007: Requiere espera de 5 min.';
            redirigir('index.php', $tipo, $mensaje_nivel);
        } else {
            $error = 'Error al registrar el monitoreo.';
        }
    }
}

// Cargar datos
$buses      = obtenerResultados(ejecutarSP($conn, 'sp_buses_listar'));
$estaciones = obtenerResultados(ejecutarSP($conn, 'sp_estaciones_listar'));
$stmt       = ejecutarSP($conn, 'sp_monitoreo_listar');
$monitoreo  = obtenerResultados($stmt);
$alertas    = array_filter($monitoreo, fn($m) => $m['nivel_alerta'] !== 'Normal');
sqlsrv_close($conn);

include_once '../../includes/header.php';
?>
<div class="wrapper">
<?php include_once '../../includes/sidebar.php'; ?>
<div class="contenido-principal">
  <div class="topbar">
    <button class="btn-topbar d-lg-none" onclick="toggleSidebar()" style="background:#F5F7FA;color:var(--azul-oscuro);"><i class="bi bi-list" style="font-size:20px;"></i></button>
    <div class="topbar-titulo">
      Monitoreo y Alertas
      <small>Seguimiento en tiempo real del sistema</small>
    </div>
    <!-- Indicador de alertas activas -->
    <?php if (count($alertas) > 0): ?>
    <div style="display:flex;align-items:center;gap:8px;background:#FFEBEE;padding:7px 14px;border-radius:20px;">
      <span style="width:8px;height:8px;border-radius:50%;background:#C62828;animation:pulse 1s infinite;"></span>
      <span style="color:#C62828;font-weight:700;font-size:13px;"><?= count($alertas) ?> alerta<?= count($alertas)>1?'s':'' ?> activa<?= count($alertas)>1?'s':'' ?></span>
    </div>
    <?php endif; ?>
  </div>
  <div class="contenido-area">

    <!-- Alertas de resultado -->
    <?php if ($alerta_mensaje): ?>
    <div class="alerta-sistema alerta-<?= $alerta_tipo ?>">
      <i class="bi <?= $alerta_tipo==='success'?'bi-check-circle-fill':($alerta_tipo==='error'?'bi-exclamation-triangle-fill':'bi-exclamation-circle') ?>"></i>
      <?= htmlspecialchars($alerta_mensaje) ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alerta-sistema alerta-error"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">

      <!-- ── FORMULARIO DE REGISTRO ───────────────────────── -->
      <div class="card-custom">
        <div class="card-header-custom">
          <span class="titulo-seccion"><i class="bi bi-plus-circle text-primary"></i> Registrar Lectura de Ocupación</span>
        </div>
        <div class="card-body-custom">
          <form method="POST" action="index.php" class="form-custom">
            <div class="mb-3">
              <label class="form-label">Bus <span style="color:red;">*</span></label>
              <select name="id_bus" class="form-select" id="selectBus" required onchange="actualizarCapacidad(this)">
                <option value="">-- Seleccionar bus --</option>
                <?php foreach ($buses as $bus): ?>
                <option value="<?= $bus['id_bus'] ?>" data-capacidad="<?= $bus['capacidad'] ?>">
                  <?= htmlspecialchars($bus['placa']) ?> — <?= htmlspecialchars($bus['linea']) ?> (cap. <?= $bus['capacidad'] ?>)
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Estación</label>
              <select name="id_estacion" class="form-select">
                <option value="0">-- Sin estación --</option>
                <?php foreach ($estaciones as $e): ?>
                <option value="<?= $e['id_estacion'] ?>"><?= htmlspecialchars($e['estacion']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Pasajeros a bordo <span style="color:red;">*</span></label>
              <div class="input-group">
                <input type="number" name="ocupacion_actual" id="ocupacionInput"
                       class="form-control" placeholder="0" min="0" required
                       oninput="calcularPorcentaje(this.value)">
                <span class="input-group-text" style="background:#F5F7FA;">pasajeros</span>
              </div>
            </div>

            <!-- Preview del nivel de alerta -->
            <div id="previewAlerta" style="display:none;padding:12px;border-radius:10px;margin-bottom:12px;">
              <div style="font-size:13px;font-weight:600;" id="previewTexto"></div>
              <div class="barra-ocupacion mt-2" id="previewBarra" style="height:12px;">
                <div class="relleno" id="previewRelleno" style="width:0%;"></div>
              </div>
              <div id="previewPct" style="font-size:12px;margin-top:4px;color:#546E7A;"></div>
            </div>

            <div style="padding-top:16px;border-top:1px solid var(--gris-borde);">
              <button type="submit" class="btn-topbar btn-nuevo" style="width:100%;justify-content:center;padding:11px;">
                <i class="bi bi-activity me-2"></i> Registrar Monitoreo
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- ── ALERTAS ACTIVAS ──────────────────────────────── -->
      <div class="card-custom">
        <div class="card-header-custom">
          <span class="titulo-seccion">
            <i class="bi bi-bell-fill" style="color:var(--rojo);"></i> Alertas Activas
          </span>
          <?php if (count($alertas) > 0): ?>
          <span style="background:#FFEBEE;color:#C62828;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;">
            <?= count($alertas) ?>
          </span>
          <?php endif; ?>
        </div>
        <div style="max-height:340px;overflow-y:auto;padding:16px;">
          <?php if (empty($alertas)): ?>
          <div style="text-align:center;padding:30px 0;color:#90A4AE;">
            <i class="bi bi-shield-check" style="font-size:36px;display:block;margin-bottom:10px;color:#2E7D32;"></i>
            Sin alertas activas. Todos los buses operan normalmente.
          </div>
          <?php else: ?>
          <?php foreach ($alertas as $a):
            $clase = $a['nivel_alerta'] === 'Alta' ? 'alerta-alta' : 'alerta-media';
            $icono = $a['nivel_alerta'] === 'Alta' ? 'bi-exclamation-triangle-fill' : 'bi-exclamation-circle';
            $pct   = round($a['porcentaje']);
          ?>
          <div class="alerta-item <?= $clase ?>" style="margin-bottom:8px;">
            <div class="alerta-icono"><i class="bi <?= $icono ?>"></i></div>
            <div style="flex:1;">
              <div style="font-weight:700;font-size:13px;"><?= htmlspecialchars($a['placa']) ?> <span style="font-weight:400;font-size:12px;">— <?= htmlspecialchars($a['linea']) ?></span></div>
              <div style="font-size:12px;">Pasajeros: <?= $a['ocupacion_actual'] ?>/<?= $a['capacidad_bus'] ?> (<?= $pct ?>%)</div>
              <?php if ($a['requiere_espera']): ?>
              <div style="font-size:11px;color:#E65100;">⏱ RN-007: Esperar 5 min (baja ocupación)</div>
              <?php endif; ?>
              <div style="font-size:11px;color:#90A4AE;"><?= htmlspecialchars($a['estacion']) ?> — <?= $a['fecha_hora'] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ── TABLA DE MONITOREO RECIENTE ─────────────────────── -->
    <div class="card-custom">
      <div class="card-header-custom">
        <span class="titulo-seccion"><i class="bi bi-table text-primary"></i> Historial de Monitoreo (últimas 50 lecturas)</span>
        <div class="buscador-wrap"><i class="bi bi-search"></i><input type="text" id="busqueda" class="form-control" placeholder="Buscar..." style="font-size:13px;"></div>
      </div>
      <div style="overflow-x:auto;">
        <table class="tabla-datos" id="tablaDatos">
          <thead>
            <tr>
              <th>Bus</th>
              <th>Línea</th>
              <th>Estación</th>
              <th>Pasajeros</th>
              <th>Capacidad</th>
              <th>Ocupación</th>
              <th>Nivel</th>
              <th>Espera</th>
              <th>Fecha/Hora</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($monitoreo)): ?>
            <tr><td colspan="9" class="sin-datos">No hay registros de monitoreo.</td></tr>
            <?php else: ?>
            <?php foreach ($monitoreo as $m):
              $pct = round($m['porcentaje']);
              $clase_barra = $pct <= 80 ? 'ocupacion-baja' : ($pct <= 100 ? 'ocupacion-media' : 'ocupacion-alta');
              $clase_badge = $m['nivel_alerta'] === 'Alta' ? 'badge-alta' : ($m['nivel_alerta'] === 'Media' ? 'badge-media' : 'badge-normal');
            ?>
            <tr>
              <td><strong><?= htmlspecialchars($m['placa']) ?></strong></td>
              <td style="font-size:12px;"><?= htmlspecialchars($m['linea']) ?></td>
              <td style="font-size:12px;"><?= htmlspecialchars($m['estacion']) ?></td>
              <td style="font-weight:700;"><?= $m['ocupacion_actual'] ?></td>
              <td style="color:#90A4AE;"><?= $m['capacidad_bus'] ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px;">
                  <div class="barra-ocupacion <?= $clase_barra ?>" style="min-width:70px;">
                    <div class="relleno" style="width:<?= min($pct,100) ?>%"></div>
                  </div>
                  <span style="font-size:12px;font-weight:600;"><?= $pct ?>%</span>
                </div>
              </td>
              <td><span class="badge-estado <?= $clase_badge ?>"><?= $m['nivel_alerta'] ?></span></td>
              <td style="text-align:center;">
                <?= $m['requiere_espera'] ? '<i class="bi bi-clock text-warning" title="Requiere espera"></i>' : '<i class="bi bi-check-circle text-success"></i>' ?>
              </td>
              <td style="font-size:12px;white-space:nowrap;"><?= htmlspecialchars($m['fecha_hora']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
          <tfoot><tr><td colspan="9"><div class="paginacion" id="tablaDatos_paginacion"></div></td></tr></tfoot>
        </table>
      </div>
    </div>

  </div>
</div>
</div>

<style>
@keyframes pulse {
  0%,100%{opacity:1;} 50%{opacity:.4;}
}
</style>

<script>
let capacidadActual = 100;

function actualizarCapacidad(select) {
  const option = select.options[select.selectedIndex];
  capacidadActual = parseInt(option.dataset.capacidad) || 100;
  calcularPorcentaje(document.getElementById('ocupacionInput').value);
}

function calcularPorcentaje(valor) {
  const ocupacion = parseInt(valor) || 0;
  const pct = Math.round((ocupacion / capacidadActual) * 100);
  const div = document.getElementById('previewAlerta');
  const texto = document.getElementById('previewTexto');
  const relleno = document.getElementById('previewRelleno');
  const barra = document.getElementById('previewBarra');
  const pctDiv = document.getElementById('previewPct');

  if (ocupacion <= 0 || !document.getElementById('selectBus').value) {
    div.style.display = 'none'; return;
  }

  div.style.display = 'block';
  relleno.style.width = Math.min(pct,100) + '%';
  pctDiv.textContent = `${pct}% de ocupación (${ocupacion}/${capacidadActual} pasajeros)`;

  if (pct > 150) {
    div.style.background='#FFEBEE'; barra.className='barra-ocupacion ocupacion-alta';
    texto.innerHTML='<i class="bi bi-exclamation-triangle-fill me-1" style="color:#C62828;"></i> ALERTA ALTA: Sobreocupación crítica';
    texto.style.color='#C62828';
  } else if (pct > 80) {
    div.style.background='#FFF8E1'; barra.className='barra-ocupacion ocupacion-media';
    texto.innerHTML='<i class="bi bi-exclamation-circle me-1" style="color:#F9A825;"></i> Alerta Media: Ocupación elevada';
    texto.style.color='#F9A825';
  } else if (pct < 25) {
    div.style.background='#E3F2FD'; barra.className='barra-ocupacion ocupacion-baja';
    texto.innerHTML='<i class="bi bi-clock me-1" style="color:var(--azul-medio);"></i> RN-007: Baja ocupación — se sugiere espera de 5 min';
    texto.style.color='var(--azul-medio)';
  } else {
    div.style.background='#E8F5E9'; barra.className='barra-ocupacion ocupacion-baja';
    texto.innerHTML='<i class="bi bi-check-circle me-1" style="color:#2E7D32;"></i> Ocupación normal';
    texto.style.color='#2E7D32';
  }
}
</script>

<?php include_once '../../includes/footer.php'; ?>
