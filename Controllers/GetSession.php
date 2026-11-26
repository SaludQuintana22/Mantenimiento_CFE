<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Credentials: true");

if (isset($_SESSION['usuario_id'])) {
    echo json_encode([
        'logged' => true,
        'nombre' => $_SESSION['nombre_usuario'],
        'rol' => $_SESSION['rol'],
        'correo' => $_SESSION['correo']
    ]);
} else {
    echo json_encode(['logged' => false]);
}
?>