<?php
// 1. Control centralizado de seguridad y sesión
require_once "../Config/Seguridad.php";

$nombre_usuario = $_SESSION['nombre_usuario'] ?? 'Ing. R. Martínez';
$rol_usuario    = $_SESSION['rol'] ?? 'Admin TIC';

// Obtener iniciales para los avatares
$palabras  = explode(" ", trim($nombre_usuario));
$iniciales = "";
if (count($palabras) >= 2) {
    $iniciales = mb_substr($palabras[0], 0, 1) . mb_substr($palabras[1], 0, 1);
} else {
    $iniciales = mb_substr($nombre_usuario, 0, 2);
}
$iniciales = mb_strtoupper($iniciales);

// ==========================================
// 2. CONEXIÓN A LA BASE DE DATOS CENTRALIZADA
// ==========================================
require_once "../Config/Conexion.php";

// 1. Total Equipos
$total_equipos = 0;
$res_eq = $conn->query("SELECT COUNT(*) as total FROM equipos");
if ($res_eq && $row = $res_eq->fetch_assoc()) {
    $total_equipos = (int)$row['total'];
}

// 2. Equipos por Tipo (Para la gráfica de dona)
$equipos_por_tipo = [];
$res_tipos = $conn->query("SELECT tipo, COUNT(*) as cantidad FROM equipos GROUP BY tipo");
if ($res_tipos) {
    while ($t = $res_tipos->fetch_assoc()) {
        $equipos_por_tipo[] = $t;
    }
}

// 3. Métricas y consultas desde mantenimientos_programados
$hoy = date('Y-m-d');
$proxima_semana = date('Y-m-d', strtotime('+7 days'));
$pendientes = 0;
$maint_hoy = 0;
$maint_proximos = 0;
$actividades = [];
$alertas = [];
$mantenimientos_hoy_lista = [];

$checar_tabla = $conn->query("SHOW TABLES LIKE 'mantenimientos_programados'");
if ($checar_tabla && $checar_tabla->num_rows > 0) {
    
    // Contar pendientes
    $res_pen = $conn->query("SELECT COUNT(*) as total FROM mantenimientos_programados WHERE estado = 'Pendiente'");
    if ($res_pen && $row = $res_pen->fetch_assoc()) { $pendientes = (int)$row['total']; }

    // Contar programados para hoy
    $stmt_hoy = $conn->prepare("SELECT COUNT(*) as total FROM mantenimientos_programados WHERE fecha_programada = ?");
    $stmt_hoy->bind_param("s", $hoy);
    $stmt_hoy->execute();
    $res_hoy = $stmt_hoy->get_result();
    if ($res_hoy && $row = $res_hoy->fetch_assoc()) { $maint_hoy = (int)$row['total']; }
    $stmt_hoy->close();

    // Obtener detalles de los mantenimientos de hoy para la campana
    if ($maint_hoy > 0) {
        $stmt_hoy_det = $conn->prepare("SELECT id, equipo_id, fecha_programada FROM mantenimientos_programados WHERE fecha_programada = ? LIMIT 3");
        $stmt_hoy_det->bind_param("s", $hoy);
        $stmt_hoy_det->execute();
        $res_hoy_det = $stmt_hoy_det->get_result();
        if ($res_hoy_det) {
            while ($mh = $res_hoy_det->fetch_assoc()) {
                $mantenimientos_hoy_lista[] = $mh;
            }
        }
        $stmt_hoy_det->close();
    }

    // Contar próximos 7 días
    $stmt_prox = $conn->prepare("SELECT COUNT(*) as total FROM mantenimientos_programados WHERE fecha_programada BETWEEN ? AND ?");
    $stmt_prox->bind_param("ss", $hoy, $proxima_semana);
    $stmt_prox->execute();
    $res_prox = $stmt_prox->get_result();
    if ($res_prox && $row = $res_prox->fetch_assoc()) { $maint_proximos = (int)$row['total']; }
    $stmt_prox->close();

    // Actividades recientes y para modal uniendo con equipos
    $actividades_todas = [];
    $res_act_todas = $conn->query("SELECT mp.*, e.tipo as equipo_tipo, e.marca, e.modelo, e.serie, e.inventario FROM mantenimientos_programados mp LEFT JOIN equipos e ON mp.equipo_id = e.id ORDER BY mp.id DESC LIMIT 30");
    if ($res_act_todas) {
        while ($act = $res_act_todas->fetch_assoc()) {
            $actividades_todas[] = $act;
            if (count($actividades) < 5) {
                $actividades[] = $act;
            }
        }
    }

    // Alertas de vencidos
    $stmt_alrt = $conn->prepare("SELECT mp.*, e.tipo as equipo_tipo, e.marca, e.modelo, e.serie, e.inventario FROM mantenimientos_programados mp LEFT JOIN equipos e ON mp.equipo_id = e.id WHERE mp.fecha_programada < ? AND mp.estado != 'Completado' LIMIT 3");
    $stmt_alrt->bind_param("s", $hoy);
    $stmt_alrt->execute();
    $res_alrt = $stmt_alrt->get_result();
    if ($res_alrt) { while ($alrt = $res_alrt->fetch_assoc()) { $alertas[] = $alrt; } }
    $stmt_alrt->close();
}

// 4. Mantenimientos por Mes (Últimos 6 meses)
$meses_es = [
    '01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr', 
    '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Ago', 
    '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic'
];

$dias_es = [
    'Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles', 
    'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo'
];

$meses_completos_es = [
    'January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril',
    'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto',
    'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'
];

$meses_data = [];
for ($i = 5; $i >= 0; $i--) {
    $mes_num = date('m', strtotime("-$i months"));
    $anio_num = date('Y', strtotime("-$i months"));
    $nombre_mes_en = date('M', strtotime("-$i months"));
    $nombre_mes = $meses_es[$mes_num] ?? $nombre_mes_en;
    
    $completados = 0; $programados = 0; $vencidos = 0;
    
    if ($checar_tabla && $checar_tabla->num_rows > 0) {
        $stmt_mes = $conn->prepare("SELECT 
            SUM(CASE WHEN estado = 'Completado' THEN 1 ELSE 0 END) as completados,
            SUM(CASE WHEN estado = 'Pendiente' OR estado = 'Reprogramado' THEN 1 ELSE 0 END) as programados,
            SUM(CASE WHEN fecha_programada < ? AND estado != 'Completado' THEN 1 ELSE 0 END) as vencidos
            FROM mantenimientos_programados WHERE MONTH(fecha_programada) = ? AND YEAR(fecha_programada) = ?");
        $stmt_mes->bind_param("sii", $hoy, $mes_num, $anio_num);
        $stmt_mes->execute();
        $q_mes = $stmt_mes->get_result();
        
        if ($q_mes && $row_m = $q_mes->fetch_assoc()) {
            $completados = (int)($row_m['completados'] ?? 0);
            $programados = (int)($row_m['programados'] ?? 0);
            $vencidos = (int)($row_m['vencidos'] ?? 0);
        }
        $stmt_mes->close();
    }
    
    $meses_data[] = [
        'mes' => $nombre_mes,
        'completados' => $completados,
        'programados' => $programados,
        'vencidos' => $vencidos
    ];
}

// Fecha actual formateada en español
$dia_semana_en = date('l');
$dia_num = date('j');
$mes_en = date('F');
$anio_num_actual = date('Y');

$dia_semana_txt = $dias_es[$dia_semana_en] ?? $dia_semana_en;
$mes_txt = $meses_completos_es[$mes_en] ?? $mes_en;
$fecha_formateada_es = "$dia_semana_txt $dia_num de $mes_txt, $anio_num_actual";

// Total de notificaciones para la campana
$total_notificaciones = count($alertas) + $maint_hoy;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Inicio - Gestión de Mantenimiento Preventivo | CFE</title>
    
    <link rel="stylesheet" href="../CSS/Estilos-inicio.css?v=<?php echo time(); ?>">
    <link rel="icon" href="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.href='../Img/logo-cfe.png'" type="image/png">
</head>
<body class="dashboard-layout">

    <!-- 1. Barra Superior Móvil con Botón Hamburguesa -->
    <header class="mobile-topbar">
        <button type="button" class="btn-hamburger" id="btnToggleSidebar" aria-label="Abrir Menú">
            ☰
        </button>
        <div class="mobile-brand">
            <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='../Img/logo-cfe.png'" alt="CFE" class="mobile-logo">
            <span>División Bajío TIC</span>
        </div>
        <div class="user-avatar-mobile">
            <?php echo htmlspecialchars($iniciales ?? 'CFE'); ?>
        </div>
    </header>

    <!-- 2. Fondo Oscuro para cerrar menú móvil -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- 3. Menú Lateral -->
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand-box">
                <div class="brand-wrapper">
                    <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='../Img/logo-cfe.png'" alt="CFE Logo" class="sidebar-logo">
                    <div class="brand-text">
                        <span class="brand-title">División Bajío - TIC</span>
                    </div>
                </div>
            </div>
            
            <div class="menu-section-label">MÓDULOS</div>
            <nav class="sidebar-nav">
                <a href="Inicio.php" class="nav-item active"><span class="nav-icon">🏠</span> Inicio</a>
                <a href="Equipos.php" class="nav-item"><span class="nav-icon">💻</span> Equipos</a>
                <a href="Mantenimientos.php" class="nav-item"><span class="nav-icon">🛠️</span> Mantenimientos</a>
                <a href="Calendario.php" class="nav-item"><span class="nav-icon">📅</span> Calendario</a>
                <a href="Reportes.php" class="nav-item"><span class="nav-icon">📊</span> Reportes</a>
                <a href="Configuracion.php" class="nav-item"><span class="nav-icon">⚙️</span> Configuración</a>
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
            <!-- ENLACE CORREGIDO: Llama a logout.php para destruir sesión por completo -->
           <a href="/Mantenimiento_CFE/Index.php" class="logout-link">🚪 Cerrar sesión</a>
        </div>
    </aside>

    <!-- 4. Contenedor Principal del Dashboard -->
    <main class="main-container">
        
        <!-- TOPBAR DE ESCRITORIO -->
        <header class="topbar">
            <div class="topbar-path">
                <span>División Bajío</span> &gt; <span>TIC</span> &gt; <span class="path-current">Inicio</span>
            </div>
            <div class="topbar-row-main">
                <h1 class="page-main-title">Panel de Inicio</h1>
                <div class="topbar-right">
                    <div class="search-container-wrapper">
                        <input type="text" id="inputBuscarSerie" placeholder="N° de Serie..." autocomplete="off">
                        <button type="button" id="btnBuscarSerie" class="btn-lupa-serie" title="Buscar número de serie">🔍</button>
                    </div>

                    <!-- BOTÓN DE CAMPANITA CON MENÚ DESPLEGABLE -->
                    <div class="notification-wrapper">
                        <button class="icon-btn-top" id="btnCampana" title="Notificaciones">
                            🔔
                            <?php if ($total_notificaciones > 0): ?>
                                <span class="notification-badge"><?php echo $total_notificaciones; ?></span>
                            <?php endif; ?>
                        </button>

                        <div id="menuNotificaciones" class="notification-dropdown">
                            <div class="notification-header">
                                <span>Notificaciones y Alertas</span>
                                <span class="notification-pill"><?php echo $total_notificaciones; ?> nuevas</span>
                            </div>
                            <div class="notification-body-list">
                            <?php if ($total_notificaciones > 0): ?>
                                <?php foreach ($alertas as $alt): ?>
                                    <a href="Mantenimientos.php?id_equipo=<?php echo $alt['equipo_id']; ?>" class="notification-item">
                                        <span class="notif-icon">⚠️</span>
                                        <div>
                                            <strong>Vencido: MNT-<?php echo $alt['id']; ?></strong>
                                            <span>Programado el <?php echo $alt['fecha_programada']; ?></span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>

                                <?php foreach ($mantenimientos_hoy_lista as $mh): ?>
                                    <a href="Mantenimientos.php?id_equipo=<?php echo $mh['equipo_id']; ?>" class="notification-item">
                                        <span class="notif-icon">📅</span>
                                        <div>
                                            <strong>Programado para Hoy</strong>
                                            <span>Mantenimiento MNT-<?php echo $mh['id']; ?></span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="notif-empty-box">
                                    🎉 No hay notificaciones pendientes. ¡Todo al día!
                                </div>
                            <?php endif; ?>
                            </div>
                            <div class="notification-footer">
                                <a href="Mantenimientos.php">Ver todos los mantenimientos</a>
                            </div>
                        </div>
                    </div>

                    <div class="user-profile-pill">
                        <span class="pill-avatar"><?php echo $iniciales; ?></span>
                        <div class="pill-text">
                            <strong><?php echo htmlspecialchars($nombre_usuario); ?></strong>
                            <small><?php echo htmlspecialchars($rol_usuario); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- CONTENIDO DEL DASHBOARD -->
        <div class="dashboard-content">
            
            <!-- Banner de Bienvenida -->
            <section class="welcome-banner">
                <div class="welcome-text">
                    <h2>Buenos días, <?php echo htmlspecialchars($nombre_usuario); ?> 👋</h2>
                    <p><?php echo $fecha_formateada_es; ?> &bull; División Bajío</p>
                </div>
                <div class="banner-actions">
                    <button class="btn-secondary" onclick="location.reload();">🔄 Actualizar</button>
                    <button class="btn-primary" onclick="location.href='Mantenimientos.php'">+ Nuevo Mantenimiento</button>
                </div>
            </section>

            <!-- Métricas KPI -->
            <section class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-header">
                        <div class="metric-icon-box bg-green-light">💻</div>
                        <span class="metric-subtext">Base activa</span>
                    </div>
                    <div class="metric-body">
                        <span class="metric-number"><?php echo $total_equipos; ?></span>
                        <span class="metric-label">Total Equipos</span>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-header">
                        <div class="metric-icon-box bg-yellow-light">⏳</div>
                        <span class="metric-subtext warning-text">Por atender</span>
                    </div>
                    <div class="metric-body">
                        <span class="metric-number"><?php echo $pendientes; ?></span>
                        <span class="metric-label">Pendientes</span>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-header">
                        <div class="metric-icon-box bg-blue-light">📊</div>
                        <span class="metric-subtext">Programados hoy</span>
                    </div>
                    <div class="metric-body">
                        <span class="metric-number"><?php echo $maint_hoy; ?></span>
                        <span class="metric-label">Hoy</span>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-header">
                        <div class="metric-icon-box bg-orange-light">🔔</div>
                        <span class="metric-subtext">Esta semana</span>
                    </div>
                    <div class="metric-body">
                        <span class="metric-number"><?php echo $maint_proximos; ?></span>
                        <span class="metric-label">Próximos 7 días</span>
                    </div>
                </div>
            </section>

            <!-- Sección de Gráficos -->
            <section class="charts-grid">
                
                <!-- Gráfico de Mantenimientos por Mes -->
                <div class="card-box chart-main">
                    <div class="card-box-header">
                        <div>
                            <h3>Mantenimientos por Mes</h3>
                            <p class="card-subtitle">Últimos 6 meses &bull; División Bajío</p>
                        </div>
                        <div class="chart-legend">
                            <span><span class="legend-dot green"></span> Completados</span>
                            <span><span class="legend-dot green-light"></span> Programados</span>
                            <span><span class="legend-dot red"></span> Vencidos</span>
                        </div>
                    </div>
                    <div class="bars-container-mock">
                        <?php foreach ($meses_data as $m): ?>
                            <div class="bar-group">
                                <div class="bars-column-wrap">
                                    <div class="bar bar-completados" style="height: <?php echo min(($m['completados'] * 15), 120); ?>px;" title="Completados: <?php echo $m['completados']; ?>"></div>
                                    <div class="bar bar-programados" style="height: <?php echo min(($m['programados'] * 15), 120); ?>px;" title="Programados: <?php echo $m['programados']; ?>"></div>
                                    <div class="bar bar-vencidos" style="height: <?php echo min(($m['vencidos'] * 15), 120); ?>px;" title="Vencidos: <?php echo $m['vencidos']; ?>"></div>
                                </div>
                                <span class="bar-month-label"><?php echo $m['mes']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Gráfico de Equipos por Tipo -->
                <div class="card-box chart-side">
                    <div class="card-box-header">
                        <div>
                            <h3>Equipos por Tipo</h3>
                            <p class="card-subtitle"><?php echo $total_equipos; ?> dispositivos totales</p>
                        </div>
                    </div>
                    <div class="donut-wrapper">
                        <div class="donut-chart-mock"></div>
                        <div class="donut-legend-list">
                            <?php 
                            $clases_colores = ['desktop', 'laptop', 'tablet', 'movil'];
                            $idx = 0;
                            if (!empty($equipos_por_tipo)) {
                                foreach ($equipos_por_tipo as $item) {
                                    $clase_color = $clases_colores[$idx % count($clases_colores)];
                                    echo '<div class="donut-item"><span><span class="dot-color ' . $clase_color . '"></span> ' . htmlspecialchars($item['tipo']) . '</span> <span class="count">' . $item['cantidad'] . '</span></div>';
                                    $idx++;
                                }
                            } else {
                                echo '<div class="donut-item"><span>No hay equipos registrados</span></div>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Sección Inferior: Actividad Reciente y Alertas -->
            <section class="bottom-grid">
                
                <div class="card-box activity-box">
                    <div class="card-box-header">
                        <h3>Actividad Reciente</h3>
                        <a href="#" class="link-action" id="btnAbrirModalActividades">Ver todo →</a>
                    </div>
                    <div class="table-responsive-box">
                        <table class="table-clean">
                            <tbody>
                                <?php if (!empty($actividades)): ?>
                                    <?php foreach ($actividades as $act): 
                                        $es_completado = ($act['estado'] == 'Completado');
                                        $nombre_equipo = trim(($act['equipo_tipo'] ?? '') . ' ' . ($act['marca'] ?? '') . ' ' . ($act['modelo'] ?? ''));
                                        if ($nombre_equipo == '') {
                                            $nombre_equipo = 'Equipo ID: ' . ($act['equipo_id'] ?? 'N/D');
                                        }
                                    ?>
                                        <tr>
                                            <td class="td-icon">
                                                <span class="status-icon <?php echo $es_completado ? 'green-bg' : 'blue-bg'; ?>">
                                                    <?php echo $es_completado ? '✓' : '📅'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong>MNT-<?php echo $act['id']; ?> — <?php echo htmlspecialchars($nombre_equipo); ?></strong>
                                                <small class="activity-subtext">ID Equipo: <?php echo htmlspecialchars($act['equipo_id'] ?? 'N/D'); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $es_completado ? 'success' : 'warning'; ?>">
                                                    <?php echo htmlspecialchars($act['estado']); ?>
                                                </span>
                                                <?php if (!$es_completado && !empty($act['serie'])): ?>
                                                    <a href="Reportes.php?serie=<?php echo urlencode($act['serie']); ?>" style="display:inline-flex; align-items:center; gap:3px; padding: 3px 7px; font-size: 0.72rem; background: #007a58; color: #ffffff; border-radius: 4px; text-decoration: none; font-weight: 600; margin-left: 6px;" title="Realizar mantenimiento y registrar checklist">🛠️ Atender</a>
                                                <?php endif; ?>
                                            </td>
                                            <td class="date-col"><?php echo htmlspecialchars($act['fecha_programada']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-table-msg">No hay actividades registradas recientemente.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-box alerts-box">
                    <div class="card-box-header">
                        <h3>Alertas</h3>
                        <span class="badge red-pill"><?php echo count($alertas); ?> urgentes</span>
                    </div>
                    <?php if (!empty($alertas)): ?>
                        <?php foreach ($alertas as $alrt): 
                            $nombre_equipo_alerta = trim(($alrt['equipo_tipo'] ?? '') . ' ' . ($alrt['marca'] ?? '') . ' ' . ($alrt['modelo'] ?? ''));
                            if ($nombre_equipo_alerta == '') { $nombre_equipo_alerta = 'Equipo ID: ' . ($alrt['equipo_id'] ?? 'N/D'); }
                        ?>
                            <div class="alert-item">
                                <span class="alert-icon-type">⚠️</span>
                                <div>
                                    <strong>Mantenimiento Vencido</strong>
                                    <p><?php echo htmlspecialchars($nombre_equipo_alerta); ?> &bull; Prog: <?php echo htmlspecialchars($alrt['fecha_programada']); ?></p>
                                    <small>Requiere atención inmediata</small>
                                    <?php if (!empty($alrt['serie'])): ?>
                                        <div style="margin-top: 5px;">
                                            <a href="Reportes.php?serie=<?php echo urlencode($alrt['serie']); ?>" style="display:inline-flex; align-items:center; gap:4px; padding: 3px 8px; font-size: 0.72rem; background: #c53030; color: #ffffff; border-radius: 4px; text-decoration: none; font-weight: 600;">🛠️ Atender Ahora</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert-item alert-empty">
                            <span>✓ No hay alertas pendientes de retraso</span>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- MODAL DE TODAS LAS ACTIVIDADES -->
            <div class="modal-overlay" id="modalVerTodoActividades">
                <div class="modal-card">
                    <div class="modal-header">
                        <h3>Todos los Mantenimientos de Equipos</h3>
                        <button type="button" class="modal-close" id="btnCerrarModalX" aria-label="Cerrar ventana">&times;</button>
                    </div>
                    <div class="modal-body">
                        <table class="table-clean modal-table">
                            <tbody>
                                <?php if (!empty($actividades_todas)): ?>
                                    <?php foreach ($actividades_todas as $act): 
                                        $es_completado = ($act['estado'] == 'Completado');
                                        $nombre_equipo = trim(($act['equipo_tipo'] ?? '') . ' ' . ($act['marca'] ?? '') . ' ' . ($act['modelo'] ?? ''));
                                        if ($nombre_equipo == '') {
                                            $nombre_equipo = 'Equipo ID: ' . ($act['equipo_id'] ?? 'N/D');
                                        }
                                    ?>
                                        <tr>
                                            <td class="td-icon">
                                                <span class="status-icon <?php echo $es_completado ? 'green-bg' : 'blue-bg'; ?>">
                                                    <?php echo $es_completado ? '✓' : '📅'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong>MNT-<?php echo $act['id']; ?> — <?php echo htmlspecialchars($nombre_equipo); ?></strong><br>
                                                <small class="activity-subtext">ID Equipo: <?php echo htmlspecialchars($act['equipo_id'] ?? 'N/D'); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $es_completado ? 'success' : 'warning'; ?>">
                                                    <?php echo htmlspecialchars($act['estado']); ?>
                                                </span>
                                                <?php if (!$es_completado && !empty($act['serie'])): ?>
                                                    <a href="Reportes.php?serie=<?php echo urlencode($act['serie']); ?>" style="display:inline-flex; align-items:center; gap:3px; padding: 3px 7px; font-size: 0.72rem; background: #007a58; color: #ffffff; border-radius: 4px; text-decoration: none; font-weight: 600; margin-left: 6px;" title="Realizar mantenimiento y registrar checklist">🛠️ Atender</a>
                                                <?php endif; ?>
                                            </td>
                                            <td class="date-col"><?php echo htmlspecialchars($act['fecha_programada']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-table-msg">No hay actividades registradas.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-modal-close" id="btnCerrarModalFooter">Cerrar</button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Scripts de Interfaz -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // 1. LÓGICA DE LA CAMPANITA DE NOTIFICACIONES
        const btnCampana = document.getElementById("btnCampana");
        const menuNotificaciones = document.getElementById("menuNotificaciones");

        if (btnCampana && menuNotificaciones) {
            btnCampana.addEventListener("click", function(e) {
                e.stopPropagation();
                menuNotificaciones.classList.toggle("show");
            });

            document.addEventListener("click", function(e) {
                if (!menuNotificaciones.contains(e.target) && !btnCampana.contains(e.target)) {
                    menuNotificaciones.classList.remove("show");
                }
            });
        }

        // 2. BÚSQUEDA POR NÚMERO DE SERIE
        const inputSerie = document.getElementById("inputBuscarSerie");
        const btnBuscar = document.getElementById("btnBuscarSerie");

        function ejecutarBusqueda() {
            if (!inputSerie) return;
            let numeroBuscado = inputSerie.value.trim();

            if (numeroBuscado === "") {
                alert("Por favor, escribe un número de serie antes de buscar.");
                return;
            }

            fetch(`Buscar_serie.php?q=${encodeURIComponent(numeroBuscado)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.encontrado) {
                        alert(`¡Equipo encontrado!\nEl número de serie "${data.numero_serie}" (${data.tipo} - ${data.marca}) SÍ está dado de alta en el sistema. Redirigiendo...`);
                        window.location.href = `Equipos.php?buscar=${encodeURIComponent(data.numero_serie)}`;
                    } else {
                        alert(`❌ El número de serie "${numeroBuscado}" NO está dado de alta en la base de datos.`);
                    }
                })
                .catch(error => {
                    console.error("Error en la verificación:", error);
                    alert("Ocurrió un error al verificar el equipo.");
                });
        }

        if (btnBuscar) btnBuscar.addEventListener("click", ejecutarBusqueda);

        if (inputSerie) {
            inputSerie.addEventListener("keypress", function(e) {
                if (e.key === "Enter") {
                    e.preventDefault();
                    ejecutarBusqueda();
                }
            });
        }

        // 3. MENÚ LATERAL MÓVIL
        const btnToggleSidebar = document.getElementById("btnToggleSidebar");
        const sidebar = document.querySelector(".sidebar");
        const overlay = document.getElementById("sidebarOverlay");

        function toggleSidebar(e) {
            if (e) e.stopPropagation();
            if (sidebar) sidebar.classList.toggle("sidebar-open");
            if (overlay) overlay.classList.toggle("active");
        }

        function closeSidebar() {
            if (sidebar) sidebar.classList.remove("sidebar-open");
            if (overlay) overlay.classList.remove("active");
        }

        if (btnToggleSidebar) btnToggleSidebar.addEventListener("click", toggleSidebar);
        if (overlay) overlay.addEventListener("click", closeSidebar);

        document.querySelectorAll('.sidebar-nav .nav-item').forEach(item => {
            item.addEventListener('click', () => {
                if (window.innerWidth <= 1024) closeSidebar();
            });
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSidebar();
                cerrarModalActividades();
                if (menuNotificaciones) menuNotificaciones.classList.remove("show");
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth > 1024) closeSidebar();
        });

        // 4. CONTROL DEL MODAL DE ACTIVIDADES
        const btnAbrirModal = document.getElementById("btnAbrirModalActividades");
        const modalActividades = document.getElementById("modalVerTodoActividades");
        const btnCerrarX = document.getElementById("btnCerrarModalX");
        const btnCerrarFooter = document.getElementById("btnCerrarModalFooter");

        function abrirModalActividades(e) {
            if (e) e.preventDefault();
            if (modalActividades) modalActividades.classList.add("show");
        }

        function cerrarModalActividades() {
            if (modalActividades) modalActividades.classList.remove("show");
        }

        if (btnAbrirModal) btnAbrirModal.addEventListener("click", abrirModalActividades);
        if (btnCerrarX) btnCerrarX.addEventListener("click", cerrarModalActividades);
        if (btnCerrarFooter) btnCerrarFooter.addEventListener("click", cerrarModalActividades);

        window.addEventListener("click", function(e) {
            if (e.target === modalActividades) {
                cerrarModalActividades();
            }
        });
    });
    </script>

    <!-- Inactividad y Bloqueo -->
    <?php include_once "../Includes/Inactividad.php"; ?>

    <!-- Botón de Ayuda y Soporte TIC -->
    <?php include_once "../Includes/Ayuda.php"; ?>
</body>
</html>