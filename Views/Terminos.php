<?php
// Si manejas sesiones en tu sistema, puedes iniciarla aquí si es necesario
// session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Términos y Privacidad - CFE Zona Salvatierra</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Hoja de estilos externa separada (Estilos-terminos.css) -->
    <link rel="stylesheet" href="Estilos-terminos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-terminos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-terminos.css?v=<?php echo time(); ?>">

    <!-- Favicon institucional -->
    <link rel="icon" href="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.href='Img/logo-cfe.png'" type="image/png">
</head>
<body class="terminos-layout">

    <!-- Encabezado Institucional CFE Responsivo -->
    <header class="header-cfe py-3 mb-4 shadow-sm">
        <div class="container header-container">
            <div class="brand-wrapper">
                <img src="/Mantenimiento_CFE/Img/logo-cfe.png" alt="Logo CFE" height="44" class="header-logo" onerror="this.onerror=null; this.src='Img/logo-cfe.png';">
                <div class="brand-text">
                    <h1 class="brand-title mb-0">Comisión Federal de Electricidad</h1>
                    <p class="brand-subtitle mb-0">Zona Salvatierra | Sistema Web de Gestión de Mantenimientos</p>
                </div>
            </div>
            <div class="header-actions">
                <a href="Inicio.php" class="btn btn-regresar shadow-sm">
                    <i class="fas fa-arrow-left"></i>
                    <span>Regresar</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Contenido Principal -->
    <main class="container my-2 my-md-4 main-content">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-9">
                
                <!-- Tarjeta Contenedora Principal -->
                <div class="card card-custom p-3 p-sm-4 p-md-5 mb-4">
                    
                    <div class="text-center page-header-box mb-4">
                        <span class="badge-institutional mb-2">Normativa & Cumplimiento</span>
                        <h2 class="page-title fw-bold text-dark">Políticas de Privacidad y Términos de Uso</h2>
                        <p class="page-description text-muted small">Información legal, condiciones normativas y protección de datos para el uso del sistema interno.</p>
                        <div class="cfe-divider"></div>
                    </div>

                    <!-- Navegación interna (Pestañas adaptadas para PC, Tablet y Celular) -->
                    <ul class="nav nav-pills legal-tabs mb-4 justify-content-center" id="legalTab" role="tablist">
                        <li class="nav-item flex-fill flex-sm-grow-0" role="presentation">
                            <button class="nav-link active fw-bold w-100" id="terminos-tab" data-bs-toggle="pill" data-bs-target="#terminos" type="button" role="tab" aria-controls="terminos" aria-selected="true">
                                <i class="fas fa-file-contract me-2"></i> Términos y Condiciones
                            </button>
                        </li>
                        <li class="nav-item flex-fill flex-sm-grow-0 mt-2 mt-sm-0" role="presentation">
                            <button class="nav-link fw-bold w-100" id="privacidad-tab" data-bs-toggle="pill" data-bs-target="#privacidad" type="button" role="tab" aria-controls="privacidad" aria-selected="false">
                                <i class="fas fa-user-shield me-2"></i> Aviso de Privacidad
                            </button>
                        </li>
                    </ul>

                    <!-- Contenido de las Pestañas -->
                    <div class="tab-content" id="legalTabContent">
                        
                        <!-- Sección 1: Términos y Condiciones -->
                        <div class="tab-pane fade show active" id="terminos" role="tabpanel" aria-labelledby="terminos-tab">
                            <div class="content-box">
                                <div class="section-header">
                                    <div class="section-icon">
                                        <i class="fas fa-book-open"></i>
                                    </div>
                                    <h3 class="section-title">Condiciones de Uso del Sistema</h3>
                                </div>
                                
                                <div class="legal-article">
                                    <h4 class="article-title"><span class="article-num">I</span> Objeto del Sistema</h4>
                                    <p class="article-text">
                                        El presente sistema web tiene como propósito exclusivo la gestión, control y programación de mantenimientos preventivos y correctivos para los equipos e infraestructura de la <strong>Comisión Federal de Electricidad (CFE)</strong>, Zona Salvatierra / División Bajío. El acceso y uso de esta plataforma están reservados estrictamente para el personal autorizado y capacitado.
                                    </p>
                                </div>

                                <div class="legal-article">
                                    <h4 class="article-title"><span class="article-num">II</span> Acceso y Credenciales de Usuario</h4>
                                    <ul class="legal-list">
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Cada usuario es responsable directo e intransferible de mantener la estricta confidencialidad de sus credenciales de acceso (usuario institucional y contraseña).</span>
                                        </li>
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Queda prohibido compartir o ceder el acceso a terceras personas. Todas las transacciones y operaciones realizadas bajo una sesión activa se considerarán responsabilidad directa del titular de la cuenta.</span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="legal-article">
                                    <h4 class="article-title"><span class="article-num">III</span> Uso Aceptable y Manejo de Información</h4>
                                    <ul class="legal-list">
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>La información registrada en la plataforma (inventarios, bitácoras de servicio, reportes técnicos y correos de notificación) es de carácter institucional y confidencial.</span>
                                        </li>
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Está estrictamente prohibido alterar, sustraer, manipular o eliminar registros fuera de los protocolos y procedimientos normativos autorizados por la División Bajío.</span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="callout-box mt-4">
                                    <div class="callout-icon">
                                        <i class="fas fa-info-circle"></i>
                                    </div>
                                    <div class="callout-content">
                                        <strong>Cumplimiento de Seguridad Informática:</strong>
                                        <p class="mb-0">Cualquier irregularidad en el uso del sistema será notificada a la Jefatura de Tecnologías de la Información y Comunicaciones (TIC) y a las instancias de control interno correspondientes.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sección 2: Aviso de Privacidad -->
                        <div class="tab-pane fade" id="privacidad" role="tabpanel" aria-labelledby="privacidad-tab">
                            <div class="content-box">
                                <div class="section-header">
                                    <div class="section-icon">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <h3 class="section-title">Aviso de Protección de Datos</h3>
                                </div>

                                <div class="legal-article">
                                    <h4 class="article-title"><span class="article-num">I</span> Responsable del Tratamiento de los Datos</h4>
                                    <p class="article-text">
                                        El área encargada del desarrollo y administración del sistema web de mantenimientos en la <strong>CFE Zona Salvatierra / División Bajío (Área TIC)</strong> es la responsable del resguardo y confidencialidad de los datos personales e institucionales que se procesen a través de esta plataforma.
                                    </p>
                                </div>

                                <div class="legal-article">
                                    <h4 class="article-title"><span class="article-num">II</span> Datos Recabados</h4>
                                    <p class="article-text mb-2">Para el correcto desempeño operativo, el sistema procesa exclusivamente la siguiente información:</p>
                                    <ul class="legal-list">
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Nombre completo y RPE del personal administrativo, técnico u operativo custodio de los equipos.</span>
                                        </li>
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Dirección de correo electrónico institucional para la emisión de alertas, reportes y programaciones periódicas.</span>
                                        </li>
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Bitácoras de auditoría interna de actividad técnica (fechas, horas, números de serie y diagnósticos).</span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="legal-article">
                                    <h4 class="article-title"><span class="article-num">III</span> Finalidad del Tratamiento</h4>
                                    <ul class="legal-list">
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Planificar y ejecutar el programa de mantenimientos preventivos y correctivos del parque informático.</span>
                                        </li>
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Despachar recordatorios y alertas automáticas sobre mantenimientos programados o vencidos.</span>
                                        </li>
                                        <li>
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <span>Generar informes estadísticos y actas técnicas de entrega-recepción de equipos.</span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="legal-article">
                                    <h4 class="article-title"><span class="article-num">IV</span> Medidas de Seguridad y Resguardo</h4>
                                    <p class="article-text mb-0">
                                        La plataforma implementa controles técnicos rigurosos, tales como cifrado de sesiones, consultas parametrizadas con sentencias preparadas para prevenir inyecciones SQL y validación de perfiles autorizados, asegurando la confidencialidad, disponibilidad e integridad de los datos institucionales.
                                    </p>
                                </div>

                                <div class="callout-box mt-4">
                                    <div class="callout-icon">
                                        <i class="fas fa-envelope-shield"></i>
                                    </div>
                                    <div class="callout-content">
                                        <strong>Contacto y Soporte TIC:</strong>
                                        <p class="mb-0">Para cualquier consulta relacionada con la privacidad de los datos o incidencias técnicas, comuníquese a la extensión de soporte TIC o mediante correo a la Jefatura de Informática Zona Salvatierra.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>

            </div>
        </div>
    </main>

    <!-- Pie de página Institucional -->
    <footer class="footer-cfe py-3 text-center">
        <div class="container">
            <p class="mb-0 text-muted small">
                Comisión Federal de Electricidad &copy; <?php echo date('Y'); ?> &bull; Zona Salvatierra / División Bajío &bull; Todos los derechos reservados.
            </p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
     <!-- Inactividad y Bloqueo (15 min) -->
    <?php include_once "../Includes/Inactividad.php"; ?>

    <!-- Boton de Ayuda y Soporte TIC -->
    <?php include_once "../Includes/Ayuda.php"; ?>

    <script>
// ==========================================================
// CANDADO DE NAVEGACIÓN: BLOQUEAR FLECHA "ATRÁS" DEL NAVEGADOR
// ==========================================================
(function () {
    // Agrega el estado actual al historial
    window.history.pushState(null, "", window.location.href);

    // Cuando el usuario presiona la flecha "Atrás" (evento popstate)
    window.onpopstate = function () {
        // Vuelve a forzar la pantalla actual en el historial
        window.history.pushState(null, "", window.location.href);
    };
})();
</script>
</body>

</html>
