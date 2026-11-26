<?php
// 1. Incluir el control centralizado de seguridad y sesión
require_once "../Config/seguridad.php";

$nombre_usuario = $_SESSION['nombre_usuario'] ?? 'Ing. R. Martínez';
$rol_usuario = $_SESSION['rol'] ?? 'Admin TIC';

// Obtener iniciales para los avatares
$palabras = explode(" ", trim($nombre_usuario));
$iniciales = "";
if (count($palabras) >= 2) {
    $iniciales = mb_substr($palabras[0], 0, 1) . mb_substr($palabras[1], 0, 1);
} else {
    $iniciales = mb_substr($nombre_usuario, 0, 2);
}
$iniciales = mb_strtoupper($iniciales);

// Conexión centralizada a la base de datos
require_once "../Config/Conexion.php";

$nombres_meses = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];

$todos_los_mantenimientos = [];
$conteo_estados = ['Completado' => 0, 'Programado' => 0, 'Próximo' => 0, 'Vencido' => 0, 'Pendiente' => 0];

$query = "SELECT m.*, 
                 e.tipo AS equipo_nombre, 
                 e.serie AS num_serie, 
                 e.atiende AS asignado 
          FROM mantenimientos_programados m 
          LEFT JOIN equipos e ON m.equipo_id = e.id";

$res_ev = $conn->query($query);
if ($res_ev) {
    while ($row = $res_ev->fetch_assoc()) {
        $todos_los_mantenimientos[] = $row;
        $est = trim($row['estado'] ?? 'Programado');
        if (isset($conteo_estados[$est])) {
            $conteo_estados[$est]++;
        } else {
            $conteo_estados['Programado']++;
        }
    }
}

if (isset($_GET['mes']) && isset($_GET['anio'])) {
    $mes = (int)$_GET['mes'];
    $anio = (int)$_GET['anio'];
} else {
    $mes = (int)date('m');
    $anio = (int)date('Y');
}

$eventos_por_dia = [];
$total_mes = 0;
foreach ($todos_los_mantenimientos as $ev) {
    if (!empty($ev['fecha_programada'])) {
        $f_anio = (int)date("Y", strtotime($ev['fecha_programada']));
        $f_mes = (int)date("m", strtotime($ev['fecha_programada']));
        $f_dia = (int)date("d", strtotime($ev['fecha_programada']));

        if ($f_anio == $anio && $f_mes == $mes) {
            $total_mes++;
            $eventos_por_dia[$f_dia][] = $ev;
        }
    }
}

$dias_en_mes = cal_days_in_month(CAL_GREGORIAN, $mes, $anio);
$primer_dia_timestamp = mktime(0, 0, 0, $mes, 1, $anio);
$dia_semana_inicio = date('w', $primer_dia_timestamp);

$dia_hoy = (int)date('d');
$mes_hoy = (int)date('m');
$anio_hoy = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Calendario - CFE División Bajío</title>

    <!-- Compatibilidad multi-ruta para hojas de estilo con parámetro anti-caché -->
    <link rel="stylesheet" href="Estilos-calendario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="estilos-calendario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../CSS/Estilos-calendario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../css/estilos-calendario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-calendario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/estilos-calendario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-calendario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/css/estilos-calendario.css?v=<?php echo time(); ?>">

    <!-- Favicon institucional -->
    <link rel="icon" href="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.href='Img/logo-cfe.png'" type="image/png">
</head>
<body class="dashboard-layout">

    <!-- 1. Barra Superior Móvil con Botón Hamburguesa -->
    <header class="mobile-topbar">
        <button type="button" class="btn-hamburger" id="btnToggleSidebar" aria-label="Abrir Menú">
            ☰
        </button>
        <div class="mobile-brand">
            <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='Img/logo-cfe.png'" alt="CFE" class="mobile-logo">
            <span>División Bajío TIC</span>
        </div>
        <div class="user-avatar-mobile">
            <?php echo htmlspecialchars($iniciales); ?>
        </div>
    </header>

    <!-- 2. Fondo Oscuro para cerrar menú móvil al tocar fuera -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- 3. Menú Lateral (IDÉNTICO A CONFIGURACIÓN Y DEMÁS PANTALLAS) -->
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand-box">
                <div class="brand-wrapper">
                    <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='Img/logo-cfe.png'" alt="CFE Logo" class="sidebar-logo">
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
                <a href="Calendario.php" class="nav-item active"><span class="nav-icon">📅</span> Calendario</a>
                <a href="Reportes.php" class="nav-item"><span class="nav-icon">📊</span> Reportes</a>
                <a href="configuracion.php" class="nav-item"><span class="nav-icon">⚙️</span> Configuración</a>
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
            <a href="/Mantenimiento_CFE/Index.php" class="logout-link">🚪 Cerrar sesión</a>
        </div>
    </aside>

    <!-- 4. Contenedor Principal -->
    <div class="main-container">
        
        <!-- TOPBAR DE ESCRITORIO -->
        <header class="topbar">
            <div class="topbar-path">
                <span>División Bajío</span> &gt; <span>TIC</span> &gt; <span class="path-current">Calendario</span>
            </div>
            <div class="topbar-row-main">
                <h1 class="page-main-title">Calendario de Mantenimientos</h1>
                
                <div class="topbar-right">
                    <div class="search-box">
                        <span class="search-icon">🔍</span>
                        <input type="text" id="searchInput" placeholder="Buscar equipos, mantenimientos...">
                    </div>
                    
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

        <!-- CONTENIDO PRINCIPAL -->
        <main class="dashboard-content">
            
            <div class="calendar-header-row">
                <div>
                    <h2>Planificación Mensual</h2>
                    <p class="subtitle-info"><?php echo $total_mes; ?> mantenimientos en <?php echo $nombres_meses[$mes] . ' ' . $anio; ?></p>
                </div>
                <div class="legend-stats">
                    <span class="legend-item"><span class="dot green"></span> Completado</span>
                    <span class="legend-item"><span class="dot light-green"></span> Programado</span>
                    <span class="legend-item"><span class="dot yellow"></span> Próximo</span>
                    <span class="legend-item"><span class="dot red"></span> Vencido</span>
                </div>
            </div>

            <div class="calendar-workspace">
                
                <!-- Tarjeta del Calendario -->
                <div class="calendar-card">
                    <div class="month-nav-bar">
                        <?php 
                            $mes_ant = $mes - 1; $anio_ant = $anio;
                            if($mes_ant < 1) { $mes_ant = 12; $anio_ant--; }
                            $mes_sig = $mes + 1; $anio_sig = $anio;
                            if($mes_sig > 12) { $mes_sig = 1; $anio_sig++; }
                        ?>
                        <a href="Calendario.php?mes=<?php echo $mes_ant; ?>&anio=<?php echo $anio_ant; ?>" class="nav-arrow" title="Mes anterior">‹</a>
                        <span class="current-month-title"><?php echo $nombres_meses[$mes] . ' ' . $anio; ?></span>
                        <a href="Calendario.php?mes=<?php echo $mes_sig; ?>&anio=<?php echo $anio_sig; ?>" class="nav-arrow" title="Mes siguiente">›</a>
                    </div>

                    <div class="calendar-grid-wrapper">
                        <div class="calendar-grid">
                            <div class="cal-day-header">DOM</div>
                            <div class="cal-day-header">LUN</div>
                            <div class="cal-day-header">MAR</div>
                            <div class="cal-day-header">MIÉ</div>
                            <div class="cal-day-header">JUE</div>
                            <div class="cal-day-header">VIE</div>
                            <div class="cal-day-header">SÁB</div>

                            <?php
                            for ($i = 0; $i < $dia_semana_inicio; $i++) {
                                echo '<div class="cal-cell muted"></div>';
                            }

                            for ($dia = 1; $dia <= $dias_en_mes; $dia++) {
                                $es_hoy = ($dia == $dia_hoy && $mes == $mes_hoy && $anio == $anio_hoy);
                                $clase_hoy = $es_hoy ? ' today-cell' : '';

                                echo '<div class="cal-cell' . $clase_hoy . '">';
                                echo '<span class="day-num">' . $dia . '</span>';

                                if (isset($eventos_por_dia[$dia])) {
                                    foreach ($eventos_por_dia[$dia] as $ev) {
                                        $clase_color = 'light-green';
                                        $est = trim($ev['estado'] ?? 'Programado');
                                        if ($est == 'Completado') $clase_color = 'green';
                                        elseif ($est == 'Vencido') $clase_color = 'red';
                                        elseif ($est == 'Próximo') $clase_color = 'yellow';
                                        
                                        $disp = !empty($ev['equipo_nombre']) ? $ev['equipo_nombre'] : 'Equipo';
                                        $texto_etiqueta = "$disp\n[$est]";
                                        $tooltip_detalles = "$disp (SN: " . ($ev['num_serie'] ?? 'S/N') . ") - Asig: " . ($ev['asignado'] ?? 'Sin asignar') . " [$est]";
                                        $link_eliminar = "eliminar_mantenimiento.php?id=" . $ev['id'];
                                        $link_atender = !empty($ev['num_serie']) ? "Reportes.php?serie=" . urlencode($ev['num_serie']) : "Reportes.php";

                                        echo '<div class="event-tag ' . $clase_color . '" title="' . htmlspecialchars($tooltip_detalles) . '">';
                                        if ($est != 'Completado' && !empty($ev['num_serie'])) {
                                            echo '<a href="' . $link_atender . '" style="color: inherit; text-decoration: none; flex-grow: 1; display: block;" title="Clic para realizar mantenimiento"><span>' . nl2br(htmlspecialchars($texto_etiqueta)) . '</span></a>';
                                        } else {
                                            echo '<span>' . nl2br(htmlspecialchars($texto_etiqueta)) . '</span>';
                                        }
                                        echo '<a href="' . $link_eliminar . '" class="delete-btn" onclick="return confirm(\'¿Estás seguro de eliminar este mantenimiento?\');" title="Eliminar">×</a>';
                                        echo '</div>';
                                    }
                                }
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <!-- Barra Lateral Derecha de Estadísticas y Próximos Eventos -->
                <div class="calendar-sidebar-right">
                    
                    <div class="side-widget">
                        <h3>Resumen General</h3>
                        <div class="summary-row green-bg">
                            <span>Completado</span>
                            <strong><?php echo $conteo_estados['Completado']; ?></strong>
                        </div>
                        <div class="summary-row light-green-bg">
                            <span>Programado</span>
                            <strong><?php echo $conteo_estados['Programado'] + $conteo_estados['Pendiente']; ?></strong>
                        </div>
                        <div class="summary-row yellow-bg">
                            <span>Próximo</span>
                            <strong><?php echo $conteo_estados['Próximo']; ?></strong>
                        </div>
                        <div class="summary-row red-bg">
                            <span>Vencido</span>
                            <strong><?php echo $conteo_estados['Vencido']; ?></strong>
                        </div>
                    </div>

                    <div class="side-widget">
                        <h3>Registros de este Mes</h3>
                        <?php 
                        $res_recientes = $conn->query("SELECT m.*, e.tipo AS equipo_nombre, e.serie AS num_serie, e.atiende AS asignado FROM mantenimientos_programados m LEFT JOIN equipos e ON m.equipo_id = e.id WHERE MONTH(m.fecha_programada) = $mes AND YEAR(m.fecha_programada) = $anio ORDER BY m.fecha_programada ASC LIMIT 4");
                        if ($res_recientes && $res_recientes->num_rows > 0):
                            while($rec = $res_recientes->fetch_assoc()):
                                $est_rec = trim($rec['estado'] ?? 'Programado');
                                $punto_color = 'green';
                                if ($est_rec == 'Vencido') $punto_color = 'red';
                                elseif ($est_rec == 'Próximo') $punto_color = 'yellow';
                                elseif ($est_rec == 'Programado' || $est_rec == 'Pendiente') $punto_color = 'light-green';
                                $link_eliminar_rec = "eliminar_mantenimiento.php?id=" . $rec['id'];
                                $link_atender_rec = !empty($rec['num_serie']) ? "Reportes.php?serie=" . urlencode($rec['num_serie']) : "Reportes.php";
                        ?>
                            <div class="upcoming-item">
                                <div class="up-date">
                                    <span><?php echo substr($nombres_meses[(int)date("m", strtotime($rec['fecha_programada']))], 0, 3); ?></span>
                                    <strong><?php echo date("d", strtotime($rec['fecha_programada'])); ?></strong>
                                </div>
                                <div class="up-info">
                                    <strong><?php echo htmlspecialchars(($rec['equipo_nombre'] ?? 'Equipo') . ' (' . ($rec['num_serie'] ?? 'S/N') . ')'); ?></strong>
                                    <small><?php echo htmlspecialchars(($rec['asignado'] ?? 'Sin asignar') . ' - ' . $rec['estado']); ?></small>
                                </div>
                                <div class="upcoming-actions" style="display:flex; align-items:center; gap:6px;">
                                    <?php if ($est_rec != 'Completado' && !empty($rec['num_serie'])): ?>
                                        <a href="<?php echo $link_atender_rec; ?>" class="upcoming-atender" style="text-decoration:none; font-size:0.9rem;" title="Realizar mantenimiento">🛠️</a>
                                    <?php endif; ?>
                                    <span class="status-dot <?php echo $punto_color; ?>"></span>
                                    <a href="<?php echo $link_eliminar_rec; ?>" class="upcoming-delete" onclick="return confirm('¿Estás seguro de eliminar este mantenimiento?');" title="Eliminar">🗑️</a>
                                </div>
                            </div>
                        <?php 
                            endwhile; 
                        else:
                        ?>
                            <p class="no-records-msg">No hay mantenimientos para este mes.</p>
                        <?php 
                        endif;
                        ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Scripts de Interfaz y Filtros -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const btnToggle = document.getElementById("btnToggleSidebar");
        const sidebar = document.querySelector(".sidebar");
        const overlay = document.getElementById("sidebarOverlay");

        function toggleSidebar() {
            if (sidebar) {
                sidebar.classList.toggle("sidebar-open");
                sidebar.classList.toggle("mobile-open");
            }
            if (overlay) {
                overlay.classList.toggle("active");
                overlay.classList.toggle("show");
            }
        }

        function closeSidebar() {
            if (sidebar) {
                sidebar.classList.remove("sidebar-open");
                sidebar.classList.remove("mobile-open");
            }
            if (overlay) {
                overlay.classList.remove("active");
                overlay.classList.remove("show");
            }
        }

        if (btnToggle) {
            btnToggle.addEventListener("click", toggleSidebar);
        }

        if (overlay) {
            overlay.addEventListener("click", closeSidebar);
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

        // Buscador en vivo de eventos y próximos mantenimientos
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                let filtro = this.value.toLowerCase().trim();

                document.querySelectorAll('.event-tag').forEach(tag => {
                    let texto = tag.textContent.toLowerCase();
                    let tooltip = (tag.getAttribute('title') || '').toLowerCase();
                    if (texto.includes(filtro) || tooltip.includes(filtro)) {
                        tag.style.display = 'flex';
                    } else {
                        tag.style.display = 'none';
                    }
                });

                document.querySelectorAll('.upcoming-item').forEach(item => {
                    let textoItem = item.textContent.toLowerCase();
                    if (textoItem.includes(filtro)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }
    });
    </script>
<?php 
if (isset($conn) && $conn) {
    $conn->close();
}
?>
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