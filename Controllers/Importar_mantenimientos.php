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

$archivos = [
    "Programa_Mtto_2026_D123_EQUIPO_DE_COMPUTO_DISTRIBUCION (2).xlsx",
    "Programa_Mtto_2026_D123_TERMINAL_PORTATIL_DISTRIBUCION (2).xlsx",
    "Programa_Mtto_2026_D123_EQUIPO_DE_COMPUTO_COMERCIAL.xlsx",
    "Programa_Mtto_2026_D123_TERMINAL_PORTATIL_COMERCIAL.xlsx",
    "Programa_Mtto_2026_D123_CFEMATICO_COMERCIAL.xlsx",
    "Programa_Mtto_2026_D123_CFETURNO_COMERCIAL.xlsx"
];

echo "<h2>Iniciando la importación de programas de mantenimiento 2026...</h2><hr>";

$total_mantenimientos = 0;

foreach ($archivos as $nombre_archivo) {
    $archivo = file_exists($nombre_archivo) ? $nombre_archivo : (file_exists("../Docs/$nombre_archivo") ? "../Docs/$nombre_archivo" : "Docs/$nombre_archivo");
    if (!file_exists($archivo)) continue;

    if ($xlsx = SimpleXLSX::parse($archivo)) {
        $rows = $xlsx->rows();
        $header = $rows[0]; 
        
        $idx = [];
        foreach ($header as $i => $colName) {
            $idx[trim(strtolower($colName))] = $i;
        }

        echo "<p>Analizando mantenimientos en: <b>$archivo</b>...</p>";

        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            
            $idelemento = isset($idx['idelemento']) && isset($r[$idx['idelemento']]) ? trim($r[$idx['idelemento']]) : null;
            if (!$idelemento) continue; 

            // Buscar el ID interno del equipo en la base de datos según su idelemento
            $res = $conn->query("SELECT id FROM equipos WHERE idelemento = '$idelemento' LIMIT 1");
            if ($res && $res->num_rows > 0) {
                $row_eq = $res->fetch_assoc();
                $equipo_id = $row_eq['id'];

                // Barrer todas las columnas buscando patrones de semanas o fechas de mantenimiento (ej: Semana, Mes, Fecha)
                foreach ($header as $colIndex => $colName) {
                    $c_lower = strtolower($colName);
                    // Detectar columnas que correspondan a eventos o semanas de mantenimiento
                    if (strpos($c_lower, 'semana') !== false || strpos($c_lower, 'fecha') !== false || strpos($c_lower, 'mtto') !== false || strpos($c_lower, 'trimestre') !== false) {
                        $val_celda = isset($r[$colIndex]) ? trim($r[$colIndex]) : '';
                        
                        if ($val_celda !== '') {
                            $numero_semana = $conn->real_escape_string($colName);
                            $observaciones = $conn->real_escape_string($val_celda);
                            
                            // Insertar en mantenimientos_programados
                            $sql_mtto = "INSERT INTO mantenimientos_programados (equipo_id, numero_semana_o_evento, estado, observaciones) 
                                         VALUES ($equipo_id, '$numero_semana', 'Pendiente', '$observaciones')";
                            
                            if ($conn->query($sql_mtto)) {
                                $total_mantenimientos++;
                            }
                        }
                    }
                }
            }
        }
    }
}

echo "<hr><h3 style='color:green;'>¡Mantenimientos programados registrados con éxito!</h3>";
echo "<p>Se insertaron un total de <b>$total_mantenimientos</b> registros de mantenimiento en la base de datos <code>cfe_mantenimiento</code>.</p>";
echo "<a href='http://localhost/phpmyadmin/index.php?route=/database/structure&db=cfe_mantenimiento' target='_blank'>Ver tablas en phpMyAdmin</a>";

$conn->close();
?>