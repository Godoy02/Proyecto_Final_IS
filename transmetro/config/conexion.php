<?php
// ============================================================
// config/conexion.php
// Conexión PHP 8 ↔ Microsoft SQL Server
// ============================================================
//
// REQUISITOS PREVIOS:
// 1. PHP 8 instalado (XAMPP, WAMP o instalación nativa)
// 2. Extensión sqlsrv instalada:
//    - Descargar desde: https://learn.microsoft.com/es-es/sql/connect/php/download-drivers-php-sql-server
//    - Copiar php_sqlsrv_82_ts_x64.dll a la carpeta ext de PHP
//    - Agregar en php.ini: extension=php_sqlsrv_82_ts_x64
//    - Reiniciar el servidor web (Apache)
// 3. SQL Server con autenticación SQL habilitada
//    (En SSMS: Server Properties > Security > "SQL Server and Windows Authentication mode")
// 4. Habilitar usuario 'sa' o crear uno nuevo con permisos en DB_TRANSMETRO
//
// CONFIGURACIÓN DEL SERVIDOR:
// - Servidor local:        "localhost"  ó  ".\SQLEXPRESS"
// - SQL Server Express:    "(local)\SQLEXPRESS"
// - Servidor con instancia: "NOMBREPC\SQLEXPRESS"
// ============================================================

// ── PARÁMETROS DE CONEXIÓN ──────────────────────────────────
// Cambia estos valores según tu entorno

define('DB_SERVER',   'localhost');          // Nombre del servidor
define('DB_DATABASE', 'DB_TRANSMETRO');      // Nombre de la base de datos
define('DB_USER',     'sa');                 // Usuario SQL Server
define('DB_PASSWORD', 'TuContraseña123!');   // Contraseña (cámbiala)

// ── FUNCIÓN PRINCIPAL DE CONEXIÓN ───────────────────────────
function conectar() {
    $connectionInfo = [
        "Database"             => DB_DATABASE,
        "UID"                  => DB_USER,
        "PWD"                  => DB_PASSWORD,
        "CharacterSet"         => "UTF-8",
        "TrustServerCertificate" => true,    // Para desarrollo local
        "ConnectionPooling"    => true,
    ];

    $conn = sqlsrv_connect(DB_SERVER, $connectionInfo);

    if ($conn === false) {
        // En producción: loguear el error en un archivo, no mostrarlo
        $errores = sqlsrv_errors();
        error_log("Error de conexión SQL Server: " . print_r($errores, true));

        // Mostrar error genérico al usuario
        die('<div style="font-family:Arial;padding:20px;color:red;">
            <h3>Error de conexión a la base de datos</h3>
            <p>No se pudo conectar al servidor. Contacte al administrador.</p>
            <small>' . (ini_get('display_errors') ? htmlspecialchars($errores[0]['message']) : '') . '</small>
        </div>');
    }

    return $conn;
}

// ── FUNCIÓN: EJECUTAR STORED PROCEDURE ──────────────────────
// Uso: $resultado = ejecutarSP($conn, "sp_nombre", [$param1, $param2]);
function ejecutarSP($conn, $procedimiento, $parametros = []) {
    $sql = "EXEC $procedimiento";

    if (!empty($parametros)) {
        $placeholders = array_fill(0, count($parametros), '?');
        $sql .= ' ' . implode(', ', $placeholders);
    }

    $stmt = sqlsrv_query($conn, $sql, $parametros);

    if ($stmt === false) {
        error_log("Error en SP $procedimiento: " . print_r(sqlsrv_errors(), true));
        return false;
    }

    return $stmt;
}

// ── FUNCIÓN: OBTENER TODOS LOS RESULTADOS ───────────────────
// Convierte el resultado de un SP en un array asociativo
function obtenerResultados($stmt) {
    $datos = [];
    while ($fila = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $datos[] = $fila;
    }
    return $datos;
}

// ── FUNCIÓN: OBTENER UNA SOLA FILA ──────────────────────────
function obtenerFila($stmt) {
    return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
}

// ── FUNCIÓN: LIMPIAR ENTRADA DEL USUARIO ────────────────────
// Previene XSS (Cross-Site Scripting)
function limpiar($valor) {
    return htmlspecialchars(trim($valor), ENT_QUOTES, 'UTF-8');
}

// ── FUNCIÓN: REDIRIGIR CON MENSAJE ──────────────────────────
function redirigir($url, $tipo = 'success', $mensaje = '') {
    if ($mensaje) {
        $_SESSION['alerta_tipo']    = $tipo;
        $_SESSION['alerta_mensaje'] = $mensaje;
    }
    header("Location: $url");
    exit;
}

// ── VERIFICAR SESIÓN ACTIVA ──────────────────────────────────
// Incluir en cada página protegida: verificarSesion();
function verificarSesion() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['id_operador'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

// ── URL BASE DEL PROYECTO ────────────────────────────────────
// Ajusta según tu configuración de servidor
// Ejemplo: http://localhost/transmetro
define('BASE_URL', 'http://localhost/transmetro');
define('SITE_NAME', 'Transmetro — Sistema de Control');
?>
