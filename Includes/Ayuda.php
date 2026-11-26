<!-- ==========================================================
     BOTÓN FLOTANTE Y CENTRO DE AYUDA CFE - DIVISIÓN BAJÍO TIC
     Archivo: Includes/Ayuda.php
     Estilos separados en CSS/Estilos-ayuda.css
     100% Responsivo para PC, Tablets y Smartphones
     ========================================================== -->

<!-- Enlace externo a la hoja de estilos con parámetro anti-caché y compatibilidad multi-ruta -->
<link rel="stylesheet" href="CSS/Estilos-ayuda.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="Estilos-ayuda.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="estilos-ayuda.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="../CSS/Estilos-ayuda.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos-ayuda.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="assets/css/Estilos-ayuda.css?v=<?php echo time(); ?>">

<!-- 1. Botón Flotante (Esquina inferior derecha) -->
<button type="button" id="btnFabAyudaCFE" class="cfe-fab-ayuda" onclick="abrirModalAyudaCFE()" title="Centro de Ayuda y Guía del Sistema">
    <span class="fab-icon">❓</span>
    <span class="fab-text">Ayuda TIC</span>
</button>

<!-- 2. Ventana Modal de Ayuda Interactivo -->
<div id="modalAyudaCFE" class="cfe-modal-overlay-ayuda" style="display:none;" onclick="cerrarAyudaPorFondo(event)">
    <div class="cfe-modal-box-ayuda" onclick="event.stopPropagation()">
        
        <!-- Encabezado de la Modal -->
        <div class="ayuda-header">
            <div class="ayuda-header-title">
                <span class="ayuda-header-icon">💡</span>
                <div>
                    <h3>Centro de Ayuda y Soporte</h3>
                    <small>Sistema de Mantenimientos Preventivos &bull; CFE División Bajío</small>
                </div>
            </div>
            <button type="button" class="btn-cerrar-ayuda" onclick="cerrarModalAyudaCFE()" title="Cerrar ventana">&times;</button>
        </div>

        <!-- Pestañas de Navegación -->
        <div class="ayuda-nav-tabs">
            <button type="button" class="tab-btn-ayuda active" onclick="cambiarTabAyudaCFE('tab-modulos', this)">
                📘 Guía del Sistema
            </button>
            <button type="button" class="tab-btn-ayuda" onclick="cambiarTabAyudaCFE('tab-faq', this)">
                ❓ Preguntas Frecuentes
            </button>
            <button type="button" class="tab-btn-ayuda" onclick="cambiarTabAyudaCFE('tab-contacto', this)">
                📞 Contacto TIC
            </button>
        </div>

        <!-- Cuerpo del Centro de Ayuda -->
        <div class="ayuda-modal-body">
            
            <!-- PESTAÑA 1: GUÍA DE MÓDULOS -->
            <div id="tab-modulos" class="tab-pane-ayuda" style="display:block;">
                <div class="guia-card">
                    <h4>🏠 Inicio (Panel Principal)</h4>
                    <p>Muestra las métricas operativas al día: equipos dados de alta, mantenimientos programados para hoy, pendientes y retrasados. Incluye buscador rápido por número de serie.</p>
                </div>
                
                <div class="guia-card">
                    <h4>💻 Catálogo de Equipos</h4>
                    <p>Padrón consolidado de equipos de cómputo, impresoras, terminales portátiles y CFEmáticos. Permite dar de alta nuevos equipos y exportar los listados a formato Excel (.CSV).</p>
                </div>

                <div class="guia-card">
                    <h4>🛠️ Mantenimientos Preventivos</h4>
                    <p>Asistente interactivo en 3 pasos para programar servicios: selección de equipo, verificación técnica y asignación de fecha con envío de confirmación por correo electrónico.</p>
                </div>

                <div class="guia-card">
                    <h4>📅 Calendario Operativo</h4>
                    <p>Agenda mensual visual con código de colores según el estado del servicio: <strong style="color:#007a58;">Verde (Completado)</strong>, <strong style="color:#2563eb;">Azul (Programado)</strong>, <strong style="color:#d97706;">Amarillo (Pendiente)</strong> y <strong style="color:#dc2626;">Rojo (Vencido)</strong>.</p>
                </div>

                <div class="guia-card">
                    <h4>📊 Reportes Técnicos</h4>
                    <p>Generación de formatos oficiales de revisión con checklist, opciones para imprimir, descargar en PDF y remitir la documentación técnica por correo al custodio.</p>
                </div>
            </div>

            <!-- PESTAÑA 2: PREGUNTAS FRECUENTES -->
            <div id="tab-faq" class="tab-pane-ayuda" style="display:none;">
                <div class="faq-card">
                    <h5>¿Por qué mi sesión se bloqueó automáticamente?</h5>
                    <p>Por políticas de ciberseguridad institucional de CFE, el sistema se bloquea tras <strong>15 minutos sin interacción</strong>. Se te mostrará un aviso 1 minuto antes permitiéndote continuar activo con un solo clic.</p>
                </div>

                <div class="faq-card">
                    <h5>¿Cómo guardo o imprimo un reporte en formato PDF?</h5>
                    <p>En el módulo de <strong>Reportes</strong>, genera la ficha técnica del mantenimiento y pulsa el botón superior <strong>🖨️ Imprimir / Guardar PDF</strong>. En la ventana de tu navegador, elige "Guardar como PDF".</p>
                </div>

                <div class="faq-card">
                    <h5>¿Cómo enviar un reporte por correo electrónico?</h5>
                    <p>Al visualizar el reporte técnico, haz clic en <strong>📧 Enviar por Correo</strong>. El sistema enviará automáticamente la notificación con el formato oficial adjunto mediante PHPMailer.</p>
                </div>

                <div class="faq-card">
                    <h5>¿Qué debo hacer si un mantenimiento aparece como "Vencido"?</h5>
                    <p>Significa que la fecha programada ya pasó y no se ha marcado como completado. Debes ingresar al módulo de <em>Mantenimientos</em> o <em>Calendario</em> y actualizar el estatus una vez realizado el servicio.</p>
                </div>

                <div class="faq-card">
                    <h5>¿Cuál es la diferencia entre Mantenimiento Preventivo y Correctivo?</h5>
                    <p>El <em>Mantenimiento Preventivo</em> corresponde a la limpieza física, soplado, antivirus y revisión periódica programada. El <em>Mantenimiento Correctivo</em> se selecciona cuando el equipo presenta una falla operativa inmediata o requiere sustitución de componentes.</p>
                </div>
            </div>

            <!-- PESTAÑA 3: CONTACTO Y MESA DE AYUDA TIC -->
            <div id="tab-contacto" class="tab-pane-ayuda" style="display:none;">
                <div class="contacto-box">
                    <div class="contacto-icon-header">🏢</div>
                    <h4 class="contacto-titulo">Departamento de TIC &bull; CFE Zona Salvatierra</h4>
                    <p class="contacto-subtitulo">División Bajío &bull; Soporte técnico a sistemas institucionales y equipos de cómputo</p>
                    
                    <div class="contacto-datos">
                        <!-- Extensiones Telefónicas del Personal de Soporte -->
                        <div class="dato-seccion-titulo">
                            <span>☎️</span>
                            <strong>Personal Técnico y Extensiones Telefónicas:</strong>
                        </div>

                        <div class="personal-ext-grid">
                            <!-- Ing. Israel Olvera López -->
                            <div class="personal-card">
                                <div class="personal-info">
                                    <span class="personal-rol">INGENIERO</span>
                                    <span class="personal-nombre">ISRAEL OLVERA LÓPEZ</span>
                                </div>
                                <span class="ext-badge">EXT: 15801</span>
                            </div>

                            <!-- Técnico Eliezer Juárez Pérez -->
                            <div class="personal-card">
                                <div class="personal-info">
                                    <span class="personal-rol">TÉCNICO</span>
                                    <span class="personal-nombre">ELIEZER JUÁREZ PÉREZ</span>
                                </div>
                                <span class="ext-badge">EXT: 15803</span>
                            </div>

                            <!-- Ing. Juan Carlos Rangel Paradón -->
                            <div class="personal-card">
                                <div class="personal-info">
                                    <span class="personal-rol">INGENIERO</span>
                                    <span class="personal-nombre">JUAN CARLOS RANGEL PARADÓN</span>
                                </div>
                                <span class="ext-badge">EXT: 15710</span>
                            </div>
                        </div>

                        <!-- Correo Electrónico Institucional de Soporte -->
                        <div class="dato-row">
                            <span class="dato-icon">📧</span>
                            <div class="dato-content">
                                <strong>Correo Institucional de Soporte:</strong>
                                <a href="mailto:mantenimientos.tics@outlook.es" class="dato-link">mantenimientos.tics@outlook.es</a>
                            </div>
                        </div>

                        <!-- Horario de Soporte -->
                        <div class="dato-row">
                            <span class="dato-icon">🕒</span>
                            <div class="dato-content">
                                <strong>Horario de Atención:</strong>
                                <span>Lunes a Viernes de 8:00 am a 3:30 pm (08:00 a 15:30 hrs)</span>
                            </div>
                        </div>

                        <!-- Ubicación Física -->
                        <div class="dato-row">
                            <span class="dato-icon">📍</span>
                            <div class="dato-content">
                                <strong>Ubicación de Oficinas:</strong>
                                <span>Antigua carret. Salv-Aqm KM.2 Colonia Molino de Avila c.p. 38900 Salvatierra GTO</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Pie de la Modal -->
        <div class="ayuda-modal-footer">
            <span class="ayuda-footer-credito">CFE &bull; División Bajío &bull; Tecnologías de la Información</span>
            <button type="button" class="btn-entendido-ayuda" onclick="cerrarModalAyudaCFE()">Entendido</button>
        </div>

    </div>
</div>

<!-- ==========================================================
     SCRIPTS DE CONTROL DE LA MODAL DE AYUDA
     ========================================================== -->
<script>
function abrirModalAyudaCFE() {
    const modal = document.getElementById('modalAyudaCFE');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function cerrarModalAyudaCFE() {
    const modal = document.getElementById('modalAyudaCFE');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function cerrarAyudaPorFondo(event) {
    if (event.target.id === 'modalAyudaCFE') {
        cerrarModalAyudaCFE();
    }
}

function cambiarTabAyudaCFE(tabId, boton) {
    document.querySelectorAll('.tab-pane-ayuda').forEach(panel => panel.style.display = 'none');
    document.querySelectorAll('.tab-btn-ayuda').forEach(btn => btn.classList.remove('active'));

    const tabActivo = document.getElementById(tabId);
    if (tabActivo) tabActivo.style.display = 'block';
    if (boton) boton.classList.add('active');
}

// Permitir cerrar con la tecla Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModalAyudaCFE();
    }
});
</script>