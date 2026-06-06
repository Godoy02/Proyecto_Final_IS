<?php
session_start(); require_once '../../config/conexion.php'; verificarSesion();
$conn = conectar();
$datos = obtenerResultados(ejecutarSP($conn, 'sp_reporte_estaciones'));
sqlsrv_close($conn);
// Enviar headers para descarga de Excel/CSV
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="excel_estaciones_'.date('Ymd_Hi').'.xls"');
header('Cache-Control: max-age=0');
echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel
?>
Estación\tMunicipalidad\tUbicación\tAccesos\tGuardias\tLíneas
<?php foreach ($datos as $row): ?>
<?php
  echo implode("\t", array_map(function($v){ 
    return '"'.str_replace('"','""',(string)$v).'"'; 
  }, array_values($row)))."\n";
?>
<?php endforeach; ?>
