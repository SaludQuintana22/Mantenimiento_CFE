<?php
// Asegurarnos de que la sesión esté iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Prohibir que el navegador guarde en memoria caché estas páginas (BFcache)
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Wed, 11 Jan 1984 05:00:00 GMT");

// Validar si el usuario ha iniciado sesión usando la variable que define el login
if (!isset($_SESSION['usuario_id'])) {
    echo '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
          <script>
              document.addEventListener("DOMContentLoaded", function() {
                  Swal.fire({
                      icon: "error",
                      title: "¡Acceso denegado!",
                      text: "No has iniciado sesión. Por favor, inicia sesión para continuar.",
                      confirmButtonText: "Aceptar",
                      confirmButtonColor: "#d33",
                      allowOutsideClick: false,
                      allowEscapeKey: false
                  }).then((result) => {
                      if (result.isConfirmed) {
                          window.location.href = "/Mantenimiento_CFE/index.php";
                      }
                  });
              });
          </script>';
    exit();
}
const TIEMPO_LIMITE_SEG = 900;  // 15 minutos = 900 segundos.
const TIEMPO_AVISO_SEG  = 840;  // 14 minutos = 840 segundos.
?>