<?php
$servidor   = "localhost";
$usuario    = "root";
$password   = "";
$base_datos = "cfe_mantenimiento";

$conexion = mysqli_connect($servidor, $usuario, $password, $base_datos);

// Verificar si hubo error de conexión
if (!$conexion) {
    die("Fallo la conexión a la Base de Datos: " . mysqli_connect_error());
}

// Asegurar soporte completo para caracteres especiales y acentos
mysqli_set_charset($conexion, "utf8mb4");

// Alias para código orientado a objetos ($conn->query, $conn->prepare)
$conn = $conexion;
?>