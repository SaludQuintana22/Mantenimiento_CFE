<?php
/**
 * CFE DIVISIÓN BAJÍO - TIC
 * Registro de Nuevo Equipo en Inventario
 * Archivo: nuevo_equipo.php
 */

// 1. Control centralizado de seguridad y sesión
$ruta_seguridad = file_exists(__DIR__ . '/Config/seguridad.php') ? __DIR__ . '/Config/seguridad.php' : (file_exists(__DIR__ . '/../Config/seguridad.php') ? __DIR__ . '/../Config/seguridad.php' : 'Config/seguridad.php');
if (file_exists($ruta_seguridad)) {
    require_once $ruta_seguridad;
}

$nombre_usuario = $_SESSION['nombre_usuario'] ?? 'Israel Olvera Lopez';
$rol_usuario    = $_SESSION['rol'] ?? 'Admin TIC';

// Iniciales automáticas para los avatares
$palabras = explode(" ", trim($nombre_usuario));
$iniciales = "";
if (count($palabras) >= 2) {
    $iniciales = mb_substr($palabras[0], 0, 1) . mb_substr($palabras[1], 0, 1);
} else {
    $iniciales = mb_substr($nombre_usuario, 0, 2);
}
$iniciales = mb_strtoupper($iniciales);

// Conexión a la base de datos
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8");

$mensaje = "";
$error = "";

// 2. Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $idelemento = trim($_POST['idelemento'] ?? '');
    $tipo       = trim($_POST['tipo'] ?? '');
    $subtipo    = trim($_POST['subtipo'] ?? '');
    $marca      = trim($_POST['marca'] ?? '');
    $modelo     = trim($_POST['modelo'] ?? '');
    $serie      = trim($_POST['serie'] ?? '');
    $inventario = trim($_POST['inventario'] ?? '');
    $atiende    = trim($_POST['atiende'] ?? '');
    $entidad    = trim($_POST['entidad'] ?? '');
    $municipio  = trim($_POST['municipio'] ?? '');
    $fecha_1    = trim($_POST['Fecha_1'] ?? '');

    if (empty($idelemento) || empty($tipo)) {
        $error = "El ID del elemento y el Tipo de equipo son obligatorios.";
    } else {
        $sql_insert = "INSERT INTO equipos (idelemento, tipo, subtipo, marca, modelo, serie, inventario, atiende, entidad, municipio, Fecha_1) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql_insert);
        if ($stmt) {
            $stmt->bind_param("sssssssssss", $idelemento, $tipo, $subtipo, $marca, $modelo, $serie, $inventario, $atiende, $entidad, $municipio, $fecha_1);
            if ($stmt->execute()) {
                $mensaje = "¡Equipo registrado exitosamente en el inventario institucional!";
            } else {
                $error = "Error al registrar el equipo: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Error en la consulta: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Nuevo Equipo - Gestión de Mantenimiento | CFE</title>
    
    <!-- Hoja de estilos externa propia y dedicada -->
    <link rel="stylesheet" href="Estilos-nuevo-equipo.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-nuevo-equipo.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../CSS/Estilos-nuevo-equipo.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-nuevo-equipo.css?v=<?php echo time(); ?>">

    <!-- Favicon institucional CFE -->
    <link rel="icon" href="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.href='Img/logo-cfe.png'" type="image/png">
</head>
<body class="dashboard-layout">

    <!-- 1. Barra Superior Móvil con Botón Hamburguesa -->
    <header class="mobile-topbar">
        <button type="button" class="btn-hamburger" id="btnToggleSidebar" aria-label="Abrir Menú">
            ☰
        </button>
        <div class="mobile-brand">
            <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='Img/logo-cfe.png'" alt="CFE">
            <span>División Bajío TIC</span>
        </div>
        <div class="user-avatar-mobile">
            <?php echo htmlspecialchars($iniciales); ?>
        </div>
    </header>

    <!-- 2. Fondo Oscuro para cerrar menú móvil al tocar fuera -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- 3. Menú Lateral Institucional -->
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="brand-box">
                <img src="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.src='Img/logo-cfe.png'" alt="Logo CFE" class="sidebar-logo">
                <div class="brand-text">
                    <span class="brand-title">División Bajío - TIC</span>
                </div>
            </div>
            
            <div class="menu-section-label">MÓDULOS</div>
            <nav class="sidebar-nav">
                <a href="Inicio.php" class="nav-item">
                    <span class="nav-icon">🏠</span> Inicio
                </a>
                <a href="Equipos.php" class="nav-item active">
                    <span class="nav-icon">💻</span> Equipos
                </a>
                <a href="Mantenimientos.php" class="nav-item">
                    <span class="nav-icon">🛠️</span> Mantenimientos
                </a>
                <a href="Calendario.php" class="nav-item">
                    <span class="nav-icon">📅</span> Calendario
                </a>
                <a href="Reportes.php" class="nav-item">
                    <span class="nav-icon">📊</span> Reportes
                </a>
                <a href="configuracion.php" class="nav-item">
                    <span class="nav-icon">⚙️</span> Configuración
                </a>
                <a href="Terminos.php" class="nav-item">
                    <span class="nav-icon">📄</span> Términos y Privacidad
                </a>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <div class="user-card-mini">
                <div class="user-avatar-badge"><?php echo $iniciales; ?></div>
                <div class="user-info-mini">
                    <span class="user-name-mini"><?php echo htmlspecialchars($nombre_usuario); ?></span>
                    <span class="user-role-mini"><?php echo htmlspecialchars($rol_usuario); ?></span>
                </div>
            </div>
            <a href="/Mantenimiento_CFE/Index.php" class="logout-link">
                <span class="nav-icon">🚪</span> Cerrar sesión
            </a>
        </div>
    </aside>

    <!-- 4. Contenedor Principal -->
    <main class="main-container">
        
        <!-- Topbar Superior Escritorio -->
        <header class="topbar">
            <div class="topbar-path">
                <span>División Bajío</span> &gt; <span>TIC</span> &gt; <a href="Equipos.php">Equipos</a> &gt; <span class="path-current">Nuevo Registro</span>
            </div>
            <div class="topbar-row-main">
                <h1 class="page-main-title">Registrar Nuevo Equipo</h1>
                <div class="topbar-right">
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

        <!-- Contenido y Formulario -->
        <div class="dashboard-content">
            <div class="card-box">
                <div class="card-box-header">
                    <div>
                        <h2 class="card-title">Nuevo registro de equipo</h2>
                        <p class="card-subtitle">Ingresa la información técnica y de ubicación para dar de alta el equipo en la bitácora</p>
                    </div>
                    <div class="banner-actions">
                        <a href="Equipos.php" class="btn-volver-listado">← Volver al Listado</a>
                    </div>
                </div>

                <?php if (!empty($mensaje)): ?>
                    <div class="alert-box alert-success">
                        <span class="alert-icon">✓</span>
                        <div><?php echo $mensaje; ?></div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert-box alert-error">
                        <span class="alert-icon">⚠</span>
                        <div><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <!-- Formulario Responsivo -->
                <form method="POST" action="nuevo_equipo.php" class="form-container">
                    <div class="form-grid">
                        
                        <div class="form-group">
                            <label for="idelemento">ID Elemento / Hostname: <span class="required">*</span></label>
                            <input type="text" name="idelemento" id="idelemento" required placeholder="Ej. PC-TIC-01 o EQP-001" autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label for="tipo">Tipo de Equipo: <span class="required">*</span></label>
                            <select name="tipo" id="tipo" required class="form-select">
                                <option value="">-- Seleccionar Categoría --</option>
                                <option value="COMPUTADORAS DE ESCRITORIO">COMPUTADORAS DE ESCRITORIO</option>
                                <option value="LAPTOP">LAPTOP</option>
                                <option value="CFEMATICO">CFEMATICO (Cajero Automático)</option>
                                <option value="CFETURNO">CFETURNO (Sistema de Turnos)</option>
                                <option value="TABLETA / TERMINAL PORTATIL">TABLETA / TERMINAL PORTÁTIL</option>
                                <option value="IMPRESORA / MULTIFUNCIONAL">IMPRESORA / MULTIFUNCIONAL</option>
                                <option value="SERVIDOR / RED">SERVIDOR / RED / COMUNICACIONES</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="subtipo">Subtipo / Formato:</label>
                            <input type="text" name="subtipo" id="subtipo" placeholder="Ej. Small Form Factor, Torre, All-in-One">
                        </div>

                        <div class="form-group">
                            <label for="marca">Marca:</label>
                            <input type="text" name="marca" id="marca" placeholder="Ej. HP, DELL, LENOVO">
                        </div>

                        <div class="form-group">
                            <label for="modelo">Modelo:</label>
                            <input type="text" name="modelo" id="modelo" placeholder="Ej. ProDesk 600 G6">
                        </div>

                        <div class="form-group">
                            <label for="serie">Número de Serie: <span class="required">*</span></label>
                            <input type="text" name="serie" id="serie" required placeholder="Ej. MXL2162YMJ">
                        </div>

                        <div class="form-group">
                            <label for="inventario">Número de Inventario CFE:</label>
                            <input type="text" name="inventario" id="inventario" placeholder="Ej. INV-579046">
                        </div>

                        <div class="form-group">
                            <label for="atiende">Técnico / Custodio Asignado:</label>
                            <select name="atiende" id="atiende" class="form-select">
                                <option value="">-- Seleccionar personal --</option>
                                <?php
                                $u_query = $conn->query("SELECT nombre_usuario FROM usuarios ORDER BY nombre_usuario ASC");
                                if ($u_query) {
                                    while ($u = $u_query->fetch_assoc()) {
                                        $selected = ($u['nombre_usuario'] === $nombre_usuario) ? 'selected' : '';
                                        echo "<option value=\"" . htmlspecialchars($u['nombre_usuario']) . "\" $selected>" . htmlspecialchars($u['nombre_usuario']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="entidad">Zona / Entidad:</label>
                            <input type="text" name="entidad" id="entidad" value="ZONA SALVATIERRA" placeholder="Ej. ZONA SALVATIERRA">
                        </div>

                        <div class="form-group">
                            <label for="municipio">Agencia / Municipio:</label>
                            <input type="text" name="municipio" id="municipio" placeholder="Ej. Salvatierra, Jaral, Yuriria">
                        </div>

                        <div class="form-group full-width">
                            <label for="Fecha_1">Fecha de Alta / Adquisición:</label>
                            <input type="date" name="Fecha_1" id="Fecha_1" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="Equipos.php" class="btn-cancelar">Cancelar</a>
                        <button type="submit" class="btn-guardar">
                            <span>💾</span> Registrar Equipo en Inventario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Script de Menú Móvil -->
    <script>
    document.addEventListener("DOMContentLoaded", () => {
        const btnToggle = document.getElementById("btnToggleSidebar");
        const sidebar = document.querySelector(".sidebar");
        const overlay = document.getElementById("sidebarOverlay");

        function toggleSidebar() {
            if (sidebar && overlay) {
                sidebar.classList.toggle('sidebar-open');
                overlay.classList.toggle('active');
            }
        }

        function closeSidebar() {
            if (sidebar && overlay) {
                sidebar.classList.remove('sidebar-open');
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
                if (window.innerWidth <= 1024) closeSidebar();
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeSidebar();
        });
    });
    </script>

    <?php 
    if (isset($conn) && $conn) {
        $conn->close();
    }
    ?>

    <!-- Inactividad y Bloqueo (15 min) -->
    <?php 
    $ruta_inactividad = file_exists(__DIR__ . '/Includes/Inactividad.php') ? __DIR__ . '/Includes/Inactividad.php' : (file_exists(__DIR__ . '/../Includes/Inactividad.php') ? __DIR__ . '/../Includes/Inactividad.php' : '');
    if (!empty($ruta_inactividad)) { include_once $ruta_inactividad; }
    ?>

    <!-- Botón de Ayuda y Soporte TIC -->
    <?php 
    $ruta_ayuda = file_exists(__DIR__ . '/Includes/Ayuda.php') ? __DIR__ . '/Includes/Ayuda.php' : (file_exists(__DIR__ . '/../Includes/Ayuda.php') ? __DIR__ . '/../Includes/Ayuda.php' : '');
    if (!empty($ruta_ayuda)) { include_once $ruta_ayuda; }
    ?>
</body>
</html>