<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.html");
    exit();
}

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8");

if (isset($_GET['id'])) {
    $id_mantenimiento = (int)$_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM mantenimientos_programados WHERE id = ?");
    $stmt->bind_param("i", $id_mantenimiento);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: Calendario.php");
        exit();
    } else {
        echo "Error al eliminar el registro: " . $conn->error;
    }
} else {
    header("Location: Calendario.php");
    exit();
}
?>