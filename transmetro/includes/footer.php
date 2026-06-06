<?php
// ============================================================
// includes/footer.php
// Pie de página con scripts JS reutilizables
// ============================================================
?>

  <!-- Bootstrap 5 JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Chart.js (para gráficas) -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

  <!-- JavaScript del sistema -->
  <script src="<?= BASE_URL ?>/js/app.js"></script>

  <!-- Script de búsqueda y paginación automática -->
  <script>
    // Inicializar buscador si existe
    const busInput = document.getElementById('busqueda');
    if (busInput) {
      iniciarBuscador('busqueda', 'tablaDatos');
    }

    // Inicializar paginación si existe tabla de datos
    const tablaDatos = document.getElementById('tablaDatos');
    if (tablaDatos) {
      iniciarPaginacion('tablaDatos', 10);
    }
  </script>

</body>
</html>
