<form action="guardar_mantenimiento.php" method="POST">
    <!-- Selección del equipo registrado -->
    <label>Equipo:</label>
    <select name="id_equipo">
        <!-- Aquí haces un SELECT de tu tabla equipos -->
        <option value="1">HP ProDesk 600 G6 (MXL789117)</option>
    </select>

    <!-- Checklist de mantenimiento -->
    <label><input type="checkbox" name="chk_limpieza_externa" value="SI"> Limpieza Externa del equipo</label>
    <label><input type="checkbox" name="chk_pantalla" value="SI"> Limpieza externa de Pantalla</label>
    <label><input type="checkbox" name="chk_teclado" value="SI"> Limpieza externa de Teclado</label>
    <!-- Agregas los demás campos necesarios -->

    <button type="submit">Guardar y Generar Formato</button>
</form>