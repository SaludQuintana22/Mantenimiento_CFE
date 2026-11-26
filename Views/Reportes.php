<?php
// Incluir el control centralizado de seguridad y sesión
require_once file_exists(__DIR__ . '/../Config/seguridad.php') ? __DIR__ . '/../Config/seguridad.php' : (file_exists(__DIR__ . '/Config/seguridad.php') ? __DIR__ . '/Config/seguridad.php' : '../Config/seguridad.php');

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

// Mensajes flash de sesión
$mensaje = "";
$error = "";
if (isset($_SESSION['mensaje_exito'])) {
    $mensaje = $_SESSION['mensaje_exito'];
    unset($_SESSION['mensaje_exito']);
}
if (isset($_SESSION['mensaje_error'])) {
    $error = $_SESSION['mensaje_error'];
    unset($_SESSION['mensaje_error']);
}

// Conexión centralizada a la base de datos
require_once "../Config/Conexion.php";

$sql_usuarios = "SELECT id, nombre_usuario FROM usuarios ORDER BY nombre_usuario ASC";
$result_usuarios = mysqli_query($conn, $sql_usuarios);
$lista_usuarios = [];
if ($result_usuarios) {
    while ($row = mysqli_fetch_assoc($result_usuarios)) {
        $lista_usuarios[] = $row;
    }
}

// Cargar municipios dinámicamente desde la tabla 'equipos'
$sql_regiones = "SELECT DISTINCT municipio FROM equipos WHERE municipio IS NOT NULL AND municipio != '' ORDER BY municipio ASC";
$result_regiones = mysqli_query($conn, $sql_regiones);
$lista_regiones = [];
if ($result_regiones) {
    while ($row = mysqli_fetch_assoc($result_regiones)) {
        $lista_regiones[] = $row['municipio'];
    }
}

// Cargar catálogo completo de equipos de forma segura
$equipos_json_list = [];
$res_equipos = $conn->query("SELECT * FROM equipos");
if ($res_equipos) {
    while ($eq_row = $res_equipos->fetch_assoc()) {
        $equipos_json_list[] = $eq_row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Reportes - CFE División Bajío</title>
    
    <!-- Enlace a la hoja de estilos con forzado de anti-caché ?v=time en todas las rutas posibles -->
    <link rel="stylesheet" href="Estilos-reportes.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="estilos-reportes.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../CSS/Estilos-reportes.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../css/estilos-reportes.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-reportes.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-reportes.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/css/estilos-reportes.css?v=<?php echo time(); ?>">
    
    <!-- Favicon institucional -->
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
            <?php echo htmlspecialchars($iniciales); ?>
        </div>
    </header>

    <!-- 2. Fondo Oscuro para cerrar menú móvil al tocar fuera -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- 3. Menú Lateral (IDÉNTICO A CONFIGURACIÓN Y MANTENIMIENTOS) -->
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
                <a href="Inicio.php" class="nav-item"><span class="nav-icon">🏠</span> Inicio</a>
                <a href="Equipos.php" class="nav-item"><span class="nav-icon">💻</span> Equipos</a>
                <a href="Mantenimientos.php" class="nav-item"><span class="nav-icon">🛠️</span> Mantenimientos</a>
                <a href="Calendario.php" class="nav-item"><span class="nav-icon">📅</span> Calendario</a>
                <a href="Reportes.php" class="nav-item active"><span class="nav-icon">📊</span> Reportes</a>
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
        
       <header class="topbar">
            <div class="topbar-path">División Bajío > TIC > <span class="path-current">Reportes</span></div>
            <div class="topbar-row-main">
                <div class="topbar-left-side">
                    <h1 class="page-main-title">Reportes y Análisis</h1>
                </div>
                    
                <div class="topbar-right">
                    <div class="search-box">
                        <span class="search-icon">🔍</span>
                        <input type="text" placeholder="Buscar reportes...">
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

        <main class="dashboard-content">
            
            <div class="reports-header-section">
                <h2>Generación de Formatos Oficiales</h2>
                <p class="subtitle-info">Genera formatos oficiales CFE con checklist adaptado al tipo de activo</p>
            </div>

            <?php if (!empty($mensaje)): ?>
                <div class="alert-box alert-success" style="background: #e8f5e9; color: #1b5e20; border-left: 5px solid #2e7d32; padding: 14px 16px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; font-size: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 18px; line-height: 1;">✓</span>
                    <span><?php echo htmlspecialchars($mensaje); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-box alert-error" style="background: #ffebee; color: #b71c1c; border-left: 5px solid #c62828; padding: 14px 16px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; font-size: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 18px; line-height: 1;">⚠</span>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form action="Generar_reporte.php" method="POST" class="params-card">
                <div class="params-card-title">Parámetros del Reporte y Personal Responsable</div>
                
                <div class="email-config-box">
                    <h3 class="email-config-title">📧 Configuración de Envío por Correo (Opcional)</h3>
                    <div class="email-config-grid">
                        <div class="form-group no-margin-bottom">
                            <label class="form-label">Correo(s) del destinatario (separados por coma):</label>
                            <input type="email" name="email_destino" placeholder="ejemplo@cfe.mx" class="form-control">
                        </div>
                        <div class="form-group checkbox-group no-margin-bottom">
                            <input type="checkbox" id="enviar_correo" name="enviar_correo" value="1">
                            <label for="enviar_correo">¿Enviar reporte por correo?</label>
                        </div>
                    </div>
                </div>

                <div class="params-grid-6">
                    <div class="form-group">
                        <label class="form-label">Fecha Inicio</label>
                        <div class="input-with-icon">
                            <input type="date" name="fecha_inicio" class="form-control" value="">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Fecha Fin</label>
                        <div class="input-with-icon">
                            <input type="date" name="fecha_fin" class="form-control" value="">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Agencia / Municipio</label>
                        <select name="region" id="select_region" class="form-select">
                            <option value="TODAS" selected>Todas las Regiones</option>
                            <?php foreach ($lista_regiones as $reg): ?>
                                <option value="<?php echo htmlspecialchars($reg); ?>"><?php echo htmlspecialchars($reg); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tipo Equipo</label>
                        <select name="tipo_equipo" id="tipo_equipo" class="form-select" onchange="actualizarChecklistDinamico(false)">
                            <option value="CFEMATICO">CFEmático (Oficial CFE)</option>
                            <option value="CFETURNO" selected>CFETurno (Oficial CFE)</option>
                            <option value="COMPUTADORAS DE ESCRITORIO">Computadoras de Escritorio (PC)</option>
                            <option value="LAPTOP">Laptop</option>
                            <option value="TABLETA / TERMINAL PORTATIL">Tableta / Terminal Portátil (TP)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tipo Mant.</label>
                        <select name="tipo_mant" class="form-select">
                            <option value="PREVENTIVO" selected>Preventivo</option>
                            <option value="CORRECTIVO">Correctivo</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Estado</label>
                        <select name="estado" class="form-select">
                            <option value="Completado" selected>Completado</option>
                            <option value="Programado">Programado</option>
                        </select>
                    </div>
                </div>

                <div class="tech-resp-grid">
                    <div class="form-group">
                        <label class="form-label">Técnico que realiza el mantenimiento:</label>
                        <select name="tecnico" required class="form-select">
                            <option value="">-- Seleccionar usuario --</option>
                            <?php foreach ($lista_usuarios as $usr): ?>
                                <option value="<?php echo htmlspecialchars($usr['nombre_usuario']); ?>" 
                                    <?php echo ($usr['nombre_usuario'] == $nombre_usuario) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($usr['nombre_usuario']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Responsable del Centro de Atención / Área:</label>
                        <input type="text" name="responsable_equipo" id="responsable_equipo" value="" placeholder="Nombre del responsable / custodio" required class="form-control">
                    </div>
                </div>

                <!-- SECCIÓN DE DETECCIÓN Y DATOS DEL EQUIPO -->
                <div id="extra-cfematico-box" class="extra-equipment-grid">
                    <div class="form-group" style="position: relative;">
                        <label id="lbl_campo2" class="form-label" style="font-weight: 700; color: #004d38;">Número de Serie (Auto-detectar):</label>
                        <input type="text" name="num_serie" id="num_serie" value="<?php echo htmlspecialchars($_GET['serie'] ?? ''); ?>" placeholder="Escriba o pegue el número de serie..." class="form-control" autocomplete="off" list="lista_series_equipos" required>
                        <datalist id="lista_series_equipos">
                            <?php foreach ($equipos_json_list as $eq): ?>
                                <option value="<?php echo htmlspecialchars($eq['serie']); ?>"><?php echo htmlspecialchars(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? '') . ' - ' . ($eq['tipo'] ?? ''))); ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <div id="serie_match_indicator" style="display: none; font-size: 12px; color: #166534; margin-top: 5px; font-weight: 600; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 4px 8px; border-radius: 4px;"></div>
                    </div>
                    <div class="form-group">
                        <label id="lbl_campo1" class="form-label">Modelo:</label>
                        <input type="text" name="num_equipo" id="num_equipo" placeholder="Modelo del equipo" class="form-control">
                    </div>
                    <div class="form-group">
                        <label id="lbl_campo3" class="form-label">Número de Inventario:</label>
                        <input type="text" name="num_inventario" id="num_inventario" placeholder="Inventario / ID CFE" class="form-control">
                    </div>
                </div>

                <div class="checklist-builder">
                    <h3 id="titulo-checklist">Checklist y Pruebas Oficiales</h3>
                    <p class="checklist-sublabel">Marca SÍ o NO para cada concepto de mantenimiento preventivo/correctivo.</p>
                    
                    <div class="chk-items-grid" id="contenedor-items">
                        <!-- Llenado automático vía JS -->
                    </div>
                </div>

                <div class="diag-obs-grid">
                    <div class="form-group">
                        <label class="form-label">Diagnóstico de Fallas:</label>
                        <textarea name="diagnostico_fallas" id="diagnostico_fallas" rows="2" class="form-control">Pedestal dañado, Botón dañado, impresora dañada.</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Observaciones Generales:</label>
                        <textarea name="observaciones_generales" id="observaciones_generales" rows="2" class="form-control" placeholder="Comentarios generales..."></textarea>
                    </div>
                </div>

                <div class="params-action-row">
                    <button type="submit" class="btn-generate-cfe">
                        <span>📄</span> Generar Formato Oficial CFE
                    </button>
                </div>
            </form>

        </main>
    </div>

<script>
    // Catálogo completo de equipos desde la base de datos
    const catalogoEquipos = <?php echo json_encode($equipos_json_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;

    const itemsPorEquipo = {
        "CFEMATICO": [
            "MANTENIMIENTO DE GABINETE", "ORGANIZACION Y ESTADO DEL CABLEADO", "MANTENIMIENTO A PC",
            "MANTENIMIENTO A MONITOR", "MANTENIMIENTO A ESCANER", "MANTENIMIENTO A IMPRESORA",
            "MANTENIMIENTO A TARJETA DE INTERFAZ", "MANTENIMIENTO A TONELEROS", 
            "MANTENIMIENTO A DISPENSADOR DE BILLETES", "MANTENIMIENTO A ACEPTADOR DE BILLETES", 
            "MANTENIMIENTO A ACEPTADOR DE MONEDAS", "REVISION DE UPS", "VERSION INSTALADA", 
            "ANTIVIRUS CORPORATIVO", "VERIFICAR FECHA Y HORA CORRECTA",
            "VERIFICAR COMUNICACIÓN CON MONITOREO", "VERIFICAR COMUNICACIÓN CON SICOM",
            "PRUEBAS DE ACEPTACIÓN DE MONEDAS", "PRUEBAS DE ACEPTACIÓN DE BILLETES",
            "PRUEBAS DE DISPENSADO DE MONEDAS", "PRUEBAS DE DISPENSADO DE BILLETES",
            "LECTURA DE RECIBO", "PRUEBAS DE IMPRESIÓN"
        ],
        "CFETURNO": [
            "MANTENIMIENTO CFETURNO SERVIDOR", "SCANDISK DISCO DURO",
            "BORRADO DE ARCHIVOS TEMPORALES DE WINDOWS", "DESFRAGMENTACION DE DISCO DURO",
            "ACTUALIZACION DE ANTIVIRUS CORPORATIVO", "LIMPIEZA EXTERNA A PANTALLA LCD / DISPLAY",
            "LIMPIEZA PEDESTAL", "MANTENIMIENTO SERVIDOR MONIVENT", "MANTENIMIENTO IMPRESORA",
            "VERIFICAR / INSTALAR LA ULTIMA VERSION LIBERADA DE CFETURNO SERVIDOR",
            "VERIFICAR / INSTALAR LA ULTIMA VERSION LIBERADA DE CFETURNO CLIENTE - MONIVENT",
            "VERIFICAR CONFIGURACION DE AGENTE DE CFETURNO"
        ],
        "COMPUTADORAS DE ESCRITORIO": [
            "Limpieza interna de gabinete (componentes, tarjeta madre y ventiladores)",
            "Limpieza externa de gabinete, monitor, teclado y ratón",
            "Verificación y acomodo de cableado interno y externo",
            "Revisión y sopleteado de fuente de poder",
            "Verificación de conexiones eléctricas y de red",
            "Actualización de Antivirus Corporativo / Institucional",
            "Limpieza de archivos temporales y optimización del Sistema Operativo",
            "Verificación de estado S.M.A.R.T. del disco duro"
        ],
        "LAPTOP": [
            "Limpieza externa de carcasa, pantalla LCD y teclado",
            "Limpieza y mantenimiento preventivo al sistema de ventilación y disipador",
            "Verificación del estado y autonomía de la batería",
            "Revisión del cargador y cable de alimentación eléctrica",
            "Verificación de puertos USB, HDMI y conectividad Wi-Fi / Red",
            "Actualización de Antivirus Corporativo",
            "Optimización de sistema operativo y borrado de temporales"
        ],
        "TABLETA / TERMINAL PORTATIL": [
            "Limpieza externa y desinfección de pantalla táctil",
            "Revisión y limpieza del puerto de carga (USB / Tipo C)",
            "Prueba de ciclo de carga y rendimiento de batería",
            "Verificación de funcionamiento de botones físicos (encendido, volumen)",
            "Actualización de firmware y sistema operativo",
            "Verificación de conectividad Wi-Fi, Bluetooth y escáner de códigos (si aplica)"
        ]
    };

    function normalizarTexto(str) {
        if (!str) return '';
        return str.toString().trim().toUpperCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
    }

    function buscarYCompletarEquipo(serieIngresada) {
        const query = normalizarTexto(serieIngresada);
        const ind = document.getElementById("serie_match_indicator");

        if (!query) {
            if (ind) ind.style.display = "none";
            return;
        }

        // Buscar coincidencia exacta por serie, idelemento o inventario
        let eq = catalogoEquipos.find(item => normalizarTexto(item.serie) === query);
        
        if (!eq) {
            eq = catalogoEquipos.find(item => normalizarTexto(item.idelemento) === query || normalizarTexto(item.inventario) === query);
        }

        // Si no hay coincidencia exacta pero hay 1 coincidencia que inicie con ese texto
        if (!eq && query.length >= 4) {
            const matches = catalogoEquipos.filter(item => normalizarTexto(item.serie).startsWith(query));
            if (matches.length === 1) {
                eq = matches[0];
            }
        }

        if (eq) {
            const inputModelo = document.getElementById("num_equipo");
            const inputInventario = document.getElementById("num_inventario");
            const inputResponsable = document.getElementById("responsable_equipo");
            const inputEmail = document.querySelector('input[name="email_destino"]');
            const selectRegion = document.getElementById("select_region") || document.querySelector('select[name="region"]');
            const selectTipo = document.getElementById("tipo_equipo");
            const chkEnviarCorreo = document.getElementById("enviar_correo");

            // 1. Modelo (se llena automáticamente con modelo o marca + modelo)
            const modeloTexto = [eq.marca, eq.modelo].filter(Boolean).join(' ').trim() || eq.modelo || eq.tipo || '';
            if (inputModelo) inputModelo.value = modeloTexto;

            // 2. Número de Inventario
            if (inputInventario) inputInventario.value = eq.inventario || eq.idelemento || '';

            // 3. Responsable del Centro de Atención / Custodio
            if (inputResponsable && (eq.custodio || eq.atiende)) {
                inputResponsable.value = (eq.custodio || eq.atiende).trim();
            }

            // 4. Correo de destino
            if (inputEmail && eq.email_responsable) {
                inputEmail.value = eq.email_responsable.trim();
                if (chkEnviarCorreo && !chkEnviarCorreo.checked) {
                    chkEnviarCorreo.checked = true;
                }
            }

            // 5. Región / Municipio
            if (selectRegion && (eq.municipio || eq.entidad)) {
                const munBuscado = normalizarTexto(eq.municipio || eq.entidad);
                let encontrado = false;
                for (let i = 0; i < selectRegion.options.length; i++) {
                    const optVal = normalizarTexto(selectRegion.options[i].value);
                    const optTxt = normalizarTexto(selectRegion.options[i].text);
                    if (optVal === munBuscado || optTxt === munBuscado || (munBuscado.length > 3 && (optVal.includes(munBuscado) || munBuscado.includes(optVal)))) {
                        selectRegion.selectedIndex = i;
                        encontrado = true;
                        break;
                    }
                }
                if (!encontrado && eq.municipio) {
                    const opt = new Option(eq.municipio, eq.municipio, true, true);
                    selectRegion.add(opt);
                }
            }

            // 6. Tipo de Equipo y Checklist
            if (selectTipo && eq.tipo) {
                const tipoUpper = normalizarTexto(eq.tipo + ' ' + (eq.subtipo || ''));
                let tipoMapeado = 'COMPUTADORAS DE ESCRITORIO';
                if (tipoUpper.includes('CFEMAT')) {
                    tipoMapeado = 'CFEMATICO';
                } else if (tipoUpper.includes('CFETURN')) {
                    tipoMapeado = 'CFETURNO';
                } else if (tipoUpper.includes('LAPTOP') || (tipoUpper.includes('PORTATIL') && !tipoUpper.includes('TERMINAL') && !tipoUpper.includes('TP'))) {
                    tipoMapeado = 'LAPTOP';
                } else if (tipoUpper.includes('TABLETA') || tipoUpper.includes('TERMINAL') || tipoUpper.includes('TP')) {
                    tipoMapeado = 'TABLETA / TERMINAL PORTATIL';
                } else if (tipoUpper.includes('COMPUTADORA') || tipoUpper.includes('ESCRITORIO') || tipoUpper.includes('PC')) {
                    tipoMapeado = 'COMPUTADORAS DE ESCRITORIO';
                }

                selectTipo.value = tipoMapeado;
                actualizarChecklistDinamico(true); // Preserva los datos detectados
            }

            if (ind) {
                ind.style.display = "block";
                ind.innerHTML = `✓ Activo detectado: <strong>${modeloTexto}</strong> | Serie: <strong>${eq.serie}</strong>`;
            }
        } else {
            if (ind) ind.style.display = "none";
        }
    }

    function actualizarChecklistDinamico(preservarDatos = false) {
        const selectTipo = document.getElementById("tipo_equipo");
        const tipoSeleccionado = selectTipo.value;
        const titulo = document.getElementById("titulo-checklist");
        const contenedor = document.getElementById("contenedor-items");
        
        const txtDiagnostico = document.getElementById("diagnostico_fallas");
        const txtObservaciones = document.getElementById("observaciones_generales");
        const inputResp = document.getElementById("responsable_equipo");
        
        const lblC1 = document.getElementById("lbl_campo1");
        const lblC2 = document.getElementById("lbl_campo2");
        const lblC3 = document.getElementById("lbl_campo3");
        const inC1 = document.getElementById("num_equipo");
        const inC2 = document.getElementById("num_serie");
        const inC3 = document.getElementById("num_inventario");

        if (lblC1) lblC1.innerText = "Modelo:";
        if (lblC2) lblC2.innerText = "Número de Serie:";
        if (lblC3) lblC3.innerText = "Número de Inventario:";

        if (tipoSeleccionado === "CFEMATICO") {
            titulo.innerText = "Checklist y Pruebas Oficiales - Registro de Mantenimiento de Equipo CFEMÁTICOS";
        } else if (tipoSeleccionado === "CFETURNO") {
            titulo.innerText = "Checklist y Pruebas Oficiales - Registro de Mantenimiento de Equipo CFETURNOS";
        } else {
            titulo.innerText = "Checklist Específico: " + (selectTipo.options[selectTipo.selectedIndex] ? selectTipo.options[selectTipo.selectedIndex].text : tipoSeleccionado);
        }

        contenedor.innerHTML = "";
        let lista = itemsPorEquipo[tipoSeleccionado] || itemsPorEquipo["COMPUTADORAS DE ESCRITORIO"];

        lista.forEach((item, index) => {
            let row = document.createElement("div");
            row.className = "chk-row-item";
            
            let label = document.createElement("span");
            label.innerText = (index + 1) + ". " + item;
            label.className = "chk-label-text";

            let optionsDiv = document.createElement("div");
            optionsDiv.className = "chk-options";

            optionsDiv.innerHTML = `
                <label class="chk-opt-si"><input type="radio" name="chk_item_${index}" value="SI" checked> SÍ</label>
                <label class="chk-opt-no"><input type="radio" name="chk_item_${index}" value="NO"> NO</label>
                <input type="hidden" name="chk_label_${index}" value="${item}">
            `;

            row.appendChild(label);
            row.appendChild(optionsDiv);
            contenedor.appendChild(row);
        });
    }

    document.addEventListener("DOMContentLoaded", function() {
        if (typeof actualizarChecklistDinamico === 'function') {
            actualizarChecklistDinamico(false);
        }

        // Auto-detección instantánea por Número de Serie
        const inputSerie = document.getElementById("num_serie");
        if (inputSerie) {
            inputSerie.addEventListener("input", function() {
                buscarYCompletarEquipo(this.value);
            });
            inputSerie.addEventListener("change", function() {
                buscarYCompletarEquipo(this.value);
            });
            if (inputSerie.value && inputSerie.value.trim() !== '') {
                buscarYCompletarEquipo(inputSerie.value);
            }
        }

        const btnToggle = document.getElementById("btnToggleSidebar");
        const sidebar = document.querySelector(".sidebar");
        const overlay = document.getElementById("sidebarOverlay");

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
    });
</script>

    <!-- Inactividad y Bloqueo (15 min) -->
    <?php include_once file_exists(__DIR__ . '/../Includes/Inactividad.php') ? __DIR__ . '/../Includes/Inactividad.php' : 'Includes/Inactividad.php'; ?>

    <!-- Boton de Ayuda y Soporte TIC -->
    <?php include_once file_exists(__DIR__ . '/../Includes/Ayuda.php') ? __DIR__ . '/../Includes/Ayuda.php' : 'Includes/Ayuda.php'; ?>
</body>
</html>
<?php 
if (isset($conn) && $conn) {
    $conn->close();
}
?>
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