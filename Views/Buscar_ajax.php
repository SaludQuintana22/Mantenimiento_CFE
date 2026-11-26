<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode([]);
    exit();
}
$conn->set_charset("utf8");

$q = $_GET['q'] ?? '';
if (trim($q) === '') {
    echo json_encode([]);
    exit();
}

$q_escaped = $conn->real_escape_string($q);
$resultados = [];

// 1. Buscar en Equipos (por tipo, marca o modelo)
$sql_eq = "SELECT id, tipo, marca, modelo FROM equipos WHERE tipo LIKE '%$q_escaped%' OR marca LIKE '%$q_escaped%' OR modelo LIKE '%$q_escaped%` LIMIT 5";
$res_eq = $conn->query($sql_eq);
if ($res_eq) {
    while ($row = $res_eq->fetch_assoc()) {
        $resultados[] = [
            'titulo' => "Equipo: " . $row['tipo'] . " " . $row['marca'] . " " . $row['modelo'],
            'descripcion' => "ID: " . $row['id'],
            'url' => "Equipos.php?id=" . $row['id']
        ];
    }
}

// 2. Buscar en Mantenimientos (por estado o descripción si existe la columna)
$checar_maint = $conn->query("SHOW TABLES LIKE 'mantenimientos_programados'");
if ($checar_maint && $checar_maint->num_rows > 0) {
    $sql_mn = "SELECT id, estado, fecha_programada FROM mantenimientos_programados WHERE estado LIKE '%$q_escaped%' OR id LIKE '%$q_escaped%' LIMIT 5";
    $res_mn = $conn->query($sql_mn);
    if ($res_mn) {
        while ($row = $res_mn->fetch_assoc()) {
            $resultados[] = [
                'titulo' => "Mantenimiento #MNT-" . $row['id'],
                'descripcion' => "Estado: " . $row['estado'] . " | Fecha: " . $row['fecha_programada'],
                'url' => "Mantenimientos.php?id=" . $row['id']
            ];
        }
    }
}

$conn->close();
echo json_encode($resultados);
?>
 <!-- Inactividad y Bloqueo (15 min) -->
    <?php include_once "../Includes/Inactividad.php"; ?>

    <!-- Boton de Ayuda y Soporte TIC -->
    <?php include_once "../Includes/Ayuda.php"; ?>
</body>
</html>