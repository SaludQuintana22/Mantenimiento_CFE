<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: Index.php");
    exit();
}

include (__DIR__ . "/../Config/Conexion.php");

$nombre_usuario = $_SESSION['nombre_usuario'] ?? 'Ing. R. Martínez';
$rol_usuario = $_SESSION['rol'] ?? 'Administrador TIC';

$palabras = explode(" ", trim($nombre_usuario));
$iniciales = "";
if (count($palabras) >= 2) {
    $iniciales = mb_substr($palabras[0], 0, 1) . mb_substr($palabras[1], 0, 1);
} else {
    $iniciales = mb_substr($nombre_usuario, 0, 2);
}
$iniciales = mb_strtoupper($iniciales);

$mensaje = "";
$tipo_alerta = "";

// Procesar formulario al enviar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_division = $_POST['nombre_division'] ?? '';
    $area_depto = $_POST['area_depto'] ?? '';
    $correo_soporte = $_POST['correo_soporte'] ?? '';
    $zona_operativa = $_POST['zona_operativa'] ?? '';
    $ciclo_revision = intval($_POST['ciclo_revision'] ?? 6);
    $dias_alerta = intval($_POST['dias_alerta'] ?? 15);
    $notif_correo = isset($_POST['notif_correo']) ? 1 : 0;
    $bloquear_vencidos = isset($_POST['bloquear_vencidos']) ? 1 : 0;
    $tiempo_inactividad = intval($_POST['tiempo_inactividad'] ?? 30);
    $frecuencia_respaldo = $_POST['frecuencia_respaldo'] ?? 'Diario (02:00 AM)';

    $sql_check = "SELECT id FROM configuracion WHERE id = 1";
    $res_check = mysqli_query($conexion, $sql_check);

    if ($res_check && mysqli_num_rows($res_check) > 0) {
        $sql_query = "UPDATE configuracion SET 
                        nombre_division = '$nombre_division', 
                        area_depto = '$area_depto', 
                        correo_soporte = '$correo_soporte', 
                        zona_operativa = '$zona_operativa', 
                        ciclo_revision = $ciclo_revision, 
                        dias_alerta = $dias_alerta, 
                        notif_correo = $notif_correo, 
                        bloquear_vencidos = $bloquear_vencidos, 
                        tiempo_inactividad = $tiempo_inactividad, 
                        frecuencia_respaldo = '$frecuencia_respaldo' 
                      WHERE id = 1";
    } else {
        $sql_query = "INSERT INTO configuracion (id, nombre_division, area_depto, correo_soporte, zona_operativa, ciclo_revision, dias_alerta, notif_correo, bloquear_vencidos, tiempo_inactividad, frecuencia_respaldo) 
                      VALUES (1, '$nombre_division', '$area_depto', '$correo_soporte', '$zona_operativa', $ciclo_revision, $dias_alerta, $notif_correo, $bloquear_vencidos, $tiempo_inactividad, '$frecuencia_respaldo')";
    }

    if (mysqli_query($conexion, $sql_query)) {
        $mensaje = "Configuración actualizada correctamente.";
        $tipo_alerta = "success";
    } else {
        $mensaje = "Error al actualizar la configuración: " . mysqli_error($conexion);
        $tipo_alerta = "error";
    }
}

// Obtener los valores actuales de la base de datos
$config = [
    'nombre_division' => 'CFE División Bajío',
    'area_depto' => 'Tecnologías de la Información y Comunicaciones (TIC)',
    'correo_soporte' => 'soporte.tic.bajio@cfe.mx',
    'zona_operativa' => 'Guanajuato / Bajío',
    'ciclo_revision' => 6,
    'dias_alerta' => 15,
    'notif_correo' => 1,
    'bloquear_vencidos' => 1,
    'tiempo_inactividad' => 30,
    'frecuencia_respaldo' => 'Diario (02:00 AM)'
];

$res_cfg = mysqli_query($conexion, "SELECT * FROM configuracion WHERE id = 1");
if ($res_cfg && $row_cfg = mysqli_fetch_assoc($res_cfg)) {
    $config = array_merge($config, $row_cfg);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Configuración - CFE División Bajío</title>
    
    <!-- Enlace a la hoja de estilos con forzado anti-caché -->
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-configuracion.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-configuracion.css?v=<?php echo time(); ?>">
    <link rel="icon" href="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.href='Img/logo-cfe.png'" type="image/png">

    <style>
        /* Candado esencial: La barra superior móvil NUNCA debe mostrarse en PC */
        .mobile-topbar { display: none !important; }
        .sidebar-overlay { display: none !important; }
        
        @media screen and (max-width: 1024px) {
            .mobile-topbar { display: flex !important; }
            .sidebar-overlay.active { display: block !important; }
        }
    </style>
</head>
<body class="dashboard-layout">

    <!-- 1. Barra Superior Móvil con Botón Hamburguesa -->
    <header class="mobile-topbar">
        <button type="button" class="btn-hamburger" id="btnToggleSidebar" aria-label="Abrir Menú">
            ☰
        </button>
        <div class="mobile-brand">
            <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='Img/logo-cfe.png'" alt="CFE" style="height: 28px; width: auto; max-width: 90px; object-fit: contain;">
            <span>División Bajío TIC</span>
        </div>
        <div class="user-avatar-mobile">
            <?php echo htmlspecialchars($iniciales); ?>
        </div>
    </header>

    <!-- 2. Fondo Oscuro para cerrar menú móvil al tocar fuera -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- 3. Menú Lateral -->
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand-box">
                <div style="display: flex; align-items: center; gap: 10px; width: 100%;">
                    <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='Img/logo-cfe.png'" alt="CFE Logo" style="width: 35px; height: auto;">
                    <div class="brand-text">
                        <span class="brand-title">División Bajío - TIC</span>
                    </div>
                </div>
            </div>

            <div class="menu-section-label">MÓDULOS</div>
            
            <nav class="sidebar-nav">
                <a href="Inicio.php" class="nav-item"><span class="nav-icon">🏠</span> Inicio</a>
                <a href="Equipos.php" class="nav-item"><span class="nav-icon">💻</span> Equipos</a>
                <a href="Mantenimientos.php" class="nav-item"><span class="nav-icon">🛠️</span> Mantenimientos</a>
                <a href="Calendario.php" class="nav-item"><span class="nav-icon">📅</span> Calendario</a>
                <a href="Reportes.php" class="nav-item"><span class="nav-icon">📊</span> Reportes</a>
                <a href="configuracion.php" class="nav-item active"><span class="nav-icon">⚙️</span> Configuración</a>
                <a href="Terminos.php" class="nav-item"><span class="nav-icon">📄</span> Términos y Privacidad</a>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <div class="user-card-mini">
                <div class="user-avatar-badge"><?php echo $iniciales; ?></div>
                <div>
                    <span class="user-name-mini"><?php echo htmlspecialchars($nombre_usuario); ?></span>
                </div>
            </div>
            <a href="/Mantenimiento_CFE/Index.php" class="logout-link" style="display: block; margin-top: 10px; font-size: 13px; color: #ff6b6b; text-decoration: none; padding-left: 5px;">🚪 Cerrar sesión</a>
        </div>
    </aside>

    <!-- 4. Contenedor Principal -->
    <div class="main-container">
        
        <header class="topbar">
            <div class="topbar-path">
                División Bajío > TIC > <span class="path-current">Configuración</span>
            </div>
            <div class="topbar-row-main">
                <h1 class="page-main-title">Configuración del Sistema</h1>
                
                <div class="topbar-right">
                    <div class="search-box">
                        <span class="search-icon">🔍</span>
                        <input type="text" placeholder="Buscar equipos, mantenimientos...">
                    </div>
                    
                    <button class="icon-btn-top" title="Notificaciones">🔔</button>
                    
                    <div class="user-profile-pill">
                        <div class="pill-avatar"><?php echo $iniciales; ?></div>
                        <div class="pill-text">
                            <strong><?php echo htmlspecialchars($nombre_usuario); ?></strong>
                            <small><?php echo htmlspecialchars($rol_usuario); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="dashboard-content">
            
            <?php if (!empty($mensaje)): ?>
                <div class="alert-toast alert-<?php echo $tipo_alerta; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <form action="Configuracion.php" method="POST">
                <div class="config-header-row">
                    <div>
                        <h2>Parámetros Generales y Preferencias</h2>
                        <p class="subtitle-info">Administra los ajustes globales del sistema de gestión para la División Bajío</p>
                    </div>
                    <div class="config-actions">
                        <a href="Configuracion.php" class="btn-secondary-cfe" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">Cancelar</a>
                        <button type="submit" class="btn-primary-cfe">Guardar Cambios</button>
                    </div>
                </div>

                <div class="config-workspace">
                    
                    <!-- SECCIÓN 1: PERFIL DE LA DIVISIÓN -->
                    <div class="config-card">
                        <div class="config-card-header">
                            <h3>🏢 Datos de la División</h3>
                            <p>Información institucional reflejada en reportes y encabezados.</p>
                        </div>
                        <div class="config-card-body">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Nombre de la División</label>
                                    <input type="text" name="nombre_division" value="<?php echo htmlspecialchars($config['nombre_division']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Área o Departamento</label>
                                    <input type="text" name="area_depto" value="<?php echo htmlspecialchars($config['area_depto']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Correo Institucional de Soporte</label>
                                    <input type="email" name="correo_soporte" value="<?php echo htmlspecialchars($config['correo_soporte']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Zona Operativa Base</label>
                                    <select name="zona_operativa">
                                        <option value="Guanajuato / Bajío" <?php echo ($config['zona_operativa'] == 'Guanajuato / Bajío') ? 'selected' : ''; ?>>Guanajuato / Bajío</option>
                                        <option value="Querétaro" <?php echo ($config['zona_operativa'] == 'Querétaro') ? 'selected' : ''; ?>>Querétaro</option>
                                        <option value="San Luis Potosí" <?php echo ($config['zona_operativa'] == 'San Luis Potosí') ? 'selected' : ''; ?>>San Luis Potosí</option>
                                        <option value="Aguascalientes" <?php echo ($config['zona_operativa'] == 'Aguascalientes') ? 'selected' : ''; ?>>Aguascalientes</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2: PARÁMETROS DE MANTENIMIENTO -->
                    <div class="config-card">
                        <div class="config-card-header">
                            <h3>🛠️ Parámetros de Mantenimiento Preventivo</h3>
                            <p>Configura las reglas de asignación y alertas automáticas de equipos.</p>
                        </div>
                        <div class="config-card-body">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Ciclo Predeterminado de Revisión (Meses)</label>
                                    <input type="number" name="ciclo_revision" value="<?php echo intval($config['ciclo_revision']); ?>" min="1" required>
                                </div>
                                <div class="form-group">
                                    <label>Días de Anticipación para Alerta de Vencimiento</label>
                                    <input type="number" name="dias_alerta" value="<?php echo intval($config['dias_alerta']); ?>" min="1" required>
                                </div>
                                <div class="form-group checkbox-group-full">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="notif_correo" value="1" <?php echo ($config['notif_correo'] == 1) ? 'checked' : ''; ?>> Enviar notificaciones automáticas por correo al técnico asignado
                                    </label>
                                </div>
                                <div class="form-group checkbox-group-full">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="bloquear_vencidos" value="1" <?php echo ($config['bloquear_vencidos'] == 1) ? 'checked' : ''; ?>> Bloquear equipos con mantenimiento vencido en el sistema
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 3: SEGURIDAD Y RESPALDOS -->
                    <div class="config-card">
                        <div class="config-card-header">
                            <h3>🔒 Seguridad y Respaldos del Sistema</h3>
                            <p>Gestión de sesiones, políticas de acceso y respaldos de la base de datos.</p>
                        </div>
                        <div class="config-card-body">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Tiempo Límite de Inactividad (Minutos)</label>
                                    <input type="number" name="tiempo_inactividad" value="<?php echo intval($config['tiempo_inactividad']); ?>" min="5" required>
                                </div>
                                <div class="form-group">
                                    <label>Frecuencia de Respaldo Automático BD</label>
                                    <select name="frecuencia_respaldo">
                                        <option value="Diario (02:00 AM)" <?php echo ($config['frecuencia_respaldo'] == 'Diario (02:00 AM)') ? 'selected' : ''; ?>>Diario (02:00 AM)</option>
                                        <option value="Semanal" <?php echo ($config['frecuencia_respaldo'] == 'Semanal') ? 'selected' : ''; ?>>Semanal</option>
                                        <option value="Mensual" <?php echo ($config['frecuencia_respaldo'] == 'Mensual') ? 'selected' : ''; ?>>Mensual</option>
                                    </select>
                                </div>
                            </div>
                            <div class="backup-action-row">
                                <a href="../Controllers/Backup_db.php" class="btn-outline-cfe" style="text-decoration:none; display:inline-flex; align-items:center; gap:8px;">📥 Descargar Respaldo Manual de Base de Datos (.sql)</a>
                                <span class="backup-info">Exportación instantánea en formato SQL para phpMyAdmin</span>
                            </div>
                        </div>
                    </div>

                </div>
            </form>

        </main>
    </div>

    <!-- Script del Menú Hamburguesa -->
    <script>
    const btnToggle = document.getElementById('btnToggleSidebar');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        if (sidebar && overlay) {
            sidebar.classList.toggle('sidebar-open');
            sidebar.classList.toggle('menu-activo');
            overlay.classList.toggle('active');
        }
    }

    function closeSidebar() {
        if (sidebar && overlay) {
            sidebar.classList.remove('sidebar-open');
            sidebar.classList.remove('menu-activo');
            overlay.classList.remove('active');
        }
    }

    if (btnToggle) {
        btnToggle.addEventListener('click', toggleSidebar);
    }

    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    document.querySelectorAll('.sidebar-nav .nav-item').forEach(item => {
        item.addEventListener('click', () => {
            if (window.innerWidth <= 1024) {
                closeSidebar();
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1024) {
            closeSidebar();
        }
    });
    </script>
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
