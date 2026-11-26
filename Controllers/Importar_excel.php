<?php
set_time_limit(300);
ini_set('memory_limit', '512M');

require_once 'SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Lista exacta de tus archivos en la carpeta mantenimiento-cfe
$archivos = [
    "Programa_Mtto_2026_D123_EQUIPO_DE_COMPUTO_DISTRIBUCION (2).xlsx",
    "Programa_Mtto_2026_D123_TERMINAL_PORTATIL_DISTRIBUCION (2).xlsx",
    "Programa_Mtto_2026_D123_EQUIPO_DE_COMPUTO_COMERCIAL.xlsx",
    "Programa_Mtto_2026_D123_TERMINAL_PORTATIL_COMERCIAL.xlsx",
    "Programa_Mtto_2026_D123_CFEMATICO_COMERCIAL.xlsx",
    "Programa_Mtto_2026_D123_CFETURNO_COMERCIAL.xlsx"
];

echo "<h2>Iniciando la importación automática de equipos y mantenimientos...</h2><hr>";

$total_importados = 0;

foreach ($archivos as $nombre_archivo) {
    $archivo = file_exists($nombre_archivo) ? $nombre_archivo : (file_exists("../Docs/$nombre_archivo") ? "../Docs/$nombre_archivo" : "Docs/$nombre_archivo");
    if (!file_exists($archivo)) {
        echo "<p style='color:red;'>No se encontró el archivo: $nombre_archivo</p>";
        continue;
    }

    if ($xlsx = SimpleXLSX::parse($archivo)) {
        $rows = $xlsx->rows();
        $header = $rows[0]; 
        
        $idx = [];
        foreach ($header as $i => $colName) {
            $idx[trim(strtolower($colName))] = $i;
        }

        echo "<p>Procesando archivo: <b>$archivo</b> (" . (count($rows) - 1) . " registros encontrados)...</p>";

        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            
            $idelemento = isset($idx['idelemento']) && isset($r[$idx['idelemento']]) && $r[$idx['idelemento']] !== '' ? $r[$idx['idelemento']] : null;
            if (!$idelemento) continue; 

            $tipo = isset($idx['tipo']) ? $conn->real_escape_string($r[$idx['tipo']]) : '';
            $subtipo = isset($idx['subtipo']) ? $conn->real_escape_string($r[$idx['subtipo']]) : '';
            $marca = isset($idx['marca']) ? $conn->real_escape_string($r[$idx['marca']]) : '';
            $modelo = isset($idx['modelo']) ? $conn->real_escape_string($r[$idx['modelo']]) : '';
            $serie = isset($idx['serie']) ? $conn->real_escape_string($r[$idx['serie']]) : '';
            $inventario = isset($idx['inventario']) && $r[$idx['inventario']] !== '' ? $r[$idx['inventario']] : 0;
            $descripcion = isset($idx['descripcion']) ? $conn->real_escape_string($r[$idx['descripcion']]) : '';
            $atiende = isset($idx['atiende']) ? $conn->real_escape_string($r[$idx['atiende']]) : '';
            $entidad = isset($idx['entidad']) ? $conn->real_escape_string($r[$idx['entidad']]) : '';
            $municipio = isset($idx['municipio']) ? $conn->real_escape_string($r[$idx['municipio']]) : '';

            $sql = "INSERT INTO equipos (idelemento, tipo, subtipo, marca, modelo, serie, inventario, descripcion, atiende, entidad, municipio) 
                    VALUES ('$idelemento', '$tipo', '$subtipo', '$marca', '$modelo', '$serie', '$inventario', '$descripcion', '$atiende', '$entidad', '$municipio')
                    ON DUPLICATE KEY UPDATE marca='$marca', modelo='$modelo', atiende='$atiende', municipio='$municipio'";
            
            if ($conn->query($sql)) {
                $total_importados++;
            }
        }
    } else {
        echo "<p style='color:red;'>Error al leer $archivo: " . SimpleXLSX::parseError() . "</p>";
    }
}

echo "<hr><h3 style='color:green;'>¡Proceso de importación finalizado con éxito!</h3>";
echo "<p>Se registraron/actualizaron un total de <b>$total_importados</b> elementos en la base de datos <code>cfe_mantenimiento</code>.</p>";
echo "<a href='http://localhost/phpmyadmin/index.php?route=/database/structure&db=cfe_mantenimiento' target='_blank'>Ver datos en phpMyAdmin</a>";

$conn->close();
?>