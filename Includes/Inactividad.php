<!-- Modal y Temporizador Institucional de Inactividad CFE (15 Minutos) -->
<div id="modalInactividadCFE" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.65); backdrop-filter:blur(4px); z-index:99999; justify-content:center; align-items:center;">
    <div style="background:#ffffff; border-radius:16px; width:90%; max-width:420px; padding:25px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.3); border-top:5px solid #eab308; font-family:'Segoe UI', sans-serif;">
        <div style="font-size:42px; margin-bottom:10px;">⏳</div>
        <h3 style="color:#0f172a; margin-bottom:8px; font-size:20px;">¿Sigues trabajando?</h3>
        <p style="color:#64748b; font-size:13.5px; line-height:1.5; margin-bottom:15px;">
            Por seguridad institucional de CFE, tu sesión se cerrará en <strong id="segundosRestantesInactividad" style="color:#dc2626; font-size:16px;">60</strong> segundos por inactividad.
        </p>
        <button id="btnMantenerSesion" style="background:#007a58; color:#ffffff; border:none; padding:12px 24px; border-radius:8px; font-weight:600; cursor:pointer; font-size:14px; width:100%; transition:background 0.2s;">
            ✓ Continuar trabajando
        </button>
    </div>
</div>

<script type="text/javascript">
// =========================================================================
// CANDADO UNIVERSAL INSTITUCIONAL CFE: BLOQUEA RETROCESO EN TODAS LAS VISTAS
// =========================================================================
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

// Temporizador de Inactividad (15 Minutos)
(function() {
    // 15 minutos = 900 segundos. El aviso sale al minuto 14 (840 seg)
    const TIEMPO_LIMITE_SEG = 900; 
    const TIEMPO_AVISO_SEG  = 840; 
    
    let tiempoInactivo = 0;
    let intervaloTimer = null;
    let modal = document.getElementById("modalInactividadCFE");
    let txtSegundos = document.getElementById("segundosRestantesInactividad");
    let btnContinuar = document.getElementById("btnMantenerSesion");

    function resetearInactividad() {
        tiempoInactivo = 0;
        if (modal) modal.style.display = "none";
    }

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(evento => {
        window.addEventListener(evento, resetearInactividad, { passive: true });
    });

    if (btnContinuar) {
        btnContinuar.addEventListener("click", resetearInactividad);
    }

    intervaloTimer = setInterval(() => {
        tiempoInactivo++;

        // A los 14 minutos exactos: muestra la advertencia de 60 segundos
        if (tiempoInactivo >= TIEMPO_AVISO_SEG && tiempoInactivo < TIEMPO_LIMITE_SEG) {
            if (modal) {
                modal.style.display = "flex";
                if (txtSegundos) {
                    txtSegundos.textContent = (TIEMPO_LIMITE_SEG - tiempoInactivo);
                }
            }
        }

        // A los 15 minutos: Bloquea y manda a Index.php
        if (tiempoInactivo >= TIEMPO_LIMITE_SEG) {
            clearInterval(intervaloTimer);
            window.location.href = "../Index.php?bloqueado=1";
        }
    }, 1000);
})();
</script>