<?php
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_erp = $conn->real_escape_string(trim($_POST['admin_erp']));
    $admin_pass = trim($_POST['admin_pass']);
    $target_erp = $conn->real_escape_string(trim($_POST['target_erp']));
    $new_pass = trim($_POST['new_pass']);

    // 1. Validar al Administrador buscando por correo o nombre_usuario y rol Administrador
    $sql_admin = "SELECT * FROM usuarios WHERE (correo = '$admin_erp' OR nombre_usuario = '$admin_erp') AND rol = 'Administrador' LIMIT 1";
    $res_admin = $conn->query($sql_admin);

    if ($res_admin && $res_admin->num_rows == 1) {
        $admin_data = $res_admin->fetch_assoc();
        
        // CORRECCIÓN: Verificar contraseña del administrador con password_verify
        if (password_verify($admin_pass, $admin_data['password'])) {
            
            // 2. Comprobar que el usuario a modificar exista (por correo o nombre_usuario)
            $sql_target = "SELECT * FROM usuarios WHERE correo = '$target_erp' OR nombre_usuario = '$target_erp' LIMIT 1";
            $res_target = $conn->query($sql_target);

            if ($res_target && $res_target->num_rows == 1) {
                
                // CORRECCIÓN: Cifrar la nueva contraseña antes de guardarla
                $nuevo_hash = password_hash($new_pass, PASSWORD_DEFAULT);

                // 3. Actualizar la contraseña cifrada del usuario seleccionado
                $sql_update = "UPDATE usuarios SET password = '$nuevo_hash' WHERE correo = '$target_erp' OR nombre_usuario = '$target_erp'";
                if ($conn->query($sql_update) === TRUE) {
                    echo "<script>
                            alert('Contraseña actualizada correctamente para el usuario: $target_erp');
                            window.location.href='../index.php';
                          </script>";
                } else {
                    echo "<script>
                            alert('Error al actualizar en la base de datos.');
                            window.location.href='recobrar.php';
                          </script>";
                }
            } else {
                echo "<script>
                        alert('El usuario que intenta modificar no existe en el sistema.');
                        window.location.href='recobrar.php';
                      </script>";
            }

        } else {
            echo "<script>
                    alert('Contraseña de Administrador incorrecta.');
                    window.location.href='recobrar.php';
                  </script>";
        }
    } else {
        echo "<script>
                alert('Credenciales de administrador inválidas o sin permisos.');
                window.location.href='recobrar.php';
              </script>";
    }
}
$conn->close();
?>