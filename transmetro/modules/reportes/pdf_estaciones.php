<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$conn = conectar();
$stmt = ejecutarSP($conn, 'sp_reporte_estaciones');
$datos = obtenerResultados($stmt);
sqlsrv_close($conn);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte de Estaciones | Transmetro</title>
<style>
  @page { margin: 15mm 20mm; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #2c2c2c; }
  .header { background: #0D2B55; color: #fff; padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
  .header h1 { font-size: 18px; font-weight: 700; }
  .header .meta { font-size: 11px; color: rgba(255,255,255,.75); text-align: right; }
  .header .icono { font-size: 28px; }
  .info-bar { display: flex; gap: 20px; margin-bottom: 16px; background: #F5F7FA; padding: 10px 16px; border-radius: 8px; font-size: 11.5px; color: #546E7A; }
  .info-bar strong { color: #0D2B55; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  thead th { background: #0D2B55; color: #fff; padding: 9px 12px; text-align: left; font-size: 11.5px; font-weight: 600; }
  tbody tr:nth-child(even) { background: #F5F7FA; }
  tbody td { padding: 8px 12px; border-bottom: 1px solid #e8e8e8; vertical-align: middle; }
  .footer { text-align: center; font-size: 10.5px; color: #90A4AE; padding-top: 12px; border-top: 1px solid #ddd; }
  .no-print { text-align: center; margin-bottom: 20px; }
  .btn-print { background: #1565C0; color: #fff; border: none; padding: 10px 24px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; }
  @media print { .no-print { display: none !important; } }
</style>
</head>
<body>
<div class="no-print" style="background:#fff;padding:16px 0;">
  <button class="btn-print" onclick="window.print()">🖨️ Imprimir / Guardar como PDF</button>
  &nbsp;&nbsp;
  <a href="index.php" style="font-size:13px;color:#1565C0;">← Volver a Reportes</a>
</div>
<div class="header">
  <div><h1>🚌 Reporte de Estaciones</h1><div style="font-size:12px;color:rgba(255,255,255,.7);margin-top:4px;">Sistema Integral de Control y Gestión del Transmetro</div></div>
  <div class="meta">TransUrb Consulting Group<br>Generado: <?= date('d/m/Y H:i') ?><br>Operador: <?= htmlspecialchars($_SESSION['nombre']??'') ?></div>
</div>
<div class="info-bar">
  <span>📊 Total de registros: <strong><?= count($datos) ?></strong></span>
  <span>📅 Fecha de corte: <strong><?= date('d/m/Y') ?></strong></span>
</div>
<table>
  <thead><tr><th>Estación</th><th>Municipalidad</th><th>Ubicación</th><th>Accesos</th><th>Guardias</th><th>Líneas</th></tr></thead>
  <tbody>
    <?php if (empty($datos)): ?>
    <tr><td colspan="20" style="text-align:center;padding:20px;color:#90A4AE;">Sin registros</td></tr>
    <?php else: foreach ($datos as $row): ?>
    <tr><td><?= htmlspecialchars($row["estacion"]) ?></td><td><?= htmlspecialchars($row["municipalidad"]) ?></td><td><?= htmlspecialchars($row["ubicacion"]) ?></td><td><?= $row["total_accesos"] ?></td><td><?= $row["total_guardias"] ?></td><td style="font-size:11px;"><?= htmlspecialchars($row["lineas"]) ?></td></tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>
<div class="footer">
  © <?= date('Y') ?> TransUrb Consulting Group — Sistema Integral de Control del Transmetro — Municipalidad de Guatemala
</div>
</body></html>
