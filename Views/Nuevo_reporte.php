<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.html");
    exit();
}
include 'conexion.php';

// Consultar equipos para el menú desplegable
$query_equipos = "SELECT id, marca, modelo, num_serie, tipo_equipo, usuario_asignado, zona, centro_trabajo, uso FROM equipos";
$resultado_equipos = mysqli_query($conexion, $query_equipos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Capturar Mantenimiento - CFE</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 900px; background: #fff; margin: 0 auto; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #007934; text-align: center; border-bottom: 2px solid #007934; padding-bottom: 10px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 12px; }
        select, input[type="text"], input[type="date"], input[type="time"], textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 13px; }
        .row { display: flex; gap: 15px; }
        .col { flex: 1; }
        table.checklist { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table.checklist th, table.checklist td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        table.checklist th { background-color: #f0f0f0; }
        .text-center { text-align: center; }
        .btn-submit { background-color: #007934; color: white; border: none; padding: 12px 20px; font-size: 15px; font-weight: bold; border-radius: 4px; cursor: pointer; width: 100%; margin-top: 20px; }
        .btn-submit:hover { background-color: #005a26; }
    </style>
</head>
<body>

<div class="container">
    <h2>Captura de Mantenimiento de Equipo de Cómputo</h2>
    <form action="Generar_reporte.php" method="POST">
        
        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>Seleccionar Equipo del Catálogo:</label>
                    <select name="id_equipo" required>
                        <option value="">-- Seleccione un equipo ----</option>
                        <?php while($eq = mysqli_fetch_assoc($resultado_equipos)): ?>
                            <option value="<?php echo $eq['id']; ?>">
                                <?php echo $eq['tipo_equipo'] . ' - ' . $eq['marca'] . ' ' . $eq['modelo'] . ' (Serie: ' . $eq['num_serie'] . ')'; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Folio / Consecutivo:</label>
                    <input type="text" name="folio" placeholder="Ej. CFE-TIC-210" required>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>Fecha de Mantenimiento:</label>
                    <input type="date" name="fecha" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Hora Inicio:</label>
                    <input type="time" name="hora_inicio" value="09:00" required>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Hora Final:</label>
                    <input type="time" name="hora_final" value="10:00" required>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>Tipo de Servicio:</label>
                    <select name="tipo_servicio">
                        <option value="Preventivo">Preventivo</option>
                        <option value="Correctivo">Correctivo</option>
                    </select>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Técnico que realiza:</label>
                    <input type="text" name="tecnico" value="<?php echo $_SESSION['nombre_usuario'] ?? 'ISRAEL OLVERA LOPEZ'; ?>" required>
                </div>
            </div>
        </div>

        <h3>Checklist de Verificación</h3>
        <table class="checklist">
            <thead>
                <tr>
                    <th>Elemento a revisar</th>
                    <th class="text-center" style="width: 80px;">SI</th>
                    <th class="text-center" style="width: 80px;">NO</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $items = [
                    'chk_limpieza_externa' => 'Limpieza Externa del equipo',
                    'chk_pantalla'         => 'Limpieza externa de Pantalla',
                    'chk_teclado'          => 'Limpieza externa de Teclado',
                    'chk_electricas'       => 'Verificar conexiones eléctricas en buen estado',
                    'chk_funcionamiento'   => 'Verificar que funcione correctamente después del Servicio',
                    'chk_antivirus'        => 'Antivirus Institucional Actualizado',
                    'chk_defrag'           => 'Ejecución de Defrag',
                    'chk_dominio'          => 'Equipo dentro del Dominio',
                    'chk_windows'          => 'Sistema Operativo Actualizado (Windows Update)'
                ];
                foreach($items as $name => $label): ?>
                <tr>
                    <td><?php echo $label; ?></td>
                    <td class="text-center"><input type="radio" name="<?php echo $name; ?>" value="SI" checked></td>
                    <td class="text-center"><input type="radio" name="<?php echo $name; ?>" value="NO"></td>
                    <td><input type="text" name="obs_<?php echo $name; ?>" placeholder="Notas..."></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <button type="submit" class="btn-submit">Generar Formato Oficial y Descargar PDF</button>
    </form>
</div>
<!-- Inactividad y Bloqueo (15 min) -->
    <?php include_once "../Includes/Inactividad.php"; ?>

    <!-- Boton de Ayuda y Soporte TIC -->
    <?php include_once "../Includes/Ayuda.php"; ?>
</body>
</html>
