<?php
// 1. Incluir el control centralizado de seguridad (compatible en raíz o dentro de carpetas)
$ruta_seguridad = file_exists(__DIR__ . '/Config/seguridad.php') ? __DIR__ . '/Config/seguridad.php' : (file_exists(__DIR__ . '/../Config/seguridad.php') ? __DIR__ . '/../Config/seguridad.php' : 'Config/seguridad.php');
if (file_exists($ruta_seguridad)) {
    require_once $ruta_seguridad;
}

// 2. Carga dinámica y segura de PHPMailer
if (file_exists(__DIR__ . '/phpmailer/PHPMailer.php')) {
    require_once __DIR__ . '/phpmailer/Exception.php';
    require_once __DIR__ . '/phpmailer/PHPMailer.php';
    require_once __DIR__ . '/phpmailer/SMTP.php';
} elseif (file_exists(__DIR__ . '/../phpmailer/PHPMailer.php')) {
    require_once __DIR__ . '/../phpmailer/Exception.php';
    require_once __DIR__ . '/../phpmailer/PHPMailer.php';
    require_once __DIR__ . '/../phpmailer/SMTP.php';
} elseif (file_exists(__DIR__ . '/../PHPMailer/PHPMailer.php')) {
    require_once __DIR__ . '/../PHPMailer/Exception.php';
    require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/../PHPMailer/SMTP.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$nombre_usuario = $_SESSION['nombre_usuario'] ?? 'Israel Olvera Lopez';
$rol_usuario = $_SESSION['rol'] ?? 'Sin rol';

// Generar iniciales automáticas para el avatar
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

$mensaje = "";
$error = "";

// Recuperar mensajes flash de la sesión
if (isset($_SESSION['mensaje_exito'])) {
    $mensaje = $_SESSION['mensaje_exito'];
    unset($_SESSION['mensaje_exito']);
}
if (isset($_SESSION['mensaje_error'])) {
    $error = $_SESSION['mensaje_error'];
    unset($_SESSION['mensaje_error']);
}

// 3. Control de pasos y pestañas
$paso = isset($_GET['paso']) ? intval($_GET['paso']) : 1;
$tipo_activo = isset($_GET['tab']) ? trim($_GET['tab']) : ''; 
$equipo_seleccionado = null;

// Búsqueda directa por número de serie (vía formulario rápido)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['buscar_serie_directo'])) {
    $serie_buscada = trim($_POST['serie_input'] ?? '');
    if (!empty($serie_buscada)) {
        $stmt_s = $conn->prepare("SELECT * FROM equipos WHERE TRIM(serie) = ? OR TRIM(idelemento) = ? OR TRIM(inventario) = ? OR serie LIKE ? ORDER BY id DESC LIMIT 1");
        $like_s = "%" . $serie_buscada . "%";
        $stmt_s->bind_param("ssss", $serie_buscada, $serie_buscada, $serie_buscada, $like_s);
        $stmt_s->execute();
        $res_s = $stmt_s->get_result();
        if ($res_s && $res_s->num_rows > 0) {
            $equipo_seleccionado = $res_s->fetch_assoc();
            $_SESSION['eq_temp'] = $equipo_seleccionado;
            $stmt_s->close();
            header("Location: Mantenimientos.php?paso=2");
            exit();
        } else {
            $error = "No se encontró ningún equipo con el número de serie o ID: " . htmlspecialchars($serie_buscada);
            $paso = 1;
        }
        $stmt_s->close();
    } else {
        $error = "Por favor ingrese un número de serie o ID para buscar.";
        $paso = 1;
    }
}

// Capturar id_equipo desde URL si viene de Equipos.php, una alerta o notificación
if (isset($_GET['id_equipo']) && intval($_GET['id_equipo']) > 0) {
    $id_eq_url = intval($_GET['id_equipo']);
    $stmt_url = $conn->prepare("SELECT * FROM equipos WHERE id = ?");
    $stmt_url->bind_param("i", $id_eq_url);
    $stmt_url->execute();
    $res_eq_url = $stmt_url->get_result();
    
    if ($res_eq_url && $res_eq_url->num_rows > 0) {
        $equipo_seleccionado = $res_eq_url->fetch_assoc();
        $_SESSION['eq_temp'] = $equipo_seleccionado;
        $paso = 2;
        $tipo_activo = $equipo_seleccionado['tipo'] ?? '';
    }
    $stmt_url->close();
}

// Obtener categorías/tipos disponibles
$tipos_disponibles = [];
$res_tipos = $conn->query("SELECT DISTINCT tipo FROM equipos WHERE tipo IS NOT NULL AND tipo != '' ORDER BY tipo ASC");
if ($res_tipos) {
    while ($row = $res_tipos->fetch_assoc()) {
        $tipos_disponibles[] = $row['tipo'];
    }
}

if (empty($tipo_activo) && !empty($tipos_disponibles)) {
    $tipo_activo = $tipos_disponibles[0];
}

// Cargar catálogo de equipos completo en memoria para autocompletado y detección instantánea
$equipos_json_list = [];
$res_todos_eq = $conn->query("SELECT id, idelemento, tipo, subtipo, marca, modelo, serie, inventario, atiende, entidad, municipio, estado FROM equipos WHERE serie IS NOT NULL AND TRIM(serie) != '' ORDER BY serie ASC");
if ($res_todos_eq) {
    while ($item_eq = $res_todos_eq->fetch_assoc()) {
        $equipos_json_list[] = [
            'id' => (int)$item_eq['id'],
            'idelemento' => $item_eq['idelemento'] ?? '',
            'tipo' => $item_eq['tipo'] ?? '',
            'subtipo' => $item_eq['subtipo'] ?? '',
            'marca' => $item_eq['marca'] ?? '',
            'modelo' => $item_eq['modelo'] ?? '',
            'serie' => $item_eq['serie'] ?? '',
            'inventario' => $item_eq['inventario'] ?? '',
            'atiende' => $item_eq['atiende'] ?? '',
            'entidad' => $item_eq['entidad'] ?? '',
            'municipio' => $item_eq['municipio'] ?? '',
            'estado' => $item_eq['estado'] ?? 'Operativo'
        ];
    }
}

// Selección de equipo en Paso 1 (método tradicional) para pasar al Paso 2
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_equipo']) && $paso == 2) {
    $id_eq = intval($_POST['id_equipo']);
    $stmt_eq = $conn->prepare("SELECT * FROM equipos WHERE id = ?");
    $stmt_eq->bind_param("i", $id_eq);
    $stmt_eq->execute();
    $res_eq = $stmt_eq->get_result();
    
    if ($res_eq && $res_eq->num_rows > 0) {
        $equipo_seleccionado = $res_eq->fetch_assoc();
        $_SESSION['eq_temp'] = $equipo_seleccionado;
    } else {
        $paso = 1;
        $error = "No se encontró el equipo seleccionado.";
    }
    $stmt_eq->close();
}

if ($paso >= 2 && isset($_SESSION['eq_temp'])) {
    $equipo_seleccionado = $_SESSION['eq_temp'];
}

// Procesar el guardado final y envío de correo (Paso 3)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['guardar_mantenimiento'])) {
    $id_equipo = intval($_POST['id_equipo_fin'] ?? 0);
    $tipo_mantenimiento = trim($_POST['tipo_mantenimiento'] ?? 'Preventivo');
    $fecha_programada = trim($_POST['fecha_programada'] ?? '');
    $email_responsable = trim($_POST['email_responsable'] ?? '');
    $descripcion_final = trim($_POST['descripcion'] ?? '');
    $realizado_por = $nombre_usuario;

    // Recuperar datos completos del equipo
    if ($id_equipo > 0) {
        $stmt_fetch_eq = $conn->prepare("SELECT * FROM equipos WHERE id = ?");
        $stmt_fetch_eq->bind_param("i", $id_equipo);
        $stmt_fetch_eq->execute();
        $res_fetch_eq = $stmt_fetch_eq->get_result();
        if ($res_fetch_eq && $res_fetch_eq->num_rows > 0) {
            $equipo_seleccionado = $res_fetch_eq->fetch_assoc();
            $_SESSION['eq_temp'] = $equipo_seleccionado;
        }
        $stmt_fetch_eq->close();
    }
    if (!$equipo_seleccionado && isset($_SESSION['eq_temp'])) {
        $equipo_seleccionado = $_SESSION['eq_temp'];
    }

    if ($id_equipo <= 0 || empty($tipo_mantenimiento) || empty($fecha_programada) || empty($email_responsable)) {
        $error = "El tipo, la fecha programada y el correo del responsable son obligatorios.";
        $paso = 3;
    } else {
        $estado_inicial = 'Pendiente';
        $stmt_ins = $conn->prepare("INSERT INTO mantenimientos_programados (equipo_id, fecha_programada, estado, observaciones) VALUES (?, ?, ?, ?)");
        $stmt_ins->bind_param("isss", $id_equipo, $fecha_programada, $estado_inicial, $descripcion_final);
        $stmt_ins->execute();
        $stmt_ins->close();
        
        // Extraer datos del equipo
        $serie_eq = !empty($equipo_seleccionado['serie']) ? trim($equipo_seleccionado['serie']) : 'Sin serie registrada';
        $marca_eq = !empty($equipo_seleccionado['marca']) ? trim($equipo_seleccionado['marca']) : '';
        $modelo_eq = !empty($equipo_seleccionado['modelo']) ? trim($equipo_seleccionado['modelo']) : '';
        $tipo_eq = !empty($equipo_seleccionado['tipo']) ? trim($equipo_seleccionado['tipo']) : 'Equipo de Cómputo';
        $subtipo_eq = !empty($equipo_seleccionado['subtipo']) ? trim($equipo_seleccionado['subtipo']) : '';
        $inventario_eq = !empty($equipo_seleccionado['inventario']) ? trim($equipo_seleccionado['inventario']) : '';
        $idelemento_eq = !empty($equipo_seleccionado['idelemento']) ? trim($equipo_seleccionado['idelemento']) : '';
        $custodio_eq = !empty($equipo_seleccionado['atiende']) ? trim($equipo_seleccionado['atiende']) : '';
        $entidad_eq = !empty($equipo_seleccionado['entidad']) ? trim($equipo_seleccionado['entidad']) : 'CFE Zona Salvatierra';
        $municipio_eq = !empty($equipo_seleccionado['municipio']) ? trim($equipo_seleccionado['municipio']) : '';
        $ubicacion_eq = trim($entidad_eq . ($municipio_eq ? " / " . $municipio_eq : ""));

        $equipo_nombre_completo = trim("$marca_eq $modelo_eq");
        if (empty($equipo_nombre_completo)) {
            $equipo_nombre_completo = $tipo_eq . (!empty($subtipo_eq) ? " ($subtipo_eq)" : "");
        }
        
        // Formatear la fecha
        $fecha_formateada = $fecha_programada;
        try {
            $dt = new DateTime(str_replace('T', ' ', $fecha_programada));
            $meses_es = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
            ];
            $dias_semana_es = [
                'Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles',
                'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo'
            ];
            $dia_nom = $dias_semana_es[$dt->format('l')] ?? '';
            $dia_num = $dt->format('d');
            $mes_nom = $meses_es[(int)$dt->format('m')] ?? '';
            $anio = $dt->format('Y');
            $hora = $dt->format('h:i A');
            $fecha_formateada = "$dia_nom, $dia_num de $mes_nom de $anio a las $hora hrs";
        } catch (Exception $e) {
            $fecha_formateada = htmlspecialchars($fecha_programada);
        }

        $asunto = "⚠️ Requerimiento de Equipo: {$tipo_eq} {$marca_eq} [Serie: {$serie_eq}] - CFE Mantenimiento TIC";

        // Plantilla de correo institucional CFE
        $cuerpo_correo = '
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Requerimiento de Equipo para Mantenimiento</title>
        </head>
        <body style="margin: 0; padding: 20px; font-family: \'Segoe UI\', Arial, Helvetica, sans-serif; background-color: #f1f5f9; color: #1e293b;">
            <div style="max-width: 650px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 8px 24px rgba(0,0,0,0.1); border: 1px solid #e2e8f0;">
                
                <!-- Encabezado Institucional con Logo CFE -->
                <div style="background: linear-gradient(135deg, #004d38 0%, #003322 100%); color: #ffffff; padding: 26px 20px; text-align: center;">
                    <div style="background: #ffffff; display: inline-block; padding: 8px 18px; border-radius: 10px; margin-bottom: 12px; box-shadow: 0 3px 8px rgba(0,0,0,0.2);">
                        <img src="cid:logo_cfe" alt="CFE" style="max-height: 48px; width: auto; display: block; margin: 0 auto;">
                    </div>
                    <h2 style="margin: 0 0 4px 0; font-size: 20px; font-weight: 700; letter-spacing: 0.3px;">Comisión Federal de Electricidad</h2>
                    <p style="margin: 0; font-size: 13px; color: #cbd5e1;">División Bajío &bull; Jefatura de TIC &bull; Zona Salvatierra</p>
                    <div style="display: inline-block; margin-top: 10px; background: rgba(120, 190, 32, 0.2); border: 1px solid #78be20; color: #a3e635; padding: 4px 14px; border-radius: 20px; font-size: 11.5px; font-weight: 600;">
                        Aviso de Requerimiento de Equipo para Mantenimiento
                    </div>
                </div>

                <!-- Cuerpo del Mensaje -->
                <div style="padding: 28px 25px;">
                    <p style="margin: 0 0 14px 0; font-size: 14.5px; color: #334155;">
                        Estimado/a <strong>' . htmlspecialchars(!empty($custodio_eq) ? $custodio_eq : 'Responsable del Equipo') . '</strong>,
                    </p>
                    <p style="margin: 0 0 18px 0; font-size: 14px; color: #475569; line-height: 1.55;">
                        Por medio del presente comunicado oficial del área de <strong>Tecnologías de la Información y Comunicaciones (TIC)</strong>, se le notifica que se requiere el equipo bajo su resguardo para llevar a cabo su intervención programada de mantenimiento:
                    </p>
                    
                    <!-- Banner Fecha Programada -->
                    <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; border-left: 5px solid #007a58; padding: 14px 16px; margin: 0 0 20px 0; border-radius: 8px;">
                        <span style="font-size: 18px; vertical-align: middle;">📅</span>
                        <strong style="color: #065f46; font-size: 14.5px; margin-left: 6px;">Fecha y Hora Programada:</strong>
                        <div style="color: #047857; font-size: 14.5px; font-weight: 700; margin-top: 4px; padding-left: 28px;">
                            ' . htmlspecialchars($fecha_formateada) . '
                        </div>
                    </div>

                    <!-- Ficha Técnica del Equipo -->
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13.5px;">
                        <tr style="background: #f8fafc;">
                            <td style="padding: 10px 14px; font-weight: 700; color: #004d38; width: 38%; border-bottom: 1px solid #e2e8f0;">Tipo de Equipo:</td>
                            <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0; font-weight: 600;">' . htmlspecialchars($tipo_eq . (!empty($subtipo_eq) ? " ($subtipo_eq)" : "")) . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 14px; font-weight: 700; color: #004d38; border-bottom: 1px solid #e2e8f0;">Marca y Modelo:</td>
                            <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0; font-weight: 700;">' . htmlspecialchars($equipo_nombre_completo) . '</td>
                        </tr>
                        <tr style="background: #f8fafc;">
                            <td style="padding: 10px 14px; font-weight: 700; color: #004d38; border-bottom: 1px solid #e2e8f0;">Número de Serie:</td>
                            <td style="padding: 10px 14px; border-bottom: 1px solid #e2e8f0;">
                                <span style="background: #007a58; color: #ffffff; padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 13px; letter-spacing: 0.5px;">
                                    ' . htmlspecialchars($serie_eq) . '
                                </span>
                            </td>
                        </tr>
                        ' . (!empty($idelemento_eq) || !empty($inventario_eq) ? '
                        <tr>
                            <td style="padding: 10px 14px; font-weight: 700; color: #004d38; border-bottom: 1px solid #e2e8f0;">ID / Inventario:</td>
                            <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">' . htmlspecialchars(trim("$idelemento_eq " . ($inventario_eq ? "($inventario_eq)" : ""))) . '</td>
                        </tr>' : '') . '
                        ' . (!empty($ubicacion_eq) ? '
                        <tr style="background: #f8fafc;">
                            <td style="padding: 10px 14px; font-weight: 700; color: #004d38; border-bottom: 1px solid #e2e8f0;">Ubicación / Entidad:</td>
                            <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">' . htmlspecialchars($ubicacion_eq) . '</td>
                        </tr>' : '') . '
                        <tr>
                            <td style="padding: 10px 14px; font-weight: 700; color: #004d38; border-bottom: 1px solid #e2e8f0;">Tipo de Mantenimiento:</td>
                            <td style="padding: 10px 14px; color: #007a58; border-bottom: 1px solid #e2e8f0; font-weight: 700;">' . htmlspecialchars($tipo_mantenimiento) . '</td>
                        </tr>
                        <tr style="background: #f8fafc;">
                            <td style="padding: 10px 14px; font-weight: 700; color: #004d38; border-bottom: 1px solid #e2e8f0;">Técnico Asignado:</td>
                            <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0; font-weight: 600;">' . htmlspecialchars($realizado_por) . '</td>
                        </tr>
                    </table>

                    ' . (!empty($descripcion_final) ? '
                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 18px;">
                        <strong style="color: #004d38; font-size: 13px; text-transform: uppercase; display: block; margin-bottom: 6px;">📝 Indicaciones / Observaciones Previas:</strong>
                        <p style="margin: 0; font-size: 13.5px; color: #334155; line-height: 1.5;">' . nl2br(htmlspecialchars($descripcion_final)) . '</p>
                    </div>' : '') . '

                    <p style="margin: 20px 0 0 0; font-size: 13.5px; color: #475569; line-height: 1.5;">
                        Agradecemos de antemano su colaboración para tener listo y disponible el equipo en la fecha y hora señaladas para garantizar el óptimo funcionamiento de su herramienta de trabajo.
                    </p>
                </div>

                <!-- Pie de Correo Institucional -->
                <div style="background: #f8fafc; padding: 20px 24px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; line-height: 1.6;">
                    <strong style="color: #004d38; font-size: 13px;">Departamento de TIC &bull; CFE Zona Salvatierra / División Bajío</strong><br>
                    📧 Correo de Contacto: <a href="mailto:mantenimientos.tics@outlook.es" style="color: #007a58; text-decoration: none; font-weight: 600;">mantenimientos.tics@outlook.es</a><br>
                    ☎️ Extensiones: <strong>15801</strong> (Ing. Israel Olvera) &bull; <strong>15803</strong> (Téc. Eliezer Juárez) &bull; <strong>15710</strong> (Ing. Juan Carlos Rangel)<br>
                    📍 Antigua carret. aqm KM.2 colonia Molino de Avila cp 38900 Salvatierra gto &bull; Horario: 8:00 am a 3:30 pm<br>
                    <span style="font-size: 11px; color: #94a3b8; display: block; margin-top: 8px;">Este es un mensaje automático generado por el Sistema Web de Mantenimientos CFE.</span>
                </div>
            </div>
        </body>
        </html>';

        // Envío seguro mediante PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = '090609az04@gmail.com'; 
            $mail->Password   = 'erweuvtrtyibzyxy';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';

            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
            
            // Incrustar el logo oficial de CFE como imagen CID adjunta
            $ruta_logo = file_exists(__DIR__ . '/Img/logo-cfe.png') ? __DIR__ . '/Img/logo-cfe.png' : (file_exists(__DIR__ . '/../Img/logo-cfe.png') ? __DIR__ . '/../Img/logo-cfe.png' : '');
            if (!empty($ruta_logo) && file_exists($ruta_logo)) {
                $mail->addEmbeddedImage($ruta_logo, 'logo_cfe', 'logo-cfe.png');
            }
            
            $mail->setFrom('090609az04@gmail.com', 'Israel Olvera Lopez - CFE Mantenimiento TIC');
            $mail->addReplyTo('mantenimientos.tics@outlook.es', 'Israel Olvera Lopez');
            $mail->addAddress($email_responsable);

            $mail->isHTML(true);
            $mail->Subject = "=?UTF-8?B?" . base64_encode($asunto) . "?=";
            $mail->Body    = $cuerpo_correo;

            $mail->send();
            $_SESSION['mensaje_exito'] = "Tu correo fue enviado correctamente";
        } catch (Exception $e) {
            $_SESSION['mensaje_error'] = "El mantenimiento se guardó, pero el correo no pudo enviarse. Error: {$mail->ErrorInfo}";
        }

        unset($_SESSION['eq_temp']);
        
        header("Location: Mantenimientos.php?paso=1&tab=" . urlencode($tipo_activo));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Mantenimientos - CFE División Bajío</title>
    
    <!-- Enlace a la hoja de estilos externa con anti-caché ?v=time -->
    <link rel="stylesheet" href="Estilos-mantenimientos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-mantenimientos.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-mantenimientos.css?v=<?php echo time(); ?>">
    
    <!-- Favicon institucional -->
    <link rel="icon" href="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.href='Img/logo-cfe.png'" type="image/png">

    <style>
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
                <a href="Mantenimientos.php" class="nav-item active"><span class="nav-icon">🛠️</span> Mantenimientos</a>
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
            <a href="/Mantenimiento_CFE/Index.php" class="logout-link" style="display: block; margin-top: 10px; font-size: 13px; color: #ff6b6b; text-decoration: none; padding-left: 5px;">🚪 Cerrar sesión</a>
        </div>
    </aside>

    <!-- 4. Contenedor Principal -->
    <div class="main-container">
        <header class="topbar">
            <div class="topbar-left">
                <h1 class="page-main-title">Gestión de Mantenimientos</h1>
            </div>
        </header>

        <main class="dashboard-content">

            <!-- STEPPER DINÁMICO RESPONSIVO -->
            <div class="stepper-container">
                <div class="step-item <?php echo ($paso == 1) ? 'active' : ''; ?>">
                    <div class="step-circle">1</div> <span>Equipo</span>
                </div>
                <div class="step-line"></div>
                <div class="step-item <?php echo ($paso == 2) ? 'active' : ''; ?>">
                    <div class="step-circle">2</div> <span>Datos</span>
                </div>
                <div class="step-line"></div>
                <div class="step-item <?php echo ($paso == 3) ? 'active' : ''; ?>">
                    <div class="step-circle">3</div> <span>Programación</span>
                </div>
            </div>

            <?php if (!empty($mensaje)): ?>
                <div class="alert-box alert-success" style="background: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 6px; margin-bottom: 15px;">
                    ✓ <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-box alert-error" style="background: #ffebee; color: #c62828; padding: 12px; border-radius: 6px; margin-bottom: 15px;">
                    ⚠ <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- PASO 1: SELECCIONAR EQUIPO CON DETECCIÓN AUTOMÁTICA POR NÚMERO DE SERIE -->
            <?php if ($paso == 1): ?>
                <div class="card-box">
                    <h2 class="card-title">Paso 1: Seleccione el Equipo a Intervenir</h2>

                    <!-- CAJA DE BÚSQUEDA RÁPIDA Y DETECCIÓN AUTOMÁTICA POR NÚMERO DE SERIE -->
                    <div class="search-serie-container">
                        <div class="search-serie-header">
                            <span class="search-serie-icon">⚡</span>
                            <div>
                                <h3 class="search-serie-title">Detección Rápida por Número de Serie</h3>
                                <p class="search-serie-subtitle">Escribe o escanea el número de serie o ID para autodetectar el equipo y continuar al instante</p>
                            </div>
                        </div>

                        <!-- Formulario de búsqueda directa por teclado / escáner -->
                        <form method="POST" action="Mantenimientos.php" id="formBuscarSerieDirecto" onsubmit="return validarEnvioSerie();">
                            <input type="hidden" name="buscar_serie_directo" value="1">
                            <div class="search-serie-input-wrapper">
                                <input type="text" name="serie_input" id="inputSerieRapida" class="form-control input-serie-fast" 
                                       placeholder="Escribe o escanea la serie o ID (ej. CENCL20287, 1006030, DNH-2007P)..." 
                                       autocomplete="off" autofocus>
                                <button type="button" id="btnLimpiarSerie" class="btn-clear-serie" style="display:none;" title="Limpiar">&times;</button>
                            </div>
                        </form>

                        <!-- Menú desplegable de coincidencias en vivo -->
                        <div id="contenedorSugerencias" class="serie-suggestions-dropdown" style="display:none;"></div>

                        <!-- Tarjeta interactiva del Equipo Detectado en tiempo real -->
                        <div id="cardEquipoDetectado" class="detected-equipment-box" style="display:none;">
                            <div class="detected-header">
                                <span class="detected-badge">✓ Equipo Identificado en Inventario</span>
                                <small id="detTipoBadge" style="font-weight:700; color:#007a58; font-size:12.5px;"></small>
                            </div>
                            <div class="detected-info-grid">
                                <div class="detected-field">
                                    <span class="detected-label">Equipo:</span>
                                    <span class="detected-val" id="detMarcaModelo">-</span>
                                </div>
                                <div class="detected-field">
                                    <span class="detected-label">Número de Serie:</span>
                                    <span class="detected-val" id="detSerie" style="color:#004d38; font-size:14px;">-</span>
                                </div>
                                <div class="detected-field">
                                    <span class="detected-label">ID Elemento / Inventario:</span>
                                    <span class="detected-val" id="detIdInventario">-</span>
                                </div>
                                <div class="detected-field">
                                    <span class="detected-label">Ubicación / Entidad:</span>
                                    <span class="detected-val" id="detUbicacion">-</span>
                                </div>
                            </div>
                            
                            <!-- Formulario para avanzar directo al Paso 2 -->
                            <form action="Mantenimientos.php?paso=2" method="POST" id="formAvanzarPaso2Detectado" class="detected-action-row">
                                <input type="hidden" name="id_equipo" id="hiddenIdEquipo" value="">
                                <button type="submit" class="btn-primary" style="background:#007a58; font-size:14px; padding:10px 22px;">
                                    Continuar con este Equipo al Paso 2 →
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- SEPARADOR VISUAL -->
                    <div class="divider-separator">
                        <span class="divider-text">O bien, selecciona manualmente por categoría</span>
                    </div>
                    
                    <!-- Pestañas de Categoría Tradicional -->
                    <?php if (!empty($tipos_disponibles)): ?>
                        <div class="tabs-bar">
                            <?php foreach ($tipos_disponibles as $t): ?>
                                <a href="Mantenimientos.php?paso=1&tab=<?php echo urlencode($t); ?>" 
                                   class="tab-btn <?php echo ($tipo_activo === $t) ? 'active' : ''; ?>">
                                    <?php echo htmlspecialchars($t); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php
                    $stmt_equipos = $conn->prepare("SELECT * FROM equipos WHERE tipo = ? ORDER BY marca, modelo ASC");
                    $stmt_equipos->bind_param("s", $tipo_activo);
                    $stmt_equipos->execute();
                    $res_equipos = $stmt_equipos->get_result();
                    ?>

                    <?php if ($res_equipos && $res_equipos->num_rows > 0): ?>
                        <form action="Mantenimientos.php?paso=2" method="POST">
                            <div class="form-group">
                                <label for="selectEquipo" class="form-label">Seleccione el equipo por marca, modelo o serie:</label>
                                <select name="id_equipo" id="selectEquipo" class="form-select" required>
                                    <option value="">-- Seleccionar Equipo de <?php echo htmlspecialchars($tipo_activo); ?> --</option>
                                    <?php while ($eq = $res_equipos->fetch_assoc()): ?>
                                        <option value="<?php echo $eq['id']; ?>">
                                            <?php echo htmlspecialchars(trim(($eq['marca'] ?? '') . ' ' . ($eq['modelo'] ?? '')) . ' (Serie: ' . $eq['serie'] . ') - ' . ($eq['entidad'] ?? 'CFE')); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="action-buttons-group">
                                <button type="submit" class="btn-primary">Continuar al Paso 2 →</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p style="color: var(--text-secondary); font-size: 14px;">No hay equipos registrados en la categoría <strong><?php echo htmlspecialchars($tipo_activo); ?></strong>.</p>
                    <?php endif; ?>
                    <?php $stmt_equipos->close(); ?>
                </div>

            <!-- PASO 2: CONFIRMAR DETALLES DEL EQUIPO -->
            <?php elseif ($paso == 2 && $equipo_seleccionado): ?>
                <div class="card-box">
                    <h2 class="card-title">Paso 2: Confirmar Información del Equipo</h2>
                    
                    <div class="details-grid">
                        <div class="detail-item">
                            <strong>Tipo de Equipo</strong>
                            <span><?php echo htmlspecialchars($equipo_seleccionado['tipo'] ?? 'N/D'); ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Marca y Modelo</strong>
                            <span><?php echo htmlspecialchars(trim(($equipo_seleccionado['marca'] ?? '') . ' ' . ($equipo_seleccionado['modelo'] ?? ''))); ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Número de Serie</strong>
                            <span style="font-weight:700; color:#004d38;"><?php echo htmlspecialchars($equipo_seleccionado['serie'] ?? 'N/D'); ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>ID Elemento / Inventario</strong>
                            <span><?php echo htmlspecialchars(($equipo_seleccionado['idelemento'] ?? 'N/D') . ' / ' . ($equipo_seleccionado['inventario'] ?? '0')); ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Ubicación / Entidad</strong>
                            <span><?php echo htmlspecialchars(trim(($equipo_seleccionado['entidad'] ?? '') . ', ' . ($equipo_seleccionado['municipio'] ?? ''))); ?></span>
                        </div>
                        <div class="detail-item">
                            <strong>Estado Operativo</strong>
                            <span><?php echo htmlspecialchars($equipo_seleccionado['estado'] ?? 'Operativo'); ?></span>
                        </div>
                    </div>

                    <div class="action-buttons-group">
                        <a href="Mantenimientos.php?paso=1&tab=<?php echo urlencode($tipo_activo); ?>" class="btn-secondary">← Cambiar Equipo</a>
                        <a href="Mantenimientos.php?paso=3" class="btn-primary">Continuar a Programación →</a>
                    </div>
                </div>

            <!-- PASO 3: PROGRAMACIÓN Y NOTIFICACIÓN POR CORREO -->
            <?php elseif ($paso == 3 && $equipo_seleccionado): ?>
                <div class="card-box">
                    <h2 class="card-title">Paso 3: Programar Mantenimiento</h2>

                    <form action="Mantenimientos.php" method="POST">
                        <input type="hidden" name="id_equipo_fin" value="<?php echo $equipo_seleccionado['id']; ?>">

                        <div class="form-group">
                            <label class="form-label">Equipo Seleccionado:</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars(trim(($equipo_seleccionado['marca'] ?? '') . ' ' . ($equipo_seleccionado['modelo'] ?? '')) . ' (Serie: ' . ($equipo_seleccionado['serie'] ?? '') . ') - ' . ($equipo_seleccionado['tipo'] ?? '')); ?>" readonly style="background-color: #f1f5f9; cursor: not-allowed; font-weight:600;">
                        </div>

                        <!-- Selector oficial: Únicamente Preventivo o Correctivo -->
                        <div class="form-group">
                            <label for="tipo_mantenimiento" class="form-label">Tipo de Mantenimiento: *</label>
                            <select name="tipo_mantenimiento" id="tipo_mantenimiento" class="form-select" required>
                                <option value="Preventivo" selected>
                                    🧹 Mantenimiento Preventivo (Limpieza, Hardware y Ajuste General)
                                </option>
                                <option value="Correctivo">
                                    🔧 Mantenimiento Correctivo (Reparación de Falla / Sustitución de Piezas)
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="fecha_programada" class="form-label">Fecha y Hora Programada: *</label>
                            <input type="datetime-local" name="fecha_programada" id="fecha_programada" class="form-control" required value="<?php echo date('Y-m-d\TH:i', strtotime('+1 day 09:00')); ?>">
                        </div>

                        <div class="form-group">
                            <label for="email_responsable" class="form-label">Correo Electrónico del Responsable / Solicitante: *</label>
                            <input type="email" name="email_responsable" id="email_responsable" class="form-control" placeholder="ejemplo@cfe.mx" required>
                            <span class="field-help">Se enviará una notificación institucional con el requerimiento del equipo para su mantenimiento.</span>
                        </div>

                        <div class="form-group">
                            <label for="descripcion" class="form-label">Indicaciones o Motivo General:</label>
                            <textarea name="descripcion" id="descripcion" rows="3" class="form-control" placeholder="Describa el trabajo a realizar o indicaciones previas para el usuario..."></textarea>
                        </div>

                        <div class="action-buttons-group">
                            <a href="Mantenimientos.php?paso=2" class="btn-secondary">← Regresar</a>
                            <button type="submit" name="guardar_mantenimiento" class="btn-primary">Programar y Enviar Aviso</button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="card-box">
                    <p style="color: var(--text-secondary); margin-bottom: 15px;">No hay un equipo en proceso de mantenimiento.</p>
                    <a href="Mantenimientos.php?paso=1" class="btn-primary">Iniciar Programación de Mantenimiento</a>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <!-- Catálogo de Equipos en JSON para autocompletado instantáneo -->
    <script>
    const catalogoEquipos = <?php echo json_encode($equipos_json_list, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?> || [];

    document.addEventListener("DOMContentLoaded", () => {

        // 1. Lógica de Búsqueda Rápida y Detección Automática por Número de Serie (Paso 1)
        const inputSerie = document.getElementById("inputSerieRapida");
        const btnLimpiar = document.getElementById("btnLimpiarSerie");
        const sugerenciasBox = document.getElementById("contenedorSugerencias");
        const cardDetectado = document.getElementById("cardEquipoDetectado");
        const hiddenId = document.getElementById("hiddenIdEquipo");

        if (inputSerie && catalogoEquipos.length > 0) {
            
            function buscarCoincidencias(termino) {
                termino = termino.trim().toLowerCase();
                if (!termino) {
                    sugerenciasBox.style.display = "none";
                    if (btnLimpiar) btnLimpiar.style.display = "none";
                    return [];
                }

                if (btnLimpiar) btnLimpiar.style.display = "block";

                return catalogoEquipos.filter(eq => {
                    const s = (eq.serie || '').toLowerCase();
                    const id = (eq.idelemento || '').toLowerCase();
                    const inv = (eq.inventario || '').toLowerCase();
                    const mm = ((eq.marca || '') + ' ' + (eq.modelo || '')).toLowerCase();
                    return s.includes(termino) || id.includes(termino) || inv.includes(termino) || mm.includes(termino);
                }).slice(0, 8); // Máximo 8 sugerencias
            }

            function seleccionarEquipoDetectado(eq) {
                if (!eq) return;

                // Rellenar datos en la tarjeta de previsualización
                document.getElementById("detMarcaModelo").textContent = (eq.marca + ' ' + eq.modelo).trim() || 'Equipo CFE';
                document.getElementById("detSerie").textContent = eq.serie || 'N/D';
                document.getElementById("detIdInventario").textContent = (eq.idelemento || 'N/D') + ' / ' + (eq.inventario || '0');
                document.getElementById("detUbicacion").textContent = (eq.entidad || '') + (eq.municipio ? ', ' + eq.municipio : '');
                document.getElementById("detTipoBadge").textContent = eq.tipo || '';
                
                hiddenId.value = eq.id;
                inputSerie.value = eq.serie;
                
                // Mostrar tarjeta y ocultar menú desplegable
                cardDetectado.style.display = "flex";
                sugerenciasBox.style.display = "none";

                // Resaltar suavemente con scroll si es móvil
                if (window.innerWidth <= 768) {
                    cardDetectado.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }

            inputSerie.addEventListener("input", function() {
                const term = this.value;
                const resultados = buscarCoincidencias(term);

                // Si hay coincidencia exacta por serie
                const coincidenciaExacta = catalogoEquipos.find(e => (e.serie || '').toLowerCase() === term.trim().toLowerCase());
                if (coincidenciaExacta) {
                    seleccionarEquipoDetectado(coincidenciaExacta);
                    return;
                }

                if (resultados.length > 0) {
                    sugerenciasBox.innerHTML = "";
                    resultados.forEach(item => {
                        const div = document.createElement("div");
                        div.className = "suggestion-item";
                        div.innerHTML = `
                            <div>
                                <span class="suggestion-serie">${item.serie}</span>
                                <div class="suggestion-meta">${item.marca} ${item.modelo} &bull; ${item.tipo}</div>
                            </div>
                            <span style="color:#007a58; font-weight:700; font-size:12px;">Seleccionar →</span>
                        `;
                        div.addEventListener("click", function() {
                            seleccionarEquipoDetectado(item);
                        });
                        sugerenciasBox.appendChild(div);
                    });
                    sugerenciasBox.style.display = "block";
                } else {
                    sugerenciasBox.style.display = "none";
                }
            });

            // Al presionar Enter en el input: si hay una tarjeta detectada, avanzar; si no, buscar
            inputSerie.addEventListener("keydown", function(e) {
                if (e.key === "Enter") {
                    e.preventDefault();
                    if (cardDetectado && cardDetectado.style.display !== "none" && hiddenId.value) {
                        const formDet = document.getElementById("formAvanzarPaso2Detectado") || document.querySelector(".detected-action-row");
                        if (formDet) formDet.submit();
                    } else {
                        document.getElementById("formBuscarSerieDirecto").submit();
                    }
                }
            });

            if (btnLimpiar) {
                btnLimpiar.addEventListener("click", function() {
                    inputSerie.value = "";
                    cardDetectado.style.display = "none";
                    sugerenciasBox.style.display = "none";
                    this.style.display = "none";
                    hiddenId.value = "";
                    inputSerie.focus();
                });
            }

            // Ocultar sugerencias al hacer clic fuera
            document.addEventListener("click", function(e) {
                if (!inputSerie.contains(e.target) && !sugerenciasBox.contains(e.target)) {
                    sugerenciasBox.style.display = "none";
                }
            });
        }

        // 2. Control del Menú Móvil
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

        if (btnToggle) btnToggle.addEventListener('click', toggleSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);

        document.querySelectorAll('.sidebar-nav .nav-item').forEach(item => {
            item.addEventListener('click', () => {
                if (window.innerWidth <= 1024) closeSidebar();
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeSidebar();
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 1024) closeSidebar();
        });
    });

    function validarEnvioSerie() {
        const inp = document.getElementById("inputSerieRapida");
        return inp && inp.value.trim() !== "";
    }
    </script>

    <!-- Inactividad y Bloqueo (15 min) si existen -->
    <?php 
    $ruta_inactividad = file_exists(__DIR__ . '/Includes/Inactividad.php') ? __DIR__ . '/Includes/Inactividad.php' : (file_exists(__DIR__ . '/../Includes/Inactividad.php') ? __DIR__ . '/../Includes/Inactividad.php' : '');
    if (!empty($ruta_inactividad)) { include_once $ruta_inactividad; }
    ?>

    <!-- Boton de Ayuda y Soporte TIC si existe -->
    <?php 
    $ruta_ayuda = file_exists(__DIR__ . '/Includes/Ayuda.php') ? __DIR__ . '/Includes/Ayuda.php' : (file_exists(__DIR__ . '/../Includes/Ayuda.php') ? __DIR__ . '/../Includes/Ayuda.php' : '');
    if (!empty($ruta_ayuda)) { include_once $ruta_ayuda; }
    ?>

    <script>
// ==========================================================
// CANDADO DE NAVEGACIÓN: BLOQUEAR FLECHA "ATRÁS" DEL NAVEGADOR
// ==========================================================
(function () {
    window.history.pushState(null, "", window.location.href);
    window.onpopstate = function () {
        window.history.pushState(null, "", window.location.href);
    };
})();
</script>
</body>
</html>
<?php 
if (isset($conn) && $conn) {
    $conn->close();
}
?>