<?php
session_start();
require_once "../Config/Conexion.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $erp = trim($_POST['correo'] ?? '');
    $password_ingresado = trim($_POST['password'] ?? '');

    if (empty($erp) || empty($password_ingresado)) {
        echo "<script>
                alert('Por favor complete todos los campos.');
                window.location.href='../index.php';
              </script>";
        exit();
    }

    // Consulta preparada para blindar contra inyección SQL
    $stmt = mysqli_prepare($conexion, "SELECT id, nombre_usuario, password, rol, correo FROM usuarios WHERE correo = ? OR nombre_usuario = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $erp, $erp);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        if ($resultado && mysqli_num_rows($resultado) === 1) {
            $usuario = mysqli_fetch_assoc($resultado);
            
            // Validación segura con password_verify
            if (password_verify($password_ingresado, $usuario['password'])) {
                // Guardar sesión y entrar directamente
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['nombre_usuario'] = $usuario['nombre_usuario'];
                $_SESSION['rol'] = $usuario['rol'];
                $_SESSION['correo'] = $usuario['correo'];

                mysqli_stmt_close($stmt);
                mysqli_close($conexion);
                echo "<!DOCTYPE html><html><head><script>window.location.replace('../Views/Inicio.php');</script></head><body></body></html>";
                exit();
            } else {
                mysqli_stmt_close($stmt);
                mysqli_close($conexion);
                // Contraseña incorrecta
                echo "<script>
                        alert('Contraseña incorrecta. Verifique sus datos.');
                        window.location.href='../index.php';
                      </script>";
                exit();
            }
        } else {
            mysqli_stmt_close($stmt);
            mysqli_close($conexion);
            // Usuario no encontrado
            echo "<script>
                    alert('El usuario o ERP ingresado no está registrado.');
                    window.location.href='../index.php';
                  </script>";
            exit();
        }
    }
}
if (isset($conexion)) {
    mysqli_close($conexion);
}
?>