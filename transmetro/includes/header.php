<?php
// ============================================================
// includes/header.php
// Cabecera HTML reutilizable para todas las páginas
// Uso: include_once '../../includes/header.php';
//      $titulo_pagina = 'Mi Página';  (definir antes de incluir)
// ============================================================

if (!isset($titulo_pagina)) $titulo_pagina = 'Sistema Transmetro';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($titulo_pagina) ?> | Transmetro</title>

  <!-- Bootstrap 5 CSS -->
  <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

  <!-- Bootstrap Icons -->
  <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- Estilos del sistema -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/styles.css">

  <!-- Favicon personalizado -->
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🚌</text></svg>">
</head>
<body>
