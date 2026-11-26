<?php
/**
 * CFE DIVISIÓN BAJÍO - TIC
 * Controlador y Redireccionador de Formatos Oficiales
 * Archivo: Views/Seleccionar_formato.php
 */

// 1. Control centralizado de seguridad y sesión
require_once "../Config/Seguridad.php";

// 2. Recoger los parámetros enviados desde Reportes.php
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin    = $_GET['fecha_fin'] ?? date('Y-m-t');
$region       = $_GET['region'] ?? 'TODAS';
$tipo_equipo  = strtoupper(trim($_GET['tipo_equipo'] ?? 'TODOS'));
$tipo_mant    = $_GET['tipo_mant'] ?? 'TODOS';
$estado       = $_GET['estado'] ?? 'TODOS';

// Armar los parámetros de forma limpia para la URL
$params_query = http_build_query([
    'fecha_inicio' => $fecha_inicio,
    'fecha_fin'    => $fecha_fin,
    'region'       => $region,
    'tipo_mant'    => $tipo_mant,
    'estado'       => $estado
]);

// 3. Evaluar y redirigir al formato correspondiente
if ($tipo_equipo === 'TP' || $tipo_equipo === 'TABLETA' || $tipo_equipo === 'TERMINAL PORTATIL') {
    // Formato de Terminales Portátiles / Tabletas
    header("Location: reporte_tableta.php?" . $params_query);
    exit();
} 
elseif ($tipo_equipo === 'PC' || $tipo_equipo === 'LAPTOP' || $tipo_equipo === 'COMPUTADORAS DE ESCRITORIO' || $tipo_equipo === 'CFEMATICO' || $tipo_equipo === 'CFETURNO') {
    // Formato de Computadoras, Laptops y CFEmáticos
    header("Location: Generar_reporte.php?tipo_equipo=" . urlencode($tipo_equipo) . "&" . $params_query);
    exit();
} 
else {
    // Si no seleccionó un tipo específico, avisa y regresa a Reportes
    echo "<script>
        alert('⚠️ Para generar el formato oficial de CFE, por favor selecciona específicamente: Laptops, Computadoras (PC) o Terminales Portátiles (TP).');
        window.location.href = 'Reportes.php';
    </script>";
    exit();
}
?>