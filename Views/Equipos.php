<?php
// Incluir el control centralizado de seguridad y sesión con soporte para múltiples rutas
$ruta_seguridad = file_exists(__DIR__ . '/Config/seguridad.php') ? __DIR__ . '/Config/seguridad.php' : (file_exists(__DIR__ . '/../Config/seguridad.php') ? __DIR__ . '/../Config/seguridad.php' : 'Config/seguridad.php');
if (file_exists($ruta_seguridad)) {
    require_once $ruta_seguridad;
}

$nombre_usuario = $_SESSION['nombre_usuario'] ?? 'Ing. R. Martínez';
$rol_usuario = $_SESSION['rol'] ?? 'Admin TIC';

// Obtener iniciales para los avatares de manera segura con soporte multibyte
$palabras = explode(" ", trim($nombre_usuario));
$iniciales = "";
if (count($palabras) >= 2) {
    $iniciales = mb_substr($palabras[0], 0, 1) . mb_substr($palabras[1], 0, 1);
} else {
    $iniciales = mb_substr($nombre_usuario, 0, 2);
}
$iniciales = mb_strtoupper($iniciales);

// Conexión centralizada a la base de datos (con soporte multi-ruta)
$ruta_conexion = file_exists(__DIR__ . '/../Config/Conexion.php') ? __DIR__ . '/../Config/Conexion.php' : (file_exists(__DIR__ . '/Config/Conexion.php') ? __DIR__ . '/Config/Conexion.php' : (file_exists(__DIR__ . '/../config/conexion.php') ? __DIR__ . '/../config/conexion.php' : 'config/conexion.php'));
require_once $ruta_conexion;

// Capturar parámetros de la URL
$filtro_estado = $_GET['estado'] ?? 'todos';
$busqueda_serie = trim($_GET['buscar'] ?? '');

// 1. Identificar si existen registros marcados como 'Completado' o 'Realizado' en mantenimientos_programados
$hay_completados = false;
$check_completados = $conn->query("SELECT COUNT(*) as total FROM mantenimientos_programados WHERE estado = 'Completado' OR estado = 'Realizado'");
if ($check_completados && $row_c = $check_completados->fetch_assoc()) {
    if ((int)$row_c['total'] > 0) {
        $hay_completados = true;
    }
}

// 2. Construir la condición SQL estricta para filtrar por estado de mantenimiento en WHERE (sin usar HAVING)
$filtro_mantenimiento_sql = "";
if ($filtro_estado === 'con') {
    if ($hay_completados) {
        $filtro_mantenimiento_sql = " AND e.id IN (SELECT mp.equipo_id FROM mantenimientos_programados mp WHERE mp.equipo_id IS NOT NULL AND (mp.estado = 'Completado' OR mp.estado = 'Realizado'))";
    } else {
        $filtro_mantenimiento_sql = " AND e.id IN (SELECT mp.equipo_id FROM mantenimientos_programados mp WHERE mp.equipo_id IS NOT NULL)";
    }
} elseif ($filtro_estado === 'sin') {
    if ($hay_completados) {
        $filtro_mantenimiento_sql = " AND e.id NOT IN (SELECT mp.equipo_id FROM mantenimientos_programados mp WHERE mp.equipo_id IS NOT NULL AND (mp.estado = 'Completado' OR mp.estado = 'Realizado'))";
    } else {
        $filtro_mantenimiento_sql = " AND e.id NOT IN (SELECT mp.equipo_id FROM mantenimientos_programados mp WHERE mp.equipo_id IS NOT NULL)";
    }
}

// Subconsultas para enriquecer cada equipo con su historial y última fecha de mantenimiento
$subconsultas_sql = "(SELECT COUNT(*) FROM mantenimientos_programados mp WHERE mp.equipo_id = e.id) as total_mantenimientos,
                     (SELECT COUNT(*) FROM mantenimientos_programados mp WHERE mp.equipo_id = e.id AND (mp.estado = 'Completado' OR mp.estado = 'Realizado')) as total_completados,
                     (SELECT MAX(mp.fecha_programada) FROM mantenimientos_programados mp WHERE mp.equipo_id = e.id) as ultima_fecha";

// --- EXPORTAR A EXCEL (CSV) ---
if (isset($_GET['exportar']) && $_GET['exportar'] == 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=inventario_equipos_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM para UTF-8 en Excel
    
    fputcsv($output, ['ID Elemento', 'Tipo', 'Subtipo', 'Marca', 'Modelo', 'Serie', 'Inventario', 'Atiende', 'Entidad', 'Municipio', 'Último Mantenimiento', 'Estatus Mantenimiento']);
    
    if (!empty($busqueda_serie)) {
        $param_exp = "%" . $busqueda_serie . "%";
        $sql_exp = "SELECT e.*, $subconsultas_sql 
                    FROM equipos e 
                    WHERE (e.serie LIKE ? OR e.idelemento LIKE ? OR e.inventario LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ?) 
                    $filtro_mantenimiento_sql 
                    ORDER BY e.id DESC";
        $stmt_exp = $conn->prepare($sql_exp);
        $stmt_exp->bind_param("sssss", $param_exp, $param_exp, $param_exp, $param_exp, $param_exp);
        $stmt_exp->execute();
        $result_export = $stmt_exp->get_result();
    } else {
        $sql_exp = "SELECT e.*, $subconsultas_sql 
                    FROM equipos e 
                    WHERE 1=1 $filtro_mantenimiento_sql 
                    ORDER BY e.id DESC";
        $result_export = $conn->query($sql_exp);
    }

    if ($result_export && $result_export->num_rows > 0) {
        while ($row = $result_export->fetch_assoc()) {
            $tot_c = (int)($row['total_completados'] ?? 0);
            $tot_m = (int)($row['total_mantenimientos'] ?? 0);
            if ($tot_c > 0) {
                $mantenido_txt = 'Con Mantenimiento (Realizado)';
            } elseif ($tot_m > 0) {
                $mantenido_txt = $hay_completados ? 'Programado / Pendiente' : 'Con Mantenimiento';
            } else {
                $mantenido_txt = 'Sin Mantenimiento';
            }

            fputcsv($output, [
                $row['idelemento'] ?? '',
                $row['tipo'] ?? '',
                $row['subtipo'] ?? '',
                $row['marca'] ?? '',
                $row['modelo'] ?? '',
                $row['serie'] ?? '',
                $row['inventario'] ?? '',
                $row['atiende'] ?? '',
                $row['entidad'] ?? '',
                $row['municipio'] ?? '',
                $row['ultima_fecha'] ?? 'Sin programar',
                $mantenido_txt
            ]);
        }
    }
    fclose($output);
    $conn->close();
    exit();
}

// Consulta principal: Búsqueda flexible por Serie, ID, Inventario o Marca/Modelo + Filtro de Mantenimiento
if (!empty($busqueda_serie)) {
    $param_buscar = "%" . $busqueda_serie . "%";
    $sql = "SELECT e.*, $subconsultas_sql 
            FROM equipos e 
            WHERE (e.serie LIKE ? OR e.idelemento LIKE ? OR e.inventario LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ?) 
            $filtro_mantenimiento_sql 
            ORDER BY e.id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $param_buscar, $param_buscar, $param_buscar, $param_buscar, $param_buscar);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $sql = "SELECT e.*, $subconsultas_sql 
            FROM equipos e 
            WHERE 1=1 $filtro_mantenimiento_sql 
            ORDER BY e.id DESC";
    $resultado = $conn->query($sql);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Equipos - Gestión de Mantenimiento | CFE</title>
    
    <!-- Compatibilidad multi-ruta para hojas de estilo con parámetro anti-caché -->
    <link rel="stylesheet" href="Estilos-equipos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="estilos-equipos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../CSS/Estilos-equipos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../css/estilos-equipos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-equipos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/estilos-equipos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-equipos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/css/estilos-equipos.css?v=<?php echo time(); ?>">
    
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

    <!-- 3. Menú Lateral -->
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
                <a href="Equipos.php" class="nav-item active"><span class="nav-icon">💻</span> Equipos</a>
                <a href="Mantenimientos.php" class="nav-item"><span class="nav-icon">🛠️</span> Mantenimientos</a>
                <a href="Calendario.php" class="nav-item"><span class="nav-icon">📅</span> Calendario</a>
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

    <!-- 4. Contenido Principal -->
    <main class="main-container">
        
        <!-- TOPBAR ESCRITORIO -->
        <header class="topbar">
            <div class="topbar-path">
                <span>División Bajío</span> &gt; <span>TIC</span> &gt; <span class="path-current">Equipos</span>
            </div>
            <div class="topbar-row-main">
                <h1 class="page-main-title">Inventario de Equipos</h1>
                <div class="topbar-right">
                    <form method="GET" action="Equipos.php" class="search-form-topbar" style="margin: 0;">
                        <div class="search-box">
                            <span class="search-icon">🔍</span>
                            <input type="text" name="buscar" id="inputFiltroTabla" 
                                   placeholder="Buscar por serie, ID o marca..." 
                                   value="<?php echo htmlspecialchars($busqueda_serie); ?>" 
                                   autocomplete="off">
                            <?php if (!empty($busqueda_serie)): ?>
                                <a href="Equipos.php<?php echo ($filtro_estado !== 'todos') ? '?estado='.$filtro_estado : ''; ?>" 
                                   style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); text-decoration: none; color: #94a3b8; font-weight: bold; font-size: 14px; cursor: pointer;" 
                                   title="Limpiar búsqueda">&times;</a>
                            <?php endif; ?>
                            <?php if ($filtro_estado !== 'todos'): ?>
                                <input type="hidden" name="estado" value="<?php echo htmlspecialchars($filtro_estado); ?>">
                            <?php endif; ?>
                        </div>
                    </form>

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

        <!-- CONTENIDO DE EQUIPOS -->
        <div class="dashboard-content">
            <div class="card-box">
                <div class="card-box-header">
                    <div>
                        <h3>Listado General de Inventario</h3>
                        <p class="card-subtitle">Administra, filtra y exporta la información completa del hardware institucional</p>
                    </div>

                    <?php if (!empty($busqueda_serie)): ?>
                        <div class="filter-badge-box">
                            <span>Filtrando por texto: <strong><?php echo htmlspecialchars($busqueda_serie); ?></strong></span>
                            <a href="Equipos.php<?php echo ($filtro_estado !== 'todos') ? '?estado='.$filtro_estado : ''; ?>" class="btn-clear-filter">Ver todos</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($filtro_estado !== 'todos'): ?>
                        <div class="filter-badge-box">
                            <span>Estado: <strong><?php echo ($filtro_estado === 'con') ? 'Con Mantenimiento Realizado' : 'Sin Mantenimiento (Aún no atendidos)'; ?></strong></span>
                            <a href="Equipos.php<?php echo !empty($busqueda_serie) ? '?buscar='.urlencode($busqueda_serie) : ''; ?>" class="btn-clear-filter">Restablecer</a>
                        </div>
                    <?php endif; ?>

                    <form method="GET" action="Equipos.php" class="filter-form-box">
                        <label for="estado" class="filter-form-label">Filtrar Mantenimiento:</label>
                        <select name="estado" id="estado" class="form-select filter-select" onchange="this.form.submit()">
                            <option value="todos" <?php if($filtro_estado == 'todos') echo 'selected'; ?>>Todos los equipos</option>
                            <option value="con" <?php if($filtro_estado == 'con') echo 'selected'; ?>>Equipos con Mantenimiento (Realizado)</option>
                            <option value="sin" <?php if($filtro_estado == 'sin') echo 'selected'; ?>>Equipos sin Mantenimiento (Aún no atendidos)</option>
                        </select>
                        <?php if(!empty($busqueda_serie)): ?>
                            <input type="hidden" name="buscar" value="<?php echo htmlspecialchars($busqueda_serie); ?>">
                        <?php endif; ?>
                    </form>

                    <div class="banner-actions">
                        <a href="Equipos.php?exportar=excel&estado=<?php echo $filtro_estado; ?><?php echo !empty($busqueda_serie) ? '&buscar='.urlencode($busqueda_serie) : ''; ?>" class="btn-secondary">📥 Exportar a Excel</a>
                        <a href="nuevo_equipo.php" class="btn-primary">+ Agregar Equipo</a>
                    </div>
                </div>

                <div class="table-responsive-box">
                    <table class="table-clean" id="tablaEquipos">
                        <thead>
                            <tr>
                                <th>ID Elemento</th>
                                <th>Tipo / Subtipo</th>
                                <th>Marca / Modelo</th>
                                <th>Serie</th>
                                <th>Inventario</th>
                                <th>Atiende</th>
                                <th>Entidad / Municipio</th>
                                <th>Último Mantenimiento</th>
                                <th>Estado Mantenimiento</th>
                                <th class="th-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($resultado && $resultado->num_rows > 0) {
                                while ($row = $resultado->fetch_assoc()) {
                                    $idelemento = $row['idelemento'] ?? 'N/D';
                                    $tipo       = $row['tipo'] ?? 'N/D';
                                    $subtipo    = $row['subtipo'] ?? '';
                                    $marca      = $row['marca'] ?? '';
                                    $modelo     = $row['modelo'] ?? '';
                                    $serie      = $row['serie'] ?? 'N/D';
                                    $inventario = (!empty($row['inventario']) && $row['inventario'] != '0') ? $row['inventario'] : 'N/D';
                                    $atiende    = !empty($row['atiende']) ? $row['atiende'] : 'No asignado';
                                    
                                    $entidad    = $row['entidad'] ?? '';
                                    $municipio  = $row['municipio'] ?? '';
                                    $ubicacionFinal = trim("$entidad, $municipio");
                                    if ($ubicacionFinal == ',') $ubicacionFinal = $row['ubicacion'] ?? 'N/D';

                                    $id_eq      = $row['id'] ?? '';
                                    $fecha_ult  = !empty($row['ultima_fecha']) ? $row['ultima_fecha'] : '';

                                    $tot_c = (int)($row['total_completados'] ?? 0);
                                    $tot_m = (int)($row['total_mantenimientos'] ?? 0);

                                    if ($tot_c > 0) {
                                        $badge_estatus = '<span class="badge-mantenimiento con" style="background:#e8f5e9; color:#1b5e20; border:1px solid #a5d6a7; font-weight:600; padding:4px 8px; border-radius:4px; display:inline-block;">✓ Realizado</span>';
                                        $texto_estatus = 'Con Mantenimiento (Realizado)';
                                    } elseif ($tot_m > 0) {
                                        if ($hay_completados) {
                                            $badge_estatus = '<span class="badge-mantenimiento pendiente" style="background:#fff8e1; color:#b78103; border:1px solid #ffe082; font-weight:600; padding:4px 8px; border-radius:4px; display:inline-block;">⏳ Programado</span>';
                                            $texto_estatus = 'Programado / Pendiente';
                                        } else {
                                            $badge_estatus = '<span class="badge-mantenimiento con" style="background:#e8f5e9; color:#1b5e20; border:1px solid #a5d6a7; font-weight:600; padding:4px 8px; border-radius:4px; display:inline-block;">✓ Con Mantenimiento</span>';
                                            $texto_estatus = 'Con Mantenimiento';
                                        }
                                    } else {
                                        $badge_estatus = '<span class="badge-mantenimiento sin" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; font-weight:600; padding:4px 8px; border-radius:4px; display:inline-block;">✕ Sin Mantenimiento</span>';
                                        $texto_estatus = 'Sin Mantenimiento';
                                    }

                                    echo "<tr>";
                                    echo "<td><strong>" . htmlspecialchars($idelemento) . "</strong></td>";
                                    echo "<td>" . htmlspecialchars($tipo) . (!empty($subtipo) ? "<br><small class='text-subtipo'>" . htmlspecialchars($subtipo) . "</small>" : "") . "</td>";
                                    echo "<td>" . htmlspecialchars(trim("$marca $modelo")) . "</td>";
                                    echo "<td><strong>" . htmlspecialchars($serie) . "</strong></td>";
                                    echo "<td>" . htmlspecialchars($inventario) . "</td>";
                                    echo "<td>" . htmlspecialchars($atiende) . "</td>";
                                    echo "<td>" . htmlspecialchars($ubicacionFinal) . "</td>";
                                    echo "<td>" . (!empty($fecha_ult) ? htmlspecialchars($fecha_ult) : "<span style='color:#94a3b8; font-size:12px;'>Sin programar</span>") . "</td>";
                                    echo "<td>" . $badge_estatus . "</td>";
                                    echo "<td class='td-center'>
                                            <button type='button' class='btn-icon btn-ver-detalle' title='Ver detalles completos'
                                                data-id='" . htmlspecialchars($id_eq) . "'
                                                data-idelemento='" . htmlspecialchars($idelemento) . "'
                                                data-tipo='" . htmlspecialchars($tipo) . "'
                                                data-subtipo='" . htmlspecialchars($subtipo) . "'
                                                data-marca='" . htmlspecialchars($marca) . "'
                                                data-modelo='" . htmlspecialchars($modelo) . "'
                                                data-serie='" . htmlspecialchars($serie) . "'
                                                data-inventario='" . htmlspecialchars($inventario) . "'
                                                data-atiende='" . htmlspecialchars($atiende) . "'
                                                data-ubicacion='" . htmlspecialchars($ubicacionFinal) . "'
                                                data-fecha='" . (!empty($fecha_ult) ? htmlspecialchars($fecha_ult) : 'Sin fecha registrada') . "'
                                                data-estatus='" . htmlspecialchars($texto_estatus) . "'>👁️</button>
                                         </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr class='empty-filter-row'><td colspan='10' class='table-empty-row'>No se encontraron equipos con el criterio de búsqueda o filtro seleccionado.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- MODAL DE DETALLES DEL EQUIPO -->
    <div class="modal-overlay" id="modalDetalleEquipo">
        <div class="modal-card">
            <div class="modal-header">
                <h3>🔍 Ficha Técnica del Equipo</h3>
                <button type="button" class="modal-close" id="cerrarModal" aria-label="Cerrar ventana">&times;</button>
            </div>
            <div class="modal-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <span class="detail-label">ID Elemento</span>
                        <span class="detail-value" id="modalIdElemento">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Número de Serie</span>
                        <span class="detail-value" id="modalSerie">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Tipo de Equipo</span>
                        <span class="detail-value" id="modalTipo">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Subtipo</span>
                        <span class="detail-value" id="modalSubtipo">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Marca y Modelo</span>
                        <span class="detail-value" id="modalMarcaModelo">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Número de Inventario</span>
                        <span class="detail-value" id="modalInventario">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Responsable / Atiende</span>
                        <span class="detail-value" id="modalAtiende">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Ubicación (Entidad / Municipio)</span>
                        <span class="detail-value" id="modalUbicacion">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Último Mantenimiento</span>
                        <span class="detail-value" id="modalFecha">-</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Estatus de Mantenimiento</span>
                        <span class="detail-value" id="modalEstatus">-</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal-close" id="btnCerrarModalFooter">Cerrar ventana</button>
            </div>
        </div>
    </div>

    <!-- Scripts de Interfaz y Filtro en Vivo -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // 1. Control del Menú Lateral en Móviles y Tablets
        const btnToggleSidebar = document.getElementById("btnToggleSidebar");
        const sidebar = document.querySelector(".sidebar");
        const overlay = document.getElementById("sidebarOverlay");

        function openSidebar() {
            if (sidebar) sidebar.classList.add("active", "mobile-open", "sidebar-open");
            if (overlay) overlay.classList.add("active", "show");
        }

        function closeSidebar() {
            if (sidebar) sidebar.classList.remove("active", "mobile-open", "sidebar-open");
            if (overlay) overlay.classList.remove("active", "show");
        }

        if (btnToggleSidebar) {
            btnToggleSidebar.addEventListener("click", function(e) {
                e.stopPropagation();
                if (sidebar && (sidebar.classList.contains("active") || sidebar.classList.contains("mobile-open") || sidebar.classList.contains("sidebar-open"))) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });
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

        // 2. Control del Modal de Ficha Técnica
        const modal = document.getElementById("modalDetalleEquipo");
        const btnCerrar = document.getElementById("cerrarModal");
        const btnCerrarFooter = document.getElementById("btnCerrarModalFooter");

        function cerrarModalFunc() {
            if (modal) {
                modal.classList.remove("show");
            }
        }

        document.querySelectorAll(".btn-ver-detalle").forEach(button => {
            button.addEventListener("click", function() {
                document.getElementById("modalIdElemento").textContent = this.getAttribute("data-idelemento") || 'N/D';
                document.getElementById("modalSerie").textContent = this.getAttribute("data-serie") || 'N/D';
                document.getElementById("modalTipo").textContent = this.getAttribute("data-tipo") || 'N/D';
                document.getElementById("modalSubtipo").textContent = this.getAttribute("data-subtipo") || 'N/D';
                
                let marca = this.getAttribute("data-marca") || '';
                let modelo = this.getAttribute("data-modelo") || '';
                document.getElementById("modalMarcaModelo").textContent = (marca + " " + modelo).trim() || 'N/D';
                
                document.getElementById("modalInventario").textContent = this.getAttribute("data-inventario") || 'N/D';
                document.getElementById("modalAtiende").textContent = this.getAttribute("data-atiende") || 'N/D';
                document.getElementById("modalUbicacion").textContent = this.getAttribute("data-ubicacion") || 'N/D';
                document.getElementById("modalFecha").textContent = this.getAttribute("data-fecha") || 'Sin fecha registrada';
                document.getElementById("modalEstatus").textContent = this.getAttribute("data-estatus") || 'N/D';

                if (modal) modal.classList.add("show");
            });
        });

        if (btnCerrar) btnCerrar.addEventListener("click", cerrarModalFunc);
        if (btnCerrarFooter) btnCerrarFooter.addEventListener("click", cerrarModalFunc);

        window.addEventListener("click", function(event) {
            if (event.target === modal) {
                cerrarModalFunc();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeSidebar();
                cerrarModalFunc();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 1024) {
                closeSidebar();
            }
        });

        // 3. Buscador en Vivo en la Tabla
        const inputFiltro = document.getElementById("inputFiltroTabla");
        const tabla = document.getElementById("tablaEquipos");

        if (inputFiltro && tabla) {
            function filtrarTablaEnVivo() {
                const filtro = inputFiltro.value.trim().toLowerCase();
                const tbody = tabla.querySelector("tbody");
                if (!tbody) return;

                const filas = tbody.querySelectorAll("tr");
                let visibles = 0;

                filas.forEach(fila => {
                    if (fila.classList.contains("empty-filter-row")) {
                        return;
                    }
                    const textoFila = fila.textContent.toLowerCase();
                    if (textoFila.includes(filtro)) {
                        fila.style.display = "";
                        visibles++;
                    } else {
                        fila.style.display = "none";
                    }
                });

                let noResultRow = tbody.querySelector(".empty-filter-row");
                if (visibles === 0 && filas.length > 0) {
                    if (!noResultRow) {
                        noResultRow = document.createElement("tr");
                        noResultRow.className = "empty-filter-row";
                        noResultRow.innerHTML = `<td colspan="10" style="text-align: center; padding: 25px; color: #64748b; font-style: italic;">
                            No se encontraron equipos que coincidan con "<strong>${filtro}</strong>".
                        </td>`;
                        tbody.appendChild(noResultRow);
                    } else {
                        noResultRow.style.display = "";
                        const strong = noResultRow.querySelector("strong");
                        if (strong) strong.textContent = filtro;
                    }
                } else if (noResultRow && visibles > 0) {
                    noResultRow.style.display = "none";
                }
            }

            inputFiltro.addEventListener("input", filtrarTablaEnVivo);
            inputFiltro.addEventListener("keyup", filtrarTablaEnVivo);
        }
    });
    </script>

    <?php 
    // Cerrar conexión al final del script de forma segura
    if (isset($conn) && $conn) {
        $conn->close();
    }
    ?>

    <!-- Inactividad y Ayuda (si existen) -->
    <?php 
    $ruta_inact = file_exists(__DIR__ . '/Includes/Inactividad.php') ? __DIR__ . '/Includes/Inactividad.php' : (file_exists(__DIR__ . '/../Includes/Inactividad.php') ? __DIR__ . '/../Includes/Inactividad.php' : '');
    if (!empty($ruta_inact)) include_once $ruta_inact;

    $ruta_ayuda = file_exists(__DIR__ . '/Includes/Ayuda.php') ? __DIR__ . '/Includes/Ayuda.php' : (file_exists(__DIR__ . '/../Includes/Ayuda.php') ? __DIR__ . '/../Includes/Ayuda.php' : '');
    if (!empty($ruta_ayuda)) include_once $ruta_ayuda;
    ?>

    <!-- CANDADO DE NAVEGACIÓN: BLOQUEAR FLECHA "ATRÁS" DEL NAVEGADOR -->
    <script>
    (function () {
        window.history.pushState(null, "", window.location.href);
        window.onpopstate = function () {
            window.history.pushState(null, "", window.location.href);
        };
    })();
    </script>
</body>
</html>