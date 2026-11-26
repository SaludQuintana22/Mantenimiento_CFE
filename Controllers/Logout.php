<?php
/**
 * Cierre de Sesión Seguro
 * CFE División Bajío - Sistema de Mantenimiento Preventivo
 */

// 1. Iniciar o reanudar sesión sólo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Limpiar todas las variables de sesión
$_SESSION = array();

// 3. Destruir la cookie de sesión en el navegador
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Destruir completamente los datos de sesión en el servidor
session_destroy();

// 5. Redirección por cabecera HTTP
if (!headers_sent()) {
    header("Location: Index.php");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta http-equiv="refresh" content="0; url=Index.php">
    <title>Cerrando sesión... | CFE</title>
    <script type="text/javascript">
        // Reemplazo inmediato en el historial para bloquear la flecha atrás
        window.location.replace("Index.php");
    </script>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; padding-top: 60px; background-color: #f8fafc; color: #1e293b;">
    <p style="font-size: 16px; font-weight: 600;">Cerrando sesión de forma segura...</p>
    <p style="font-size: 14px; color: #64748b;">
        Si la página no carga automáticamente, <a href="Index.php" style="color: #007a58; font-weight: bold; text-decoration: underline;">haz clic aquí para ir al inicio de sesión</a>.
    </p>
    <script type="text/javascript">
        window.location.href = "Index.php";
    </script>
</body>
</html>