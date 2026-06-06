/* ============================================================
   js/app.js — Transmetro Sistema de Control
   ============================================================ */

'use strict';

// ── BÚSQUEDA EN TIEMPO REAL ──────────────────────────────────
function iniciarBuscador(inputId, tablaId) {
  const input = document.getElementById(inputId);
  const tabla = document.getElementById(tablaId);
  if (!input || !tabla) return;

  input.addEventListener('input', function () {
    const termino = this.value.toLowerCase().trim();
    const filas = tabla.querySelectorAll('tbody tr');

    filas.forEach(fila => {
      const texto = fila.textContent.toLowerCase();
      fila.style.display = texto.includes(termino) ? '' : 'none';
    });

    // Mostrar mensaje si no hay resultados
    const sinDatos = tabla.querySelector('.sin-datos-busqueda');
    if (sinDatos) sinDatos.remove();

    const visibles = Array.from(filas).filter(f => f.style.display !== 'none');
    if (visibles.length === 0 && termino !== '') {
      const tr = document.createElement('tr');
      tr.className = 'sin-datos-busqueda';
      tr.innerHTML = `<td colspan="100" class="sin-datos">
        <i class="bi bi-search" style="font-size:24px;display:block;margin-bottom:8px;"></i>
        No se encontraron resultados para "<strong>${escapeHtml(termino)}</strong>"
      </td>`;
      tabla.querySelector('tbody').appendChild(tr);
    }
  });
}

// ── CONFIRMACIÓN DE ELIMINACIÓN ──────────────────────────────
function confirmarEliminar(id, nombre, urlEliminar) {
  const modal = document.getElementById('modalEliminar');
  if (!modal) return;

  document.getElementById('nombreEliminar').textContent = nombre;
  document.getElementById('formEliminar').action = urlEliminar;
  document.getElementById('idEliminar').value = id;

  const modalBS = new bootstrap.Modal(modal);
  modalBS.show();
}

// ── AUTO-CERRAR ALERTAS ──────────────────────────────────────
function autoOcultarAlertas(ms = 4500) {
  setTimeout(() => {
    document.querySelectorAll('.alerta-sistema').forEach(a => {
      a.style.transition = 'opacity .5s ease, margin .5s ease, padding .5s ease';
      a.style.opacity = '0';
      a.style.marginBottom = '0';
      a.style.paddingTop = '0';
      a.style.paddingBottom = '0';
      setTimeout(() => a.remove(), 500);
    });
  }, ms);
}

// ── SIDEBAR MÓVIL ────────────────────────────────────────────
function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (sidebar) sidebar.classList.toggle('abierto');
  if (overlay) overlay.classList.toggle('activo');
}

// ── ESCAPE HTML (prevenir XSS en JS) ────────────────────────
function escapeHtml(texto) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(texto));
  return div.innerHTML;
}

// ── FORMATEAR NÚMERO ─────────────────────────────────────────
function formatearNumero(n) {
  return new Intl.NumberFormat('es-GT').format(n);
}

// ── PAGINACIÓN DE TABLA ──────────────────────────────────────
function iniciarPaginacion(tablaId, filasPorPagina = 10) {
  const tabla = document.getElementById(tablaId);
  if (!tabla) return;

  const filas = Array.from(tabla.querySelectorAll('tbody tr:not(.sin-datos-busqueda)'));
  const totalPaginas = Math.ceil(filas.length / filasPorPagina);
  let paginaActual = 1;

  const contenedorPag = document.getElementById(tablaId + '_paginacion');
  if (!contenedorPag) return;

  function mostrarPagina(pagina) {
    paginaActual = pagina;
    const inicio = (pagina - 1) * filasPorPagina;
    const fin = inicio + filasPorPagina;

    filas.forEach((fila, i) => {
      fila.style.display = (i >= inicio && i < fin) ? '' : 'none';
    });

    renderPaginacion();
  }

  function renderPaginacion() {
    if (totalPaginas <= 1) {
      contenedorPag.innerHTML = `<span class="info">Mostrando ${filas.length} registros</span>`;
      return;
    }

    const inicio = (paginaActual - 1) * filasPorPagina + 1;
    const fin = Math.min(paginaActual * filasPorPagina, filas.length);

    let html = `<span class="info">Mostrando ${inicio} a ${fin} de ${filas.length} registros</span>
    <div class="paginas">`;

    // Botón anterior
    html += `<button class="pagina-btn" onclick="irPagina_${tablaId}(${paginaActual - 1})"
      ${paginaActual === 1 ? 'disabled' : ''}>‹</button>`;

    // Números de página
    for (let i = 1; i <= totalPaginas; i++) {
      if (i === 1 || i === totalPaginas || Math.abs(i - paginaActual) <= 2) {
        html += `<button class="pagina-btn ${i === paginaActual ? 'activo' : ''}"
          onclick="irPagina_${tablaId}(${i})">${i}</button>`;
      } else if (Math.abs(i - paginaActual) === 3) {
        html += `<span style="padding:0 4px;line-height:34px;">...</span>`;
      }
    }

    // Botón siguiente
    html += `<button class="pagina-btn" onclick="irPagina_${tablaId}(${paginaActual + 1})"
      ${paginaActual === totalPaginas ? 'disabled' : ''}>›</button>`;

    html += `</div>`;
    contenedorPag.innerHTML = html;
  }

  // Función global para cambiar página
  window[`irPagina_${tablaId}`] = function (pagina) {
    if (pagina < 1 || pagina > totalPaginas) return;
    mostrarPagina(pagina);
  };

  mostrarPagina(1);
}

// ── PREVIEW COLOR EN FORMULARIO ──────────────────────────────
function initColorPreview(inputId, previewId) {
  const input   = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  if (!input || !preview) return;

  preview.style.backgroundColor = input.value;
  input.addEventListener('input', () => {
    preview.style.backgroundColor = input.value;
  });
}

// ── GRÁFICAS DASHBOARD (Chart.js) ───────────────────────────
function initGraficaOcupacion(canvasId, baja, media, alta) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;

  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Ocupación Baja (0-80%)', 'Ocupación Media (81-100%)', 'Ocupación Alta (>100%)'],
      datasets: [{
        data: [baja, media, alta],
        backgroundColor: ['#2E7D32', '#F9A825', '#C62828'],
        borderWidth: 3,
        borderColor: '#fff',
        hoverOffset: 8,
      }]
    },
    options: {
      cutout: '72%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: { boxWidth: 12, padding: 16, font: { size: 12 } }
        },
        tooltip: {
          callbacks: {
            label: ctx => ` ${ctx.label}: ${ctx.raw} buses`
          }
        }
      }
    }
  });
}

function initGraficaBuses(canvasId, labels, datos) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;

  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Buses en operación',
        data: datos,
        borderColor: '#1565C0',
        backgroundColor: 'rgba(21,101,192,.08)',
        borderWidth: 2.5,
        fill: true,
        tension: 0.45,
        pointBackgroundColor: '#1565C0',
        pointRadius: 4,
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: '#EEF1F5' },
          ticks: { font: { size: 11 } }
        },
        x: {
          grid: { display: false },
          ticks: { font: { size: 11 } }
        }
      }
    }
  });
}

// ── INICIALIZAR AL CARGAR ────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  // Auto-cerrar alertas
  autoOcultarAlertas();

  // Overlay sidebar móvil
  const overlay = document.getElementById('sidebarOverlay');
  if (overlay) {
    overlay.addEventListener('click', toggleSidebar);
  }

  // Tooltip de Bootstrap
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el);
  });
});
