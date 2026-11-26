<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['encontrado' => false, 'error' => 'Error de conexión']);
    exit();
}
$conn->set_charset("utf8");

$q = trim($_GET['q'] ?? '');
$respuesta = ['encontrado' => false];

if ($q !== '') {
    // Detectar automáticamente la columna de serie
    $columna_serie = 'numero_serie';
    $check = $conn->query("SHOW COLUMNS FROM equipos LIKE 'numero_serie'");
    if (!$check || $check->num_rows == 0) {
        $check2 = $conn->query("SHOW COLUMNS FROM equipos LIKE 'serie'");
        if ($check2 && $check2->num_rows > 0) $columna_serie = 'serie';
    }

    // Buscamos si existe EXACTAMENTE ese número de serie
    $sql = "SELECT $columna_serie as numero_serie, tipo, marca, modelo FROM equipos WHERE $columna_serie = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $q);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $respuesta = [
            'encontrado' => true,
            'numero_serie' => $row['numero_serie'],
            'tipo' => $row['tipo'],
            'marca' => $row['marca']
        ];
    }
    $stmt->close();
}

$conn->close();
echo json_encode($respuesta);
?>