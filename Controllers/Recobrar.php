<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - CFE</title>
    <link rel="stylesheet" href="/Mantenimiento_CFE/CSS/Estilos.css">
    <link rel="icon" href="assets/img/favicon_cfe.png" type="image/x-icon">
</head>
<body class="recovery-body">
    <div class="login-container">
        <section class="login-form-section" style="width: 100%; max-width: 500px; margin: auto;">
            <div class="form-card">
                <div class="form-header">
                    <h2>Módulo de Recuperación</h2>
                    <p>Restablecimiento de acceso autorizado por Administrador</p>
                </div>

                <form class="login-form" action="update_password.php" method="POST">
                    <div class="form-group">
                        <label for="admin_erp">ERP Administrador</label>
                        <div class="input-icon-wrapper">
                            <span class="icon">🛡️</span>
                            <input type="text" id="admin_erp" name="admin_erp" placeholder="ADMIN" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="admin_pass">Contraseña de Administrador</label>
                        <div class="input-icon-wrapper">
                            <span class="icon">🔒</span>
                            <input type="password" id="admin_pass" name="admin_pass" placeholder="••••••••" required>
                            <span class="toggle-password" data-target="admin_pass" style="cursor: pointer; padding: 0 10px;">👁️</span>
                        </div>
                    </div>

                    <hr style="border: 0; border-top: 1px solid #ddd; margin: 20px 0;">

                    <div class="form-group">
                        <label for="target_erp">ERP del Usuario a Modificar</label>
                        <div class="input-icon-wrapper">
                            <span class="icon">👤</span>
                            <input type="text" id="target_erp" name="target_erp" placeholder="Ej. 9NXGB" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="new_pass">Nueva Contraseña</label>
                        <div class="input-icon-wrapper">
                            <span class="icon">🔑</span>
                            <input type="password" id="new_pass" name="new_pass" placeholder="Nueva contraseña" required>
                            <span class="toggle-password" data-target="new_pass" style="cursor: pointer; padding: 0 10px;">👁️</span>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" style="background-color: #005a41; margin-top: 10px;">
                        Actualizar Credenciales
                    </button>
                    
                    <div style="text-align: center; margin-top: 15px;">
                    <a href="/Mantenimiento_CFE/Index.php" style="color: #666; text-decoration: none; font-size: 14px;">← Volver al inicio de sesión</a>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <!-- Script para habilitar el botón del ojito en ambos campos de contraseña -->
    <script>
        document.querySelectorAll('.toggle-password').forEach(item => {
            item.addEventListener('click', function () {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);
                
                if (passwordInput) {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    this.style.opacity = type === 'text' ? '1' : '0.6';
                }
            });
        });
    </script>
</body>
</html>