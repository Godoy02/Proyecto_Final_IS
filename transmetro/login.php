<?php
// ============================================================
// login.php — Página de autenticación
// ============================================================

session_start();
require_once 'config/conexion.php';

// Si ya hay sesión activa, redirigir al dashboard
if (isset($_SESSION['id_operador'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$usuario = '';

// ── PROCESAR FORMULARIO ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Obtener y limpiar datos del formulario
    $usuario    = trim($_POST['usuario']   ?? '');
    $contrasena = trim($_POST['contrasena'] ?? '');

    if (empty($usuario) || empty($contrasena)) {
        $error = 'Por favor ingresa tu usuario y contraseña.';

    } else {
        // Hashear la contraseña con SHA-256
        // IMPORTANTE: PHP usa hash('sha256', 'password') para generar el mismo
        // hash que fue almacenado al crear los datos de prueba.
        $hash = hash('sha256', $contrasena);

        // Conectar y ejecutar el stored procedure de login
        $conn = conectar();
        $stmt = ejecutarSP($conn, 'sp_login', [$usuario, $hash]);

        if ($stmt !== false) {
            $operador = obtenerFila($stmt);

            if ($operador) {
                // ✅ Login exitoso — guardar datos en la sesión
                $_SESSION['id_operador'] = $operador['id_operador'];
                $_SESSION['nombre']      = $operador['nombre'];
                $_SESSION['usuario']     = $operador['usuario'];
                $_SESSION['rol']         = $operador['rol'];

                sqlsrv_free_stmt($stmt);
                sqlsrv_close($conn);

                // Redirigir al dashboard
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Usuario o contraseña incorrectos. Verifica tus datos.';
            }
        } else {
            $error = 'Error al conectar con el servidor. Intenta de nuevo.';
        }

        if (isset($conn)) sqlsrv_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar Sesión | Transmetro</title>
  <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>

<div class="login-page">

  <div class="login-card">

    <!-- Logo y nombre del sistema -->
    <div class="login-logo">
      <div class="icono">🚌</div>
      <h1>TRANSMETRO</h1>
      <p>Sistema de Control y Gestión</p>
    </div>

    <!-- Mensaje de error si existe -->
    <?php if ($error): ?>
    <div class="alerta-sistema alerta-error mb-3">
      <i class="bi bi-exclamation-circle-fill"></i>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- Formulario de login -->
    <form method="POST" action="login.php" class="form-custom">

      <!-- Campo: Usuario -->
      <div class="mb-3">
        <label for="usuario" class="form-label">
          <i class="bi bi-person me-1"></i> Usuario
        </label>
        <div class="input-group">
          <span class="input-group-text" style="border-color:#CFD8DC;">
            <i class="bi bi-person" style="color:#90A4AE;"></i>
          </span>
          <input
            type="text"
            id="usuario"
            name="usuario"
            class="form-control"
            placeholder="Ingresa tu usuario"
            value="<?= htmlspecialchars($usuario) ?>"
            autocomplete="username"
            autofocus
            required
            style="border-color:#CFD8DC;"
          >
        </div>
      </div>

      <!-- Campo: Contraseña -->
      <div class="mb-4">
        <label for="contrasena" class="form-label">
          <i class="bi bi-lock me-1"></i> Contraseña
        </label>
        <div class="input-group">
          <span class="input-group-text" style="border-color:#CFD8DC;">
            <i class="bi bi-lock" style="color:#90A4AE;"></i>
          </span>
          <input
            type="password"
            id="contrasena"
            name="contrasena"
            class="form-control"
            placeholder="Ingresa tu contraseña"
            autocomplete="current-password"
            required
            style="border-color:#CFD8DC;"
          >
          <!-- Botón para mostrar/ocultar contraseña -->
          <button type="button"
            class="input-group-text"
            onclick="togglePassword()"
            style="cursor:pointer; border-color:#CFD8DC;">
            <i class="bi bi-eye" id="iconoPassword" style="color:#90A4AE;"></i>
          </button>
        </div>
      </div>

      <!-- Recordar usuario -->
      <div class="mb-4 d-flex align-items-center justify-content-between">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="recordar" name="recordar">
          <label class="form-check-label" for="recordar" style="font-size:13px;">
            Recordar usuario
          </label>
        </div>
        <a href="#" style="font-size:13px; color:var(--azul-medio);">
          ¿Olvidaste tu contraseña?
        </a>
      </div>

      <!-- Botón de ingreso -->
      <button type="submit" class="btn-login">
        <i class="bi bi-box-arrow-in-right me-2"></i>
        Iniciar Sesión
      </button>

    </form>

    <!-- Pie del login -->
    <p style="text-align:center; margin-top:24px; font-size:11.5px; color:#90A4AE;">
      © 2026 TransUrb Consulting Group. Todos los derechos reservados.
    </p>

    <!-- Credenciales de prueba (solo en desarrollo) -->
    <div style="
      margin-top:16px; padding:12px 16px;
      background:#F5F7FA; border-radius:10px;
      font-size:12px; color:#78909C;
      border:1px dashed #CFD8DC;
    ">
      <strong>🔑 Credenciales de prueba:</strong><br>
      Admin: <code>admin</code> / <code>admin123</code><br>
      Supervisor: <code>supervisor</code> / <code>123</code>
    </div>

  </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Mostrar/ocultar contraseña
  function togglePassword() {
    const input = document.getElementById('contrasena');
    const icono = document.getElementById('iconoPassword');
    if (input.type === 'password') {
      input.type = 'text';
      icono.className = 'bi bi-eye-slash';
    } else {
      input.type = 'password';
      icono.className = 'bi bi-eye';
    }
  }
</script>
</body>
</html>
