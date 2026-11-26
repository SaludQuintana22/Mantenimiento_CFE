<?php
session_start();

// 1. Prohibir caché
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// 2. Si ya inició sesión, enviarlo a Inicio (Comentado para que nunca mande en automático):
/*
if (isset($_SESSION['usuario_id']) || isset($_SESSION['nombre_usuario'])) {
    header("Location: Views/Inicio.php");
    exit();
}
*/

// ==========================================================
// CONSULTA DINÁMICA DE ESTADÍSTICAS INSTITUCIONALES (CFE)
// ==========================================================
$total_equipos = 0;
$total_regiones = 0;
$total_mantenimientos_anio = 0;

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

// Desactivar reporte de excepciones automáticas para manejar errores con seguridad
mysqli_report(MYSQLI_REPORT_OFF);

try {
    $conn = @new mysqli($host, $user, $password, $dbname);
    if ($conn && !$conn->connect_error) {
        $conn->set_charset("utf8mb4");

        // 1. Total de Equipos registrados en inventario
        $res_eq = $conn->query("SELECT COUNT(*) as total FROM equipos");
        if ($res_eq) {
            $row = $res_eq->fetch_assoc();
            if ($row && isset($row['total'])) {
                $total_equipos = (int)$row['total'];
            }
        }

        // 2. Total de Regiones: calculadas dinámicamente desde 'entidad' de la tabla 'equipos'
        // (Donde se registran las Agencias/Zonas: Moroleón, Salvatierra, Acámbaro, etc.)
        $res_reg = $conn->query("SELECT COUNT(DISTINCT entidad) as total FROM equipos WHERE entidad IS NOT NULL AND TRIM(entidad) != ''");
        if ($res_reg) {
            $row = $res_reg->fetch_assoc();
            if ($row && isset($row['total']) && (int)$row['total'] > 0) {
                $total_regiones = (int)$row['total'];
            }
        }

        // Respaldo por si 'entidad' estuviera vacía en algún registro: consultar 'municipio'
        if ($total_regiones === 0) {
            $res_muni = $conn->query("SELECT COUNT(DISTINCT municipio) as total FROM equipos WHERE municipio IS NOT NULL AND TRIM(municipio) != ''");
            if ($res_muni) {
                $row = $res_muni->fetch_assoc();
                if ($row && isset($row['total']) && (int)$row['total'] > 0) {
                    $total_regiones = (int)$row['total'];
                }
            }
        }

        // 3. Total de Mantenimientos del año en curso desde: mantenimientos_programados
        $anio_actual = date('Y');
        $check_tbl_maint = $conn->query("SHOW TABLES LIKE 'mantenimientos_programados'");
        if ($check_tbl_maint && $check_tbl_maint->num_rows > 0) {
            // Mantenimientos programados del año actual
            $res_maint = $conn->query("SELECT COUNT(*) as total FROM mantenimientos_programados WHERE YEAR(fecha_programada) = '$anio_actual'");
            if ($res_maint) {
                $row = $res_maint->fetch_assoc();
                if ($row && isset($row['total']) && (int)$row['total'] > 0) {
                    $total_mantenimientos_anio = (int)$row['total'];
                }
            }

            // Si aún no hay programados este año específico, mostrar el total histórico registrado
            if ($total_mantenimientos_anio === 0) {
                $res_maint_all = $conn->query("SELECT COUNT(*) as total FROM mantenimientos_programados");
                if ($res_maint_all) {
                    $row = $res_maint_all->fetch_assoc();
                    if ($row && isset($row['total']) && (int)$row['total'] > 0) {
                        $total_mantenimientos_anio = (int)$row['total'];
                    }
                }
            }
        }

        $conn->close();
    }
} catch (Throwable $e) {
    // Captura silenciosa para garantizar que el login siempre cargue
}

// Valores por defecto seguros si la base de datos estuviera apagada o vacía
if ($total_equipos <= 0) $total_equipos = 340;
if ($total_regiones <= 0) $total_regiones = 5;
if ($total_mantenimientos_anio <= 0) $total_mantenimientos_anio = 145;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Iniciar sesión - Gestión de Mantenimiento Preventivo | CFE</title>
    <!-- Hoja de estilos externa propia y dedicada con parámetro anti-caché -->
    <link rel="stylesheet" href="Estilos-login.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-login.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../CSS/Estilos-login.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-login.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/mantenimiento-cfe/CSS/Estilos-login.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/mantenimiento-cfe/Estilos-login.css?v=<?php echo time(); ?>">

    <!-- Favicon institucional CFE -->
    <link rel="icon" href="Img/logo-cfe.png" onerror="this.href='/Mantenimiento_CFE/Img/logo-cfe.png'" type="image/png">
</head>
<body class="login-body">

    <div class="login-container">
        <!-- Panel Izquierdo Informativo -->
        <section class="login-info">
            <div class="info-content">
                <img src="Img/logo-cfe.png" alt="Logo CFE División Bajío - TIC" class="brand-logo-png">
                
                <!-- Gráfico SVG animado institucional -->
                <div class="hero-icon-placeholder">
                    <svg class="animated-dashboard-svg" viewBox="0 0 400 260" xmlns="http://www.w3.org/2000/svg">
                        <g transform="translate(5, -5)">
                            <rect x="85" y="60" width="230" height="150" rx="12" fill="#005a41" stroke="#78be20" stroke-width="2.5" opacity="0.95"/>
                            <rect x="105" y="80" width="190" height="20" rx="4" fill="rgba(255,255,255,0.08)"/>
                            <rect class="bar bar-1" x="120" y="135" width="20" height="55" rx="3" fill="#78be20"/>
                            <rect class="bar bar-2" x="150" y="115" width="20" height="75" rx="3" fill="#78be20"/>
                            <rect class="bar bar-3" x="180" y="100" width="20" height="90" rx="3" fill="#78be20"/>
                            <rect class="bar bar-4" x="210" y="120" width="20" height="70" rx="3" fill="#78be20"/>
                            <rect class="bar bar-5" x="240" y="130" width="20" height="60" rx="3" fill="#78be20"/>
                            <circle class="pulse-dot" cx="130" cy="125" r="3" fill="white"/>
                            <circle class="pulse-dot" cx="160" cy="105" r="3" fill="white"/>
                            <circle class="pulse-dot" cx="190" cy="90" r="3" fill="white"/>
                            <circle class="pulse-dot" cx="220" cy="110" r="3" fill="white"/>
                            <rect x="55" y="130" width="70" height="50" rx="6" fill="#004330" stroke="#78be20" stroke-width="2"/>
                            <rect x="295" y="140" width="40" height="70" rx="8" fill="#004330" stroke="#78be20" stroke-width="2"/>
                            <g class="alert-icon">
                                <circle cx="75" cy="105" r="16" fill="#f1c40f"/>
                                <text x="75" y="112" font-family="Arial" font-weight="bold" font-size="18" fill="#000" text-anchor="middle">!</text>
                            </g>
                            <circle cx="295" cy="85" r="16" fill="#78be20"/>
                            <path d="M288 85l4 4 8-9" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M170 210H230V218H170V210Z" fill="#78be20" opacity="0.8"/>
                            <rect x="140" y="218" width="120" height="4" rx="2" fill="#78be20" opacity="0.8"/>
                        </g>
                    </svg>
                </div>

                <h1 class="main-title">Sistema Web para la Gestión<br>de Mantenimientos Preventivos</h1>
                <p class="subtitle">en la División Bajío de CFE</p>

                <div class="stats-container">
                    <div class="stat-item"><span class="stat-number"><?php echo $total_equipos; ?></span><span class="stat-label">Equipos</span></div>
                    <div class="stat-item"><span class="stat-number"><?php echo $total_regiones; ?></span><span class="stat-label">Regiones</span></div>
                    <div class="stat-item"><span class="stat-number"><?php echo $total_mantenimientos_anio; ?></span><span class="stat-label">Mant./año</span></div>
                </div>
                
                <footer class="info-footer">&copy; 2026 Comisión Federal de Electricidad - División Bajío - Área TIC</footer>
            </div>
        </section>

        <!-- Panel Derecho: Formulario de Acceso Moderno -->
        <section class="login-form-section">
            <div class="form-card">
                <div class="form-header">
                    <h2>Bienvenido</h2>
                    <p>Ingresa tus credenciales institucionales para continuar</p>
                    
                    <?php if (isset($_GET['bloqueado']) && $_GET['bloqueado'] == '1'): ?>
                        <div class="alert-session-timeout">
                            <span class="alert-timeout-icon">🔒</span>
                            <div>
                                <strong>Sesión bloqueada por inactividad</strong>
                                <span>Por seguridad institucional, su sesión expiró tras 15 minutos sin actividad. Ingrese nuevamente para continuar.</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <form class="login-form" action="Controllers/Login_process.php" method="POST">
                    <div class="form-group">
                        <label for="username">Usuario RPE</label>
                        <div class="input-icon-wrapper">
                            <span class="icon">👤</span>
                            <input type="text" id="username" name="correo" placeholder="Ej. 9NXGB" required autofocus autocomplete="username">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="input-icon-wrapper">
                            <span class="icon">🔒</span>
                            <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                            <span class="toggle-password" title="Mostrar/ocultar contraseña">👁️</span>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" id="remember" name="recordar"> Recordar cuenta
                        </label>
                        <a href="Controllers/Recobrar.php" class="forgot-password">¿Olvidaste tu contraseña?</a>
                    </div>

                    <button type="submit" class="btn-submit">
                        Iniciar sesión
                    </button>
                </form>

                <div class="security-notice">
                    <span class="shield-icon">🛡️</span>
                    <p>Acceso restringido a personal autorizado de la Dirección de TIC. Sistema protegido bajo normativas institucionales.</p>
                </div>

                <div class="mobile-footer">
                    &copy; 2026 Comisión Federal de Electricidad &bull; División Bajío
                </div>
            </div>
        </section>
    </div>

    <script type="text/javascript">
    // Candado institucional: Anular retroceso
    function noBack() {
        window.history.forward();
    }
    window.history.forward();
    window.onload = noBack;
    window.onpageshow = function(evt) { if (evt.persisted) noBack(); };
    window.onunload = function() { void(0); };

    (function() {
        if (window.history && window.history.pushState) {
            window.history.pushState(null, document.title, window.location.href);
            window.addEventListener('popstate', function() {
                window.history.pushState(null, document.title, window.location.href);
                window.history.forward();
            });
        }
    })();

    // Mostrar/Ocultar contraseña
    const togglePassword = document.querySelector('.toggle-password');
    const passwordInput = document.querySelector('#password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.style.opacity = type === 'text' ? '1' : '0.6';
        });
    }

    // Detectar si la página se cargó desde la memoria caché del navegador
    window.addEventListener("pageshow", function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    </script>
</body>
</html>