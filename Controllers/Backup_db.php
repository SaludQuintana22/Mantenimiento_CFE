<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../Index.php");
    exit();
}

require_once "../Config/Conexion.php";

$nombre_db = $base_datos ?? 'cfe_mantenimiento';
$fecha = date('Y-m-d_H-i-s');
$nombre_archivo = "Respaldo_{$nombre_db}_{$fecha}.sql";

// Encabezados para forzar la descarga directa del archivo .sql
header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo "-- ==========================================================\n";
echo "-- RESPALDO AUTOMÁTICO DE BASE DE DATOS CFE\n";
echo "-- Base de datos: {$nombre_db}\n";
echo "-- Fecha de generación: " . date('Y-m-d H:i:s') . "\n";
echo "-- Generado por usuario: " . ($_SESSION['nombre_usuario'] ?? 'Administrador') . "\n";
echo "-- Comisión Federal de Electricidad - División Bajío\n";
echo "-- ==========================================================\n\n";

echo "SET FOREIGN_KEY_CHECKS = 0;\n\n";

// Obtener todas las tablas
$tablas = [];
$res_tablas = mysqli_query($conexion, "SHOW TABLES");
if ($res_tablas) {
    while ($row = mysqli_fetch_row($res_tablas)) {
        $tablas[] = $row[0];
    }
}

foreach ($tablas as $tabla) {
    echo "-- ----------------------------------------------------------\n";
    echo "-- Estructura y datos de la tabla `{$tabla}`\n";
    echo "-- ----------------------------------------------------------\n";
    echo "DROP TABLE IF EXISTS `{$tabla}`;\n";

    // Estructura
    $res_create = mysqli_query($conexion, "SHOW CREATE TABLE `{$tabla}`");
    if ($res_create && $row_create = mysqli_fetch_row($res_create)) {
        echo $row_create[1] . ";\n\n";
    }

    // Datos
    $res_data = mysqli_query($conexion, "SELECT * FROM `{$tabla}`");
    if ($res_data && mysqli_num_rows($res_data) > 0) {
        $num_fields = mysqli_num_fields($res_data);
        
        echo "INSERT INTO `{$tabla}` VALUES\n";
        $filas = [];
        while ($row_data = mysqli_fetch_row($res_data)) {
            $valores = [];
            for ($i = 0; $i < $num_fields; $i++) {
                if (is_null($row_data[$i])) {
                    $valores[] = "NULL";
                } elseif (is_numeric($row_data[$i])) {
                    $valores[] = $row_data[$i];
                } else {
                    $valores[] = "'" . mysqli_real_escape_string($conexion, $row_data[$i]) . "'";
                }
            }
            $filas[] = "(" . implode(", ", $valores) . ")";
        }
        echo implode(",\n", $filas) . ";\n\n";
    }
}

echo "SET FOREIGN_KEY_CHECKS = 1;\n";
exit();
