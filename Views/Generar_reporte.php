<?php
/**
 * CFE DIVISIÓN BAJÍO - TIC
 * Generador Oficial de Reportes con Adjunto PDF y Despachador Institucional
 * Archivo: Views/Generar_reporte.php
 */

// 1. Control centralizado de sesión y seguridad institucional
$ruta_seguridad = file_exists(__DIR__ . '/../Config/Seguridad.php') ? __DIR__ . '/../Config/Seguridad.php' : (file_exists(__DIR__ . '/../Config/seguridad.php') ? __DIR__ . '/../Config/seguridad.php' : (file_exists(__DIR__ . '/Config/seguridad.php') ? __DIR__ . '/Config/seguridad.php' : 'Config/seguridad.php'));
if (file_exists($ruta_seguridad)) {
    require_once $ruta_seguridad;
}

$request_data = !empty($_POST) ? $_POST : $_GET;

$tipo_equipo           = $request_data['tipo_equipo'] ?? 'COMPUTADORAS DE ESCRITORIO';
$fecha_inicio          = $request_data['fecha_inicio'] ?? date('Y-m-d');
$region                = $request_data['region'] ?? 'JARAL';
$tipo_mant             = $request_data['tipo_mant'] ?? 'PREVENTIVO';
$tecnico_seleccionado  = $request_data['tecnico'] ?? ($_SESSION['nombre_usuario'] ?? 'Israel Olvera Lopez');
$responsable_ingresado = $request_data['responsable_equipo'] ?? 'MARIA ISABEL MOLINA NIETO';
$num_equipo_ingres     = $request_data['num_equipo'] ?? 'CPMJ0DPKGL9M8U3';
$num_serie_ingres      = $request_data['num_serie'] ?? 'DNH-2007P-050';
$num_inventario_ingres = $request_data['num_inventario'] ?? '579046';
$hora_inicio           = $request_data['hora_inicio'] ?? '13:00';
$hora_termino          = $request_data['hora_termino'] ?? '13:55';
$observaciones_gen     = trim($request_data['observaciones_generales'] ?? 'Mantenimiento preventivo completado satisfactoriamente.');
$diagnostico_ingres    = trim($request_data['diagnostico_fallas'] ?? 'Revisión general de sistema y componentes.');

// Guardar los datos en sesión para que persistan en el envío AJAX del correo
if (!isset($_POST['accion'])) {
    $_SESSION['ultimo_reporte'] = [
        'tipo_equipo'           => $tipo_equipo,
        'fecha_inicio'          => $fecha_inicio,
        'region'                => $region,
        'tipo_mant'             => $tipo_mant,
        'tecnico'               => $tecnico_seleccionado,
        'responsable_equipo'    => $responsable_ingresado,
        'num_equipo'            => $num_equipo_ingres,
        'num_serie'             => $num_serie_ingres,
        'num_inventario'        => $num_inventario_ingres,
        'hora_inicio'           => $hora_inicio,
        'hora_termino'          => $hora_termino,
        'observaciones'         => $observaciones_gen,
        'diagnostico'           => $diagnostico_ingres
    ];
} elseif (isset($_SESSION['ultimo_reporte'])) {
    $tipo_equipo           = $_SESSION['ultimo_reporte']['tipo_equipo'] ?? $tipo_equipo;
    $fecha_inicio          = $_SESSION['ultimo_reporte']['fecha_inicio'] ?? $fecha_inicio;
    $region                = $_SESSION['ultimo_reporte']['region'] ?? $region;
    $tipo_mant             = $_SESSION['ultimo_reporte']['tipo_mant'] ?? $tipo_mant;
    $tecnico_seleccionado  = $_SESSION['ultimo_reporte']['tecnico'] ?? $tecnico_seleccionado;
    $responsable_ingresado = $_SESSION['ultimo_reporte']['responsable_equipo'] ?? $responsable_ingresado;
    $num_equipo_ingres     = $_SESSION['ultimo_reporte']['num_equipo'] ?? $num_equipo_ingres;
    $num_serie_ingres      = $_SESSION['ultimo_reporte']['num_serie'] ?? $num_serie_ingres;
    $num_inventario_ingres = $_SESSION['ultimo_reporte']['num_inventario'] ?? $num_inventario_ingres;
    $hora_inicio           = $_SESSION['ultimo_reporte']['hora_inicio'] ?? $hora_inicio;
    $hora_termino          = $_SESSION['ultimo_reporte']['hora_termino'] ?? $hora_termino;
    $observaciones_gen     = $_SESSION['ultimo_reporte']['observaciones'] ?? $observaciones_gen;
    $diagnostico_ingres    = $_SESSION['ultimo_reporte']['diagnostico'] ?? $diagnostico_ingres;
}

// ==========================================================
// REGISTRO Y ACTUALIZACIÓN EN BASE DE DATOS (CONCLUIR SERVICIO)
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['accion']) && !empty($num_serie_ingres)) {
    require_once __DIR__ . '/../Config/Conexion.php';
    if (isset($conn) && $conn) {
        // 1. Localizar el equipo por número de serie o inventario
        $stmt_f_eq = $conn->prepare("SELECT id, tipo FROM equipos WHERE serie = ? OR inventario = ? LIMIT 1");
        if ($stmt_f_eq) {
            $stmt_f_eq->bind_param("ss", $num_serie_ingres, $num_serie_ingres);
            $stmt_f_eq->execute();
            $res_f_eq = $stmt_f_eq->get_result();
            if ($res_f_eq && $row_f_eq = $res_f_eq->fetch_assoc()) {
                $id_eq_encontrado = (int)$row_f_eq['id'];
                $tipo_eq_encontrado = $row_f_eq['tipo'];

                // 2. Buscar si tiene un mantenimiento pendiente para marcarlo como completado
                $res_pen = $conn->query("SELECT id FROM mantenimientos_programados WHERE equipo_id = $id_eq_encontrado AND estado = 'Pendiente' ORDER BY id ASC LIMIT 1");
                $maint_id = null;
                if ($res_pen && $m_pen = $res_pen->fetch_assoc()) {
                    $maint_id = (int)$m_pen['id'];
                    $obs_escaped = $conn->real_escape_string($observaciones_gen);
                    $conn->query("UPDATE mantenimientos_programados SET estado = 'Completado', fecha_realizada = CURRENT_DATE, observaciones = '$obs_escaped' WHERE id = $maint_id");
                } else {
                    // Si no había uno previo, registrar el evento completado
                    $stmt_ins_m = $conn->prepare("INSERT INTO mantenimientos_programados (equipo_id, numero_semana_o_evento, fecha_programada, fecha_realizada, estado, observaciones) VALUES (?, 'Reporte Directo', CURRENT_DATE, CURRENT_DATE, 'Completado', ?)");
                    if ($stmt_ins_m) {
                        $stmt_ins_m->bind_param("is", $id_eq_encontrado, $observaciones_gen);
                        $stmt_ins_m->execute();
                        $maint_id = $stmt_ins_m->insert_id;
                        $stmt_ins_m->close();
                    }
                }

                // 3. Registrar el detalle técnico en la bitácora
                if ($maint_id > 0) {
                    $es_tp_det = (stripos($tipo_eq_encontrado, 'TERMINAL') !== false || stripos($tipo_eq_encontrado, 'TABLETA') !== false || stripos($tipo_eq_encontrado, 'PORTATIL') !== false);
                    if ($es_tp_det) {
                        $chk_exist = $conn->query("SELECT id FROM detalle_mantenimiento_tabletas WHERE mantenimiento_id = $maint_id LIMIT 1");
                        if ($chk_exist && $chk_exist->num_rows == 0) {
                            $stmt_tab = $conn->prepare("INSERT INTO detalle_mantenimiento_tabletas (mantenimiento_id, no_inventario, hora_inicio, hora_termino, servicio, realizo_servicio, visto_bueno, observaciones, inspeccion_inicial, limpieza_cepillo, limpieza_touch, cubierta_microfibra, sopleteado_externo, calibracion_touch, revision_bateria, software_actualizado, conector_datos, conexion_electrica, cable_carga, estado_teclado, estado_gps, funciona_despues) VALUES (?, ?, ?, ?, 'Preventivo', ?, ?, ?, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1)");
                            if ($stmt_tab) {
                                $stmt_tab->bind_param("issssss", $maint_id, $num_inventario_ingres, $hora_inicio, $hora_termino, $tecnico_seleccionado, $responsable_ingresado, $observaciones_gen);
                                $stmt_tab->execute();
                                $stmt_tab->close();
                            }
                        }
                    } else {
                        $chk_exist = $conn->query("SELECT id FROM detalle_mantenimiento WHERE mantenimiento_id = $maint_id LIMIT 1");
                        if ($chk_exist && $chk_exist->num_rows == 0) {
                            $stmt_det = $conn->prepare("INSERT INTO detalle_mantenimiento (mantenimiento_id, hora_inicio, hora_final, servicio, limpieza_externa, limpieza_pantalla, limpieza_teclado, conexiones_electricas, funciona_despues, antivirus_actualizado, ejecucion_defrag, equipo_dominio, so_actualizado, realizo_servicio, visto_bueno, observaciones) VALUES (?, ?, ?, 'Preventivo', 1, 1, 1, 1, 1, 1, 1, 1, 1, ?, ?, ?)");
                            if ($stmt_det) {
                                $stmt_det->bind_param("isssss", $maint_id, $hora_inicio, $hora_termino, $tecnico_seleccionado, $responsable_ingresado, $observaciones_gen);
                                $stmt_det->execute();
                                $stmt_det->close();
                            }
                        }
                    }
                }
            }
            $stmt_f_eq->close();
        }
    }
}

// ==========================================================
// 2. ENDPOINT AJAX: ENVÍO DEL PDF CON IDENTIDAD INSTITUCIONAL
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'enviar_pdf_ajax') {
    header('Content-Type: application/json; charset=utf-8');
    
    $email_destino = trim($_POST['email_destino'] ?? '');
    $pdf_base64    = $_POST['pdf_base64'] ?? '';

    if (empty($email_destino) || !filter_var($email_destino, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['exito' => false, 'mensaje' => 'Por favor ingresa un correo electrónico válido.']);
        exit();
    }

    if (empty($pdf_base64)) {
        echo json_encode(['exito' => false, 'mensaje' => 'No se recibió el documento PDF para adjuntar.']);
        exit();
    }

    // Ubicar PHPMailer dinámicamente
    $ruta_phpmailer = null;
    if (file_exists(__DIR__ . '/../PHPMailer/PHPMailer.php')) {
        $ruta_phpmailer = __DIR__ . '/../PHPMailer/';
    } elseif (file_exists(__DIR__ . '/../phpmailer/PHPMailer.php')) {
        $ruta_phpmailer = __DIR__ . '/../phpmailer/';
    } elseif (file_exists(__DIR__ . '/phpmailer/PHPMailer.php')) {
        $ruta_phpmailer = __DIR__ . '/phpmailer/';
    } elseif (file_exists(__DIR__ . '/PHPMailer/PHPMailer.php')) {
        $ruta_phpmailer = __DIR__ . '/PHPMailer/';
    }

    if (!$ruta_phpmailer) {
        echo json_encode(['exito' => false, 'mensaje' => 'No se encontró la librería PHPMailer en el servidor.']);
        exit();
    }

    require_once $ruta_phpmailer . 'Exception.php';
    require_once $ruta_phpmailer . 'PHPMailer.php';
    require_once $ruta_phpmailer . 'SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = '090609az04@gmail.com'; 
        $mail->Password   = 'erweuvtrtyibzyxy';
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->setFrom('090609az04@gmail.com', 'Israel Olvera Lopez - CFE Mantenimiento TIC');
        $mail->addReplyTo('mantenimientos.tics@outlook.es', 'Israel Olvera Lopez');
        $mail->addAddress($email_destino);
        $mail->isHTML(true);
        $mail->Subject = "=?UTF-8?B?" . base64_encode("📄 Reporte Oficial de Mantenimiento con PDF Adjunto: {$tipo_equipo} [{$num_serie_ingres}] - CFE") . "?=";

        $mail->Body = '
        <div style="font-family: Arial, sans-serif; background-color: #f1f5f9; padding: 20px; color: #1e293b;">
            <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
                <div style="background: linear-gradient(135deg, #005c42 0%, #003829 100%); color: #ffffff; padding: 22px; text-align: center;">
                    <h2 style="margin: 0; font-size: 19px;">Comisión Federal de Electricidad</h2>
                    <p style="margin: 4px 0 0 0; font-size: 13px; color: #cbd5e1;">División Bajío &bull; Jefatura de TIC &bull; Constancia de Mantenimiento</p>
                </div>
                <div style="padding: 24px;">
                    <div style="display:inline-block; background: #dcfce7; color: #166534; font-weight: bold; padding: 5px 12px; border-radius: 20px; font-size: 12px; margin-bottom: 14px;">
                        ✓ Formato Oficial Adjunto en PDF
                    </div>
                    <p>Estimado(a) <strong>' . htmlspecialchars($responsable_ingresado) . '</strong>,</p>
                    <p style="font-size: 13.5px; line-height: 1.5;">
                        Se adjunta a este correo el <strong>Reporte Oficial de Mantenimiento en formato PDF</strong> correspondiente a su equipo de cómputo/trabajo.
                    </p>
                    
                    <table style="width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 13px;">
                        <tr style="background: #f8fafc;"><th style="text-align: left; padding: 8px; border: 1px solid #e2e8f0; width: 38%;">Tipo de Equipo:</th><td style="padding: 8px; border: 1px solid #e2e8f0;">' . htmlspecialchars($tipo_equipo) . '</td></tr>
                        <tr><th style="text-align: left; padding: 8px; border: 1px solid #e2e8f0;">No. de Serie:</th><td style="padding: 8px; border: 1px solid #e2e8f0; font-weight: bold;">' . htmlspecialchars($num_serie_ingres) . '</td></tr>
                        <tr style="background: #f8fafc;"><th style="text-align: left; padding: 8px; border: 1px solid #e2e8f0;">No. de Inventario:</th><td style="padding: 8px; border: 1px solid #e2e8f0;">' . htmlspecialchars($num_inventario_ingres) . '</td></tr>
                        <tr><th style="text-align: left; padding: 8px; border: 1px solid #e2e8f0;">Agencia / Región:</th><td style="padding: 8px; border: 1px solid #e2e8f0;">' . htmlspecialchars($region) . '</td></tr>
                        <tr style="background: #f8fafc;"><th style="text-align: left; padding: 8px; border: 1px solid #e2e8f0;">Fecha del Servicio:</th><td style="padding: 8px; border: 1px solid #e2e8f0;">' . htmlspecialchars($fecha_inicio) . '</td></tr>
                        <tr><th style="text-align: left; padding: 8px; border: 1px solid #e2e8f0;">Técnico Responsable:</th><td style="padding: 8px; border: 1px solid #e2e8f0;">' . htmlspecialchars($tecnico_seleccionado) . '</td></tr>
                    </table>

                    <div style="background: #f8fafc; border-left: 4px solid #007a58; padding: 12px; border-radius: 4px; font-size: 12.5px; margin: 15px 0;">
                        <strong>Observaciones Técnicas:</strong><br>
                        ' . nl2br(htmlspecialchars($observaciones_gen)) . '
                    </div>

                    <p style="font-size: 12px; color: #64748b; margin-top: 15px;">
                        📌 <em>El documento técnico oficial con firmas y checklist completo se encuentra adjunto a este mensaje en archivo .PDF para su expediente o impresión.</em>
                    </p>
                </div>
                <div style="background: #f8fafc; padding: 14px; text-align: center; font-size: 11px; color: #94a3b8; border-top: 1px solid #e2e8f0;">
                    &copy; ' . date('Y') . ' Comisión Federal de Electricidad &bull; División Bajío TIC<br>
                    Contacto: mantenimientos.tics@outlook.com
                </div>
            </div>
        </div>';

        $pdf_binario = base64_decode($pdf_base64);
        $nombre_archivo_pdf = "Reporte_Mantenimiento_" . preg_replace('/[^a-zA-Z0-9_-]/', '_', $num_serie_ingres) . ".pdf";
        $mail->addStringAttachment($pdf_binario, $nombre_archivo_pdf, 'base64', 'application/pdf');

        $mail->send();
        echo json_encode(['exito' => true, 'mensaje' => "El reporte y su archivo PDF oficial fueron enviados exitosamente a: $email_destino"]);
    } catch (\Throwable $e) {
        $error_detalle = !empty($mail->ErrorInfo) ? $mail->ErrorInfo : $e->getMessage();
        echo json_encode(['exito' => false, 'mensaje' => "Error al enviar el correo: " . $error_detalle]);
    }
    exit();
}

// Conexión a base de datos
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'cfe_mantenimiento';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
$conn->set_charset("utf8");

$es_cfematico = ($tipo_equipo === 'CFEMATICO');
$es_cfeturno  = ($tipo_equipo === 'CFETURNO');

$checklist_dinamico = [];
foreach ($request_data as $key => $value) {
    if (strpos($key, 'chk_item_') === 0) {
        $index = str_replace('chk_item_', '', $key);
        $label = $request_data["chk_label_$index"] ?? 'Acción de mantenimiento';
        $checklist_dinamico[] = [
            'texto' => $label,
            'resultado' => $value
        ];
    }
}

if (empty($checklist_dinamico)) {
    $checklist_dinamico = [
        ['texto' => 'Limpieza Externa del equipo', 'resultado' => 'SI'],
        ['texto' => 'Limpieza externa de Pantalla', 'resultado' => 'SI'],
        ['texto' => 'Limpieza externa de Teclado', 'resultado' => 'SI'],
        ['texto' => 'Verificar conexiones eléctricas en buen estado', 'resultado' => 'SI'],
        ['texto' => 'Verificar que funcione correctamente después del Servicio', 'resultado' => 'SI'],
        ['texto' => 'Antivirus Institucional Actualizado', 'resultado' => 'SI'],
        ['texto' => 'Ejecución de Defrag', 'resultado' => 'SI'],
        ['texto' => 'Equipo dentro del Dominio', 'resultado' => 'SI'],
        ['texto' => 'Sistema Operativo Actualizado (Windows Update)', 'resultado' => 'SI']
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Reporte de Mantenimiento - CFE</title>
    
    <!-- Enlace exclusivo a la hoja de estilos externa -->
    <link rel="stylesheet" href="../CSS/Estilos-generar-reporte.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/Estilos-generar-reporte.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="Estilos-generar-reporte.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-generar-reporte.css?v=<?php echo time(); ?>">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link rel="icon" href="/Mantenimiento_CFE/Img/logo-cfe.png" onerror="this.href='Img/logo-cfe.png'" type="image/png">
</head>
<body class="reporte-body">

    <!-- BARRA SUPERIOR ELEGANTE Y ESPACIOSA -->
    <div class="toolbar-cfe no-print">
        <div class="toolbar-left">
            <a href="Reportes.php" class="btn-toolbar-back">⬅ Volver a Reportes</a>
            <div class="badge-toolbar-tipo">
                <?php echo htmlspecialchars($tipo_equipo); ?>
            </div>
        </div>

        <div class="toolbar-right">
            <button type="button" onclick="abrirModalMail()" class="btn-toolbar-mail">
                📧 Enviar Reporte por Correo
            </button>
            <button type="button" onclick="window.print();" class="btn-toolbar-print">
                💾 Guardar PDF / Imprimir
            </button>
        </div>
    </div>

    <!-- BANNER DE CONFIRMACIÓN -->
    <div id="avisoFlotante" class="no-print"></div>

    <!-- CONTENEDOR DE LA HOJA OFICIAL -->
    <div class="reporte-canvas-container">
        
        <!-- Indicador de desplazamiento que solo se ve en celular -->
        <div class="mobile-swipe-indicator no-print">
            👈 Desliza con el dedo hacia los lados para revisar toda la hoja y firmas 👉
        </div>

        <div class="reporte-paper-sheet" id="hojaReporteOficial">

            <?php if ($es_cfematico): ?>
                <!-- ================= FORMATO OFICIAL: CFEMÁTICOS ================= -->
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 35%; border: none; font-size: 9px; font-weight: bold;">
                            Gobierno de<br><span style="font-size: 12px;">México</span>
                        </td>
                        <td style="width: 30%; border: none; font-size: 14px; font-weight: bold; text-align: center;">
                            CFE
                        </td>
                        <td style="width: 35%; border: none; text-align: right; font-size: 8px; font-weight: bold;">
                            ZONA SALVATIERRA
                        </td>
                    </tr>
                </table>

                <div style="text-align: center; font-size: 9px; font-weight: bold; margin-bottom: 3px; border-bottom: 1px solid #000; padding-bottom: 2px;">
                    Registro de Mantenimiento de Equipo CFEMÁTICOS
                </div>

                <div class="section-header">DATOS DEL CFEMATICO</div>
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 30%;" class="lbl-cell">AGENCIA</td>
                        <td style="width: 25%;" class="lbl-cell">NUMERO EQUIPO</td>
                        <td style="width: 25%;" class="lbl-cell">NUMERO DE SERIE</td>
                        <td style="width: 20%;" class="lbl-cell">NUMERO DE INVENTARIO</td>
                    </tr>
                    <tr>
                        <td class="val-cell bold"><?php echo htmlspecialchars($region); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($num_equipo_ingres); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($num_serie_ingres); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($num_inventario_ingres); ?></td>
                    </tr>
                </table>

                <div class="section-header">DATOS DEL SERVICIO</div>
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 8%;" class="lbl-cell">No.</td>
                        <td style="width: 32%;" class="lbl-cell">FECHA</td>
                        <td style="width: 20%;" class="lbl-cell">HORA INICIO</td>
                        <td style="width: 20%;" class="lbl-cell">HORA TÉRMINO</td>
                        <td style="width: 20%;" class="lbl-cell">TIPO DE SERVICIO</td>
                    </tr>
                    <tr>
                        <td class="text-center">1</td>
                        <td class="val-cell"><?php echo htmlspecialchars($fecha_inicio); ?></td>
                        <td class="val-cell"><?php echo htmlspecialchars($hora_inicio); ?></td>
                        <td class="val-cell"><?php echo htmlspecialchars($hora_termino); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($tipo_mant); ?></td>
                    </tr>
                </table>

                <!-- MANTENIMIENTO Y PRUEBAS -->
                <table class="tbl-reporte tbl-dual-stack">
                    <tr>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <table class="tbl-reporte" style="margin-bottom: 0;">
                                <tr><td style="background: #f2f2f2; font-weight: bold; text-align: center; font-size: 8px;">MANTENIMIENTO</td></tr>
                                <tr>
                                    <td style="vertical-align: top; padding: 4px;">
                                        <div style="font-size: 7.5px; line-height: 1.4;">
                                            ☑ MANTENIMIENTO DE GABINETE<br>
                                            ☑ ORGANIZACION Y ESTADO DEL CABLEADO<br>
                                            ☑ MANTENIMIENTO A PC<br>
                                            ☑ MANTENIMIENTO A MONITOR<br>
                                            ☑ MANTENIMIENTO A ESCANER<br>
                                            ☑ MANTENIMIENTO A IMPRESORA<br>
                                            ☑ MANTENIMIENTO A TARJETA DE INTERFAZ<br>
                                            ☑ MANTENIMIENTO A TONELEROS<br>
                                            ☑ MANTENIMIENTO A DISPENSADOR DE BILLETES<br>
                                            ☑ MANTENIMIENTO A ACEPTADOR DE BILLETES<br>
                                            ☑ MANTENIMIENTO A ACEPTADOR DE MONEDAS<br>
                                            ☑ REVISION DE UPS<br>
                                            &nbsp;&nbsp;&nbsp;&nbsp;Voltaje de Entrada NT: _______ NF: _______ TF: _______<br>
                                            &nbsp;&nbsp;&nbsp;&nbsp;Voltaje de Salida NT: _______ NF: _______ TF: _______<br>
                                            ☑ VERSIÓN INSTALADA: ___________________<br>
                                            ☑ ANTIVIRUS CORPORATIVO<br>
                                            ☑ VERIFICAR FECHA Y HORA CORRECTA
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <table class="tbl-reporte" style="margin-bottom: 0;">
                                <tr><td style="background: #f2f2f2; font-weight: bold; text-align: center; font-size: 8px;">PRUEBAS</td></tr>
                                <tr>
                                    <td style="vertical-align: top; padding: 4px;">
                                        <div style="font-size: 7.5px; line-height: 1.5; margin-bottom: 8px;">
                                            ☑ VERIFICAR COMUNICACIÓN CON MONITOREO<br>
                                            ☑ VERIFICAR COMUNICACIÓN CON SICOM<br>
                                            ☑ PRUEBAS DE ACEPTACIÓN DE MONEDAS<br>
                                            ☑ PRUEBAS DE ACEPTACIÓN DE BILLETES<br>
                                            ☑ PRUEBAS DE DISPENSADO DE MONEDAS<br>
                                            ☑ PRUEBAS DE DISPENSADO DE BILLETES<br>
                                            ☑ LECTURA DE RECIBO<br>
                                            ☑ PRUEBAS DE IMPRESIÓN
                                        </div>
                                        <div class="diagnostico-box">
                                            <span style="font-weight: bold; font-size: 7px;">DIAGNOSTICO DE FALLAS:</span><br>
                                            <span style="font-size: 7px;"><?php echo htmlspecialchars($diagnostico_ingres); ?></span>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <!-- MATERIALES Y COMPONENTES -->
                <table class="tbl-reporte tbl-dual-stack">
                    <tr>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <table class="tbl-reporte" style="margin-bottom: 0; height: 100%;">
                                <tr><td colspan="2" class="section-header">MATERIAL UTILIZADO</td></tr>
                                <tr>
                                    <td style="width: 25%; font-size: 7px; height: 22px; vertical-align: top;">Materiales:</td>
                                    <td style="width: 75%;"></td>
                                </tr>
                                <tr>
                                    <td style="font-size: 7px; height: 22px; vertical-align: top;">Herramientas:</td>
                                    <td></td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <div class="table-scroll-wrapper">
                                <table class="tbl-reporte" style="margin-bottom: 0;">
                                    <tr><td colspan="7" class="section-header">REEMPLAZO DE COMPONENTES</td></tr>
                                    <tr>
                                        <td rowspan="2" style="width: 22%; font-size: 7px; text-align: center;" class="lbl-cell">Componente</td>
                                        <td colspan="3" style="width: 39%; text-align: center; font-size: 7px;" class="lbl-cell">Instalado</td>
                                        <td colspan="3" style="width: 39%; text-align: center; font-size: 7px;" class="lbl-cell">Retirado</td>
                                    </tr>
                                    <tr>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Marca</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Modelo</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">No. serie</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Marca</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Modelo</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">No. serie</td>
                                    </tr>
                                    <tr style="height: 12px;"><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                                    <tr style="height: 12px;"><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                                </table>
                            </div>
                        </td>
                    </tr>
                </table>

                <table class="tbl-reporte">
                    <tr>
                        <td class="observaciones-box">
                            <strong>OBSERVACIONES:</strong> <span><?php echo htmlspecialchars($observaciones_gen); ?></span>
                        </td>
                    </tr>
                </table>

                <div style="background: #e8e8e8; border: 1px solid #000; border-bottom: none; text-align: center; font-weight: bold; font-size: 7.5px; padding: 2px; margin-top: 4px;">
                    PARA SER LLENADO POR EL RESPONSABLE DEL CENTRO DE ATENCIÓN
                </div>
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 50%; text-align: center; padding: 3px; font-size: 7.5px;">
                            Se acepta el mantenimiento<br>
                            <strong>SI [ &nbsp;&nbsp;&nbsp;&nbsp; ] &nbsp;&nbsp;&nbsp;&nbsp; NO [ &nbsp;&nbsp;&nbsp;&nbsp; ]</strong>
                        </td>
                        <td style="width: 50%; text-align: center; padding: 3px; font-size: 7.5px;">
                            Calidad del servicio<br>
                            <strong>[ &nbsp; ] Bueno &nbsp;&nbsp;&nbsp;&nbsp; [ &nbsp; ] Regular &nbsp;&nbsp;&nbsp;&nbsp; [ &nbsp; ] Malo</strong>
                        </td>
                    </tr>
                </table>

                <!-- FIRMAS -->
                <table class="tbl-reporte tbl-firmas-stack" style="margin-top: 10px; text-align: center; border: none;">
                    <tr>
                        <td style="width: 50%; border: none; padding: 5px;">
                            <div class="sig-space"></div>
                            <strong>__________________________________________</strong><br>
                            <span style="font-weight: bold; font-size: 7.5px;">Responsable del Mantenimiento</span><br>
                            <span style="font-size: 7px;"><?php echo htmlspecialchars($tecnico_seleccionado); ?></span>
                        </td>
                        <td style="width: 50%; border: none; padding: 5px;">
                            <div class="sig-space"></div>
                            <strong>__________________________________________</strong><br>
                            <span style="font-weight: bold; font-size: 7.5px;">Responsable del centro de Atención<br>y/o Responsable del área</span><br>
                            <span style="font-size: 7px; font-weight: bold;"><?php echo htmlspecialchars($responsable_ingresado); ?></span>
                        </td>
                    </tr>
                </table>

            <?php elseif ($es_cfeturno): ?>
                <!-- ================= FORMATO OFICIAL: CFETURNO ================= -->
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 35%; border: none; font-size: 9px; font-weight: bold;">
                            Gobierno de<br><span style="font-size: 12px;">México</span>
                        </td>
                        <td style="width: 30%; border: none; font-size: 14px; font-weight: bold; text-align: center;">
                            CFE
                        </td>
                        <td style="width: 35%; border: none; text-align: right; font-size: 8px; font-weight: bold;">
                            ZONA SALVATIERRA
                        </td>
                    </tr>
                </table>

                <div style="text-align: center; font-size: 9px; font-weight: bold; margin-bottom: 3px; border-bottom: 1px solid #000; padding-bottom: 2px;">
                    Registro de Mantenimiento de Equipo CFETURNOS
                </div>

                <div class="section-header">DATOS DEL CFETURNO</div>
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 30%;" class="lbl-cell">AGENCIA</td>
                        <td style="width: 25%;" class="lbl-cell">NUMERO EQUIPO</td>
                        <td style="width: 25%;" class="lbl-cell">NUMERO DE SERIE</td>
                        <td style="width: 20%;" class="lbl-cell">NUMERO DE INVENTARIO</td>
                    </tr>
                    <tr>
                        <td class="val-cell bold"><?php echo htmlspecialchars($region); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($num_equipo_ingres); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($num_serie_ingres); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($num_inventario_ingres); ?></td>
                    </tr>
                </table>

                <div class="section-header">DATOS DEL SERVICIO</div>
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 8%;" class="lbl-cell">No.</td>
                        <td style="width: 32%;" class="lbl-cell">FECHA</td>
                        <td style="width: 20%;" class="lbl-cell">HORA INICIO</td>
                        <td style="width: 20%;" class="lbl-cell">HORA TÉRMINO</td>
                        <td style="width: 20%;" class="lbl-cell">TIPO DE SERVICIO</td>
                    </tr>
                    <tr>
                        <td class="text-center">1</td>
                        <td class="val-cell"><?php echo htmlspecialchars($fecha_inicio); ?></td>
                        <td class="val-cell"><?php echo htmlspecialchars($hora_inicio); ?></td>
                        <td class="val-cell"><?php echo htmlspecialchars($hora_termino); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($tipo_mant); ?></td>
                    </tr>
                </table>

                <!-- MANTENIMIENTO Y PRUEBAS -->
                <table class="tbl-reporte tbl-dual-stack">
                    <tr>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <table class="tbl-reporte" style="margin-bottom: 0;">
                                <tr><td style="background: #f2f2f2; font-weight: bold; text-align: center; font-size: 8px;">MANTENIMIENTO</td></tr>
                                <tr>
                                    <td style="vertical-align: top; padding: 4px;">
                                        <div style="font-size: 7.5px; line-height: 1.4;">
                                            ☑ MANTENIMIENTO CFETURNO SERVIDOR<br>
                                            ☑ SCANDISK DISCO DURO<br>
                                            ☑ BORRADO DE ARCHIVOS TEMPORALES DE WINDOWS<br>
                                            ☑ DESFRAGMETACION DE DISCO DURO<br>
                                            ☑ ACTUALIZACION DE ANTIVIRUS CORPORATIVO<br>
                                            ☑ LIMPIEZA EXTERNA A PANTALLA LCD / DISPLAY<br>
                                            ☑ LIMPIEZA PEDESTAL<br>
                                            ☑ MANTENIMIENTO SERVIDOR MONIVENT<br>
                                            ☑ MANTENIMIENTO IMPRESORA<br>
                                            ☑ VERIFICAR / INSTALAR LA ULTIMA VERSION LIBERADA DE CFETURNO SERVIDOR
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <table class="tbl-reporte" style="margin-bottom: 0;">
                                <tr><td style="background: #f2f2f2; font-weight: bold; text-align: center; font-size: 8px;">PRUEBAS</td></tr>
                                <tr>
                                    <td style="vertical-align: top; padding: 4px;">
                                        <div style="font-size: 7.5px; line-height: 1.5; margin-bottom: 8px;">
                                            ☑ VERIFICAR / INSTALAR LA ULTIMA VERSION LIBERADA DE CFETURNO CLIENTE - MONIVENT<br>
                                            ☑ VERIFICAR CONFIGURACION DE AGENTE DE CFETURNO
                                        </div>
                                        <div class="diagnostico-box">
                                            <span style="font-weight: bold; font-size: 7px;">DIAGNOSTICO DE FALLAS:</span><br>
                                            <span style="font-size: 7px;"><?php echo htmlspecialchars($diagnostico_ingres); ?></span>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <!-- MATERIALES Y COMPONENTES -->
                <table class="tbl-reporte tbl-dual-stack">
                    <tr>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <table class="tbl-reporte" style="margin-bottom: 0; height: 100%;">
                                <tr><td colspan="2" class="section-header">MATERIAL UTILIZADO</td></tr>
                                <tr>
                                    <td style="width: 25%; font-size: 7px; height: 22px; vertical-align: top;">Materiales:</td>
                                    <td style="width: 75%;"></td>
                                </tr>
                                <tr>
                                    <td style="font-size: 7px; height: 22px; vertical-align: top;">Herramientas:</td>
                                    <td></td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 50%; vertical-align: top; padding: 0; border: none;">
                            <div class="table-scroll-wrapper">
                                <table class="tbl-reporte" style="margin-bottom: 0;">
                                    <tr><td colspan="7" class="section-header">REEMPLAZO DE COMPONENTES</td></tr>
                                    <tr>
                                        <td rowspan="2" style="width: 22%; font-size: 7px; text-align: center;" class="lbl-cell">Componente</td>
                                        <td colspan="3" style="width: 39%; text-align: center; font-size: 7px;" class="lbl-cell">Instalado</td>
                                        <td colspan="3" style="width: 39%; text-align: center; font-size: 7px;" class="lbl-cell">Retirado</td>
                                    </tr>
                                    <tr>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Marca</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Modelo</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">No. serie</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Marca</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">Modelo</td>
                                        <td style="font-size: 6px; text-align: center;" class="lbl-cell">No. serie</td>
                                    </tr>
                                    <tr style="height: 12px;"><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                                    <tr style="height: 12px;"><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                                </table>
                            </div>
                        </td>
                    </tr>
                </table>

                <table class="tbl-reporte">
                    <tr>
                        <td class="observaciones-box">
                            <strong>OBSERVACIONES:</strong> <span><?php echo htmlspecialchars($observaciones_gen); ?></span>
                        </td>
                    </tr>
                </table>

                <div style="background: #e8e8e8; border: 1px solid #000; border-bottom: none; text-align: center; font-weight: bold; font-size: 7.5px; padding: 2px; margin-top: 4px;">
                    PARA SER LLENADO POR EL RESPONSABLE DEL CENTRO DE ATENCIÓN
                </div>
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 50%; text-align: center; padding: 3px; font-size: 7.5px;">
                            Se acepta el mantenimiento<br>
                            <strong>SI [ &nbsp;&nbsp;&nbsp;&nbsp; ] &nbsp;&nbsp;&nbsp;&nbsp; NO [ &nbsp;&nbsp;&nbsp;&nbsp; ]</strong>
                        </td>
                        <td style="width: 50%; text-align: center; padding: 3px; font-size: 7.5px;">
                            Calidad del servicio<br>
                            <strong>[ &nbsp; ] Bueno &nbsp;&nbsp;&nbsp;&nbsp; [ &nbsp; ] Regular &nbsp;&nbsp;&nbsp;&nbsp; [ &nbsp; ] Malo</strong>
                        </td>
                    </tr>
                </table>

                <!-- FIRMAS -->
                <table class="tbl-reporte tbl-firmas-stack" style="margin-top: 10px; text-align: center; border: none;">
                    <tr>
                        <td style="width: 50%; border: none; padding: 5px;">
                            <div class="sig-space"></div>
                            <strong>__________________________________________</strong><br>
                            <span style="font-weight: bold; font-size: 7.5px;">Responsable del Mantenimiento</span><br>
                            <span style="font-size: 7px;"><?php echo htmlspecialchars($tecnico_seleccionado); ?></span>
                        </td>
                        <td style="width: 50%; border: none; padding: 5px;">
                            <div class="sig-space"></div>
                            <strong>__________________________________________</strong><br>
                            <span style="font-weight: bold; font-size: 7.5px;">Responsable del centro de Atención<br>y/o Responsable del área / cajero</span><br>
                            <span style="font-size: 7px; font-weight: bold;"><?php echo htmlspecialchars($responsable_ingresado); ?></span>
                        </td>
                    </tr>
                </table>

            <?php else: ?>
                <!-- ================= FORMATO OFICIAL: COMPUTADORAS / LAPTOPS ================= -->
                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 25%; border: none; font-size: 9px; font-weight: bold;">
                            CFE
                        </td>
                        <td style="width: 50%; border: none; text-align: center; font-size: 8px;">
                            Comisión Federal de Electricidad<br>
                            Política Transversal de Calidad de CFE<br>
                            Sistema Integral de Gestión (SIG-CFE)
                        </td>
                        <td style="width: 25%; border: none;"></td>
                    </tr>
                </table>

                <div style="text-align: center; font-weight: bold; font-size: 10px; background: #f0f0f0; padding: 3px; border: 1px solid #000; margin-bottom: 4px;">
                    FORMATO MANTENIMIENTO EQUIPO DE CÓMPUTO
                </div>

                <table class="tbl-reporte">
                    <tr>
                        <td style="width: 25%;" class="lbl-cell">Zona</td>
                        <td style="width: 25%;" class="lbl-cell">Marca</td>
                        <td style="width: 25%;" class="lbl-cell">Fecha</td>
                        <td style="width: 25%;" class="lbl-cell">Folio</td>
                    </tr>
                    <tr>
                        <td class="val-cell bold"><?php echo htmlspecialchars($region); ?></td>
                        <td class="val-cell">HP</td>
                        <td class="val-cell"><?php echo htmlspecialchars($fecha_inicio); ?></td>
                        <td class="val-cell">Consecutivo</td>
                    </tr>
                    <tr>
                        <td class="lbl-cell">Centro de trabajo</td>
                        <td class="lbl-cell">Modelo</td>
                        <td class="lbl-cell">Hora inicio</td>
                        <td class="lbl-cell">Tipo de equipo</td>
                    </tr>
                    <tr>
                        <td class="val-cell bold">SALVATIERRA</td>
                        <td class="val-cell">ProDesk 600 G6 Small Form Factor PC</td>
                        <td class="val-cell"><?php echo htmlspecialchars($hora_inicio); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($tipo_equipo); ?></td>
                    </tr>
                    <tr>
                        <td class="lbl-cell">Nombre del usuario</td>
                        <td class="lbl-cell">Número de serie</td>
                        <td class="lbl-cell">Hora final</td>
                        <td class="lbl-cell">Servicio</td>
                    </tr>
                    <tr>
                        <td class="val-cell bold" style="font-size: 7px;"><?php echo htmlspecialchars($responsable_ingresado); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($num_serie_ingres); ?></td>
                        <td class="val-cell"><?php echo htmlspecialchars($hora_termino); ?></td>
                        <td class="val-cell bold"><?php echo htmlspecialchars($tipo_mant); ?></td>
                    </tr>
                </table>

                <table class="tbl-reporte" style="width: 50%;">
                    <tr>
                        <td class="lbl-cell" style="width: 100%;">Uso que se le da al equipo</td>
                    </tr>
                    <tr>
                        <td class="val-cell" style="height: 14px;">Operativo/Capacitación</td>
                    </tr>
                </table>

                <table class="tbl-reporte">
                    <thead>
                        <tr style="background: #eaeaea;">
                            <th style="width: 84%; text-align: left; font-size: 8px; padding: 4px;">ELEMENTO</th>
                            <th style="width: 8%; font-size: 8px;" class="text-center">SI</th>
                            <th style="width: 8%; font-size: 8px;" class="text-center">NO</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($checklist_dinamico as $item): 
                            $es_si = ($item['resultado'] === 'SI');
                        ?>
                        <tr>
                            <td style="padding: 3px 4px; font-size: 7.5px;"><?php echo htmlspecialchars($item['texto']); ?></td>
                            <td class="text-center bold"><?php echo $es_si ? '✓' : ''; ?></td>
                            <td class="text-center bold"><?php echo !$es_si ? '✓' : ''; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <table class="tbl-reporte">
                    <tr>
                        <td style="background: #f9f9f9; font-weight: bold; font-size: 7.5px; padding: 3px 4px;">OBSERVACIONES GENERALES:</td>
                    </tr>
                    <tr>
                        <td class="observaciones-box">
                            <?php echo htmlspecialchars($observaciones_gen); ?>
                        </td>
                    </tr>
                </table>

                <!-- FIRMAS -->
                <table class="tbl-reporte tbl-firmas-stack" style="margin-top: 15px; text-align: center; border: none;">
                    <tr>
                        <td style="width: 33.33%; border: none; padding: 5px;">
                            <div class="sig-space"></div>
                            <strong>___________________________________</strong><br>
                            <span class="bold" style="font-size: 7.5px;">Realizó Servicio</span><br>
                            <span style="font-size: 7px;"><?php echo htmlspecialchars($tecnico_seleccionado); ?></span>
                        </td>
                        <td style="width: 33.33%; border: none; padding: 5px;">
                            <div class="sig-space"></div>
                            <strong>___________________________________</strong><br>
                            <span class="bold" style="font-size: 7.5px;">Responsable del Equipo</span><br>
                            <span style="font-size: 7px;"><?php echo htmlspecialchars($responsable_ingresado); ?></span>
                        </td>
                        <td style="width: 33.33%; border: none; padding: 5px;">
                            <div class="sig-space"></div>
                            <strong>___________________________________</strong><br>
                            <span class="bold" style="font-size: 7.5px;">Visto Bueno</span><br>
                            <span style="font-size: 7px;"><?php echo htmlspecialchars($tecnico_seleccionado); ?></span>
                        </td>
                    </tr>
                </table>

            <?php endif; ?>

        </div>
    </div>

    <!-- MODAL ELEGANTE PARA ENVIAR CORREO -->
    <div id="modalMailReporte" class="modal-mail-backdrop no-print">
        <div class="modal-mail-window">
            <div class="modal-mail-header">
                <h3>📧 Enviar Reporte Oficial por Correo</h3>
                <button type="button" onclick="cerrarModalMail()" class="btn-close-modal">&times;</button>
            </div>
            
            <form onsubmit="enviarReporteDesdeModal(event)">
                <div class="modal-mail-body">
                    <p style="font-size: 13px; color: #475569; margin: 0 0 10px 0; line-height: 1.5;">
                        Se generará y adjuntará automáticamente el archivo <strong>PDF oficial</strong> con las firmas y el checklist de mantenimiento:
                    </p>

                    <div class="modal-input-group">
                        <label for="inputCorreoModal">Correo Electrónico Destino:</label>
                        <input type="email" id="inputCorreoModal" placeholder="ejemplo@cfe.mx o correo personal" required autofocus>
                    </div>

                    <div class="modal-info-box">
                        Remitente: <strong>Israel Olvera Lopez - CFE Mantenimiento TIC</strong><br>
                        Respuestas dirigidas a: <strong>mantenimientos.tics@outlook.com</strong>
                    </div>
                </div>

                <div class="modal-mail-footer">
                    <button type="button" onclick="cerrarModalMail()" class="btn-modal-cancel">Cancelar</button>
                    <button type="submit" id="btnModalSubmit" class="btn-modal-submit">
                        🚀 Enviar con PDF Adjunto
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- SCRIPT DE ENVÍO -->
    <script>
    function abrirModalMail() {
        document.getElementById('modalMailReporte').style.display = 'flex';
        setTimeout(() => {
            const input = document.getElementById('inputCorreoModal');
            if (input) input.focus();
        }, 100);
    }

    function cerrarModalMail() {
        document.getElementById('modalMailReporte').style.display = 'none';
    }

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') cerrarModalMail();
    });
    document.getElementById('modalMailReporte').addEventListener('click', function(e) {
        if (e.target === this) cerrarModalMail();
    });

    function mostrarAviso(mensaje, tipo = 'info') {
        const barra = document.getElementById('avisoFlotante');
        if (!barra) return;

        barra.style.display = 'block';
        if (tipo === 'success') {
            barra.style.background = '#dcfce7';
            barra.style.color = '#15803d';
            barra.style.border = '1px solid #bbf7d0';
        } else if (tipo === 'error') {
            barra.style.background = '#fee2e2';
            barra.style.color = '#b91c1c';
            barra.style.border = '1px solid #fecaca';
        } else {
            barra.style.background = '#e0f2fe';
            barra.style.color = '#0369a1';
            barra.style.border = '1px solid #bae6fd';
        }
        barra.innerHTML = mensaje;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function enviarReporteDesdeModal(e) {
        e.preventDefault();

        const inputCorreo = document.getElementById('inputCorreoModal');
        const destinatario = inputCorreo ? inputCorreo.value.trim() : '';
        const btnSubmit = document.getElementById('btnModalSubmit');

        if (!destinatario || !destinatario.includes('@')) {
            alert('Por favor escribe un correo electrónico válido.');
            return;
        }

        btnSubmit.disabled = true;
        btnSubmit.textContent = '⏳ Generando PDF...';

        cerrarModalMail();
        mostrarAviso(`⏳ Generando documento PDF oficial y enviándolo a <strong>${destinatario}</strong>... Por favor espera un momento.`, 'info');

        const elemento = document.getElementById('hojaReporteOficial');
        const opt = {
            margin:       [4, 4, 4, 4],
            filename:     'Reporte_Mantenimiento_CFE.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true, logging: false },
            jsPDF:        { unit: 'mm', format: 'letter', orientation: 'portrait' }
        };

        html2pdf().set(opt).from(elemento).outputPdf('datauristring').then(function(pdfDataUri) {
            const base64Data = pdfDataUri.split(',')[1];

            const formData = new FormData();
            formData.append('accion', 'enviar_pdf_ajax');
            formData.append('email_destino', destinatario);
            formData.append('pdf_base64', base64Data);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btnSubmit.disabled = false;
                btnSubmit.textContent = '🚀 Enviar con PDF Adjunto';

                if (data.exito) {
                    mostrarAviso(`✅ ¡Reporte oficial con su archivo PDF adjunto enviado exitosamente a: <strong>${destinatario}</strong>!`, 'success');
                    if (inputCorreo) inputCorreo.value = '';
                } else {
                    mostrarAviso(`❌ Error al enviar: ${data.mensaje}`, 'error');
                }
            })
            .catch(err => {
                console.error(err);
                btnSubmit.disabled = false;
                btnSubmit.textContent = '🚀 Enviar con PDF Adjunto';
                mostrarAviso('❌ Ocurrió un error de conexión al despachar el correo.', 'error');
            });
        }).catch(err => {
            console.error(err);
            btnSubmit.disabled = false;
            btnSubmit.textContent = '🚀 Enviar con PDF Adjunto';
            mostrarAviso('❌ Error al renderizar el documento PDF.', 'error');
        });
    }
    </script>

    <?php 
    if (isset($conn) && $conn) {
        $conn->close();
    }
    ?>

    <!-- Inactividad y Bloqueo (15 min) -->
    <?php 
    $ruta_inactividad = file_exists(__DIR__ . '/../Includes/Inactividad.php') ? __DIR__ . '/../Includes/Inactividad.php' : (file_exists(__DIR__ . '/Includes/Inactividad.php') ? __DIR__ . '/Includes/Inactividad.php' : '');
    if (!empty($ruta_inactividad)) { include_once $ruta_inactividad; }
    ?>

    <!-- Botón de Ayuda y Soporte TIC -->
    <?php 
    $ruta_ayuda = file_exists(__DIR__ . '/../Includes/Ayuda.php') ? __DIR__ . '/../Includes/Ayuda.php' : (file_exists(__DIR__ . '/Includes/Ayuda.php') ? __DIR__ . '/Includes/Ayuda.php' : '');
    if (!empty($ruta_ayuda)) { include_once $ruta_ayuda; }
    ?>
</body>
</html>