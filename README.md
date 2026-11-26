# Sistema Web para la Gestión de Mantenimientos Preventivos y Correctivos en CFE División Bajío – Zona Salvatierra

Proyecto de Residencia Profesional desarrollado para la Comisión Federal de Electricidad (CFE) División Bajío – Zona Salvatierra, por parte de estudiante de Ingeniería en Tecnologías de la Información y Comunicaciones del Instituto Tecnológico Superior de Salvatierra (ITESS).

El propósito principal del proyecto fue sustituir el control que se llevaba en hojas de Excel por una plataforma web centralizada para administrar el mantenimiento de más de 340 equipos institucionales (computadoras, laptops, terminales portátiles de campo, CFEMáticos y CFETurnos) distribuidos en Salvatierra y sus agencias (Valle de Santiago, Yuriria, Moroleón, Acámbaro y Jaral del Progreso).

¿Qué hace el sistema?
Control de inventario: Administra los 340 equipos registrados, con filtros rápidos por número de serie, marca o responsable, y exportación a Excel.
Programación de mantenimientos: Permite agendar citas para mantenimiento preventivo o correctivo y notifica por correo institucional al usuario responsable.
Calendario y alertas: Monitorea las fechas de atención mediante un calendario mensual interactivo y alerta sobre mantenimientos pendientes o vencidos.
Checklists técnicos en campo: Cuenta con formatos de revisión adaptados para computadoras de oficina y para terminales portátiles de lectura.
Cierre automático de servicio: Al llenar el checklist, el sistema cambia automáticamente el estado a "Completado" en la base de datos y guarda la bitácora técnica.
Reportes en PDF con firma: Genera el acta oficial de mantenimiento lista para imprimir o enviar por correo electrónico.
Respaldo de base de datos: Incluye un botón en la configuración para descargar una copia completa de la base de datos en formato .sql en cualquier momento.
---

## 📌 Tabla de Contenidos
1. [Descripción General](#-descripción-general)
2. [Características Principales](#-características-principales)
3. [Estructura del Proyecto](#-estructura-del-proyecto)
4. [Módulos del Sistema](#-módulos-del-sistema)
5. [Tecnologías Utilizadas](#-tecnologías-utilizadas)
6. [Requisitos del Sistema](#-requisitos-del-sistema)
7. [Guía de Instalación](#-guía-de-instalación)
8. [Estructura de Base de Datos](#-estructura-de-base-de-datos)
9. [Roles y Usuarios del Sistema](#-roles-y-usuarios-del-sistema)
10. [Créditos Institucionales](#-créditos-institucionales)

---

## 🏢 Descripción General
La Zona Salvatierra de CFE administra cientos de dispositivos tecnológicos distribuidos en diversas agencias y centros de trabajo (Salvatierra, Valle de Santiago, Yuriria, Moroleón y Jaral del Progreso). Con el fin de sustituir los registros dispersos en hojas de cálculo y optimizar los tiempos de atención, se diseñó esta solución centralizada que garantiza:
- Trazabilidad completa de las fechas de atención programadas vs. realizadas.
- Control del ciclo de vida del equipo según su clasificación institucional.
- Registro estandarizado de protocolos de mantenimiento físico y lógico.
- Generación de evidencia documental formal para auditorías de calidad de la CFE.

---

## ✨ Características Principales
- **Dashboard Gerencial:** Métricas en tiempo real de mantenimientos completados, programados, pendientes y vencidos; gráfico de distribución por tipo de equipo y lista interactiva de atención.
- **Inventario Tecnológico Integral:** Catálogo detallado de 340 equipos institucionales (Computadoras de Escritorio, Laptops, Terminales Portátiles de Lectura y Facturación, CFEMáticos y CFETurnos) con filtros por agencia, tipo y número de serie.
- **Programación de Mantenimiento:** Módulo simplificado para calendarizar servicios preventivos o correctivos y enviar notificaciones automáticas por correo electrónico al personal responsable vía PHPMailer.
- **Calendario Operativo Dinámico:** Vista mensual con codificación de colores institucional (verde, amarillo, rojo) que permite consultar fechas programadas y abrir directamente el checklist de servicio con un clic.
- **Registro de Checklist y Conclusión de Servicio:** Formularios adaptativos según el tipo de equipo (computadoras o tabletas/TPs) que al completarse actualizan el estado a `Completado`, registran la fecha de ejecución y almacenan la bitácora técnica.
- **Generación de Reportes PDF:** Emisión de actas oficiales de servicio con encabezados institucionales CFE, firmas digitales de técnico y usuario responsable, con opción de descarga y envío por correo.
- **Módulo de Configuración y Respaldo:** Ajuste de parámetros del sistema y botón de descarga de respaldo de la base de datos completa en formato `.sql` con un solo clic.

---

## 📂 Estructura del Proyecto

```text
Mantenimiento_CFE/
├── Config/
│   ├── Conexion.php            # Parámetros y enlace centralizado MySQLi/PDO
│   └── Seguridad.php           # Control de sesión y protección RBAC
├── Controllers/
│   ├── Backup_db.php           # Generador y exportador de respaldos SQL
│   ├── LoginController.php     # Autenticación segura con hash Bcrypt
│   ├── LogoutController.php    # Finalización limpia de sesión
│   └── Notificaciones.php      # Endpoints para recordatorios de servicio
├── CSS/
│   ├── Calendario.css          # Estilos del módulo de calendario
│   ├── Configuracion.css       # Estilos de ajustes y respaldos
│   ├── Equipos.css             # Estilos de catálogo y tablas de inventario
│   ├── General.css             # Variables globales y tipografía institucional
│   ├── Inicio.css              # Estilos del Dashboard principal y KPIs
│   ├── Login.css               # Estilos responsivos de la pantalla de acceso
│   ├── Mantenimiento.css       # Formulario por pasos de programación
│   └── Reportes.css            # Estilos de checklists y actas técnicas
├── Docs/                       # Programas anuales oficiales de mantenimiento
├── Img/                        # Logotipos oficiales CFE y recursos visuales
├── Includes/
│   ├── Ayuda.php               # Modal institucional con preguntas frecuentes
│   ├── Header.php              # Cabecera compartida con perfil de usuario
│   └── Sidebar.php             # Barra de navegación lateral
├── PHPMailer/                  # Librería para despacho de correo SMTP
├── Views/
│   ├── Calendario.php          # Vista mensual y eventos de mantenimiento
│   ├── Configuracion.php       # Gestión de parámetros y respaldos
│   ├── Equipos.php             # Catálogo y filtro de activos TIC
│   ├── Generar_reporte.php     # Renderizado de acta y despacho de PDF
│   ├── Inicio.php              # Tablero principal de control
│   ├── Mantenimientos.php      # Asistente de programación de mantenimientos
│   └── Reportes.php            # Checklist técnico y captura de servicio
├── cfe_mantenimiento.sql       # Script DDL/DML con esquema y datos iniciales
├── Index.php                   # Portal de inicio de sesión institucional
├── .gitignore                  # Exclusión de archivos temporales
└── README.md                   # Documentación oficial del repositorio
```

---

## 🛠️ Tecnologías Utilizadas
- **Lenguaje Backend:** PHP 8.1+ (Programación estructurada y modular, manejo nativo de sesiones y sentencias preparadas).
- **Base de Datos:** MySQL / MariaDB (Motor InnoDB, codificación UTF-8 Multilingual `utf8mb4`).
- **Frontend:** HTML5 semántico, CSS3 nativo (CSS Variables, Flexbox, CSS Grid), JavaScript Vanilla (ES6+).
- **Librerías:**
  - [SweetAlert2](https://sweetalert2.github.io/) para modales y confirmaciones visuales.
  - [PHPMailer](https://github.com/PHPMailer/PHPMailer) para despacho de notificaciones vía SMTP.
  - [html2canvas](https://html2canvas.hertzen.com/) y [jsPDF](https://github.com/parallax/jsPDF) para generación de reportes en PDF del lado del cliente.
- **Entorno de Ejecución:** Servidor Web Apache sobre XAMPP para Windows.

---

## 💻 Requisitos del Sistema
- **Servidor Web:** Apache 2.4 o superior (incluido en XAMPP).
- **PHP:** Versión 8.0, 8.1 o 8.2 (con extensiones `mysqli`, `pdo_mysql`, `mbstring` y `openssl` habilitadas).
- **Gestor de Base de Datos:** MySQL 5.7+ o MariaDB 10.4+.
- **Navegador Web:** Google Chrome, Microsoft Edge, Mozilla Firefox u Opera en sus versiones recientes.

---

## 🚀 Guía de Instalación

1. **Clonar o descargar el proyecto:**
   Coloque la carpeta del proyecto dentro del directorio raíz de Apache (por defecto en XAMPP: `C:\xampp\htdocs\`):
   ```bash
   git clone https://github.com/SaludQuintana22/Mantenimiento_CFE.git C:/xampp/htdocs/Mantenimiento_CFE
   ```

2. **Iniciar servicios en XAMPP:**
   Abra el **XAMPP Control Panel** e inicie los módulos **Apache** y **MySQL**.

3. **Importar la base de datos:**
   - Abra el navegador web e ingrese a `http://localhost/phpmyadmin/`.
   - Cree una nueva base de datos llamada `cfe_mantenimiento` con cotejamiento `utf8mb4_general_ci`.
   - Diríjase a la pestaña **Importar**, seleccione el archivo `cfe_mantenimiento.sql` ubicado en la raíz del proyecto y haga clic en **Importar**.

4. **Verificar conexión a la base de datos:**
   Revise que los parámetros en `Config/Conexion.php` coincidan con su entorno local:
   ```php
   $host = "localhost";
   $usuario = "root";
   $password = "";
   $base_datos = "cfe_mantenimiento";
   ```

5. **Acceder a la aplicación:**
   Ingrese a su navegador en la dirección:
   ```text
   http://localhost/Mantenimiento_CFE/
   ```

---

## 🗄️ Estructura de Base de Datos
El sistema opera sobre un modelo relacional de 6 tablas principales:
1. `usuarios`: Credenciales de acceso, contraseñas protegidas con algoritmo Bcrypt, rol operativo y correo de contacto.
2. `configuracion`: Parámetros institucionales (nombre del departamento, zona, periodicidad y alertas de mantenimiento).
3. `equipos`: Catálogo de activos tecnológicos con número de serie, inventario, modelo, marca, ubicación y estado operativo.
4. `mantenimientos_programados`: Registro de citas de servicio, semana o evento, estado (`Pendiente` o `Completado`), fecha programada y fecha de realización.
5. `detalle_mantenimiento`: Bitácora técnica especializada para computadoras de escritorio, laptops y servidores (limpieza, antivirus, dominio, desfragmentación).
6. `detalle_mantenimiento_tabletas`: Bitácora técnica para Terminales Portátiles (TP) y tabletas de lectura/cobro (calibración táctil, batería, sellado, conectores).

---

## 👥 Roles y Usuarios del Sistema

| RPE / Usuario | Nombre | Rol / Cargo | Departamento |
| :--- | :--- | :--- | :--- |
| `admin` | Administrador General TIC | Administrador | TIC División Bajío |
| `9NXGB` | Ing. Israel Olvera López | Administrador | Jefe Depto. Informática TIC |
| `9N7VH` | Ing. Juan Carlos Rangel Paradón | Técnico TIC | Ingeniería de Soporte TIC |
| `9MT2N` | Téc. Eliezer Juárez Pérez | Técnico TIC | Verificador II de Campo |

---

## 🎓 Créditos Institucionales

- **Proyecto:** Reporte Final de Residencia Profesional — Ingeniería en Sistemas Computacionales / Tecnologías de la Información.
- **Institución Educativa:** Instituto Tecnológico Superior de Salvatierra (ITESS).
- **Autor / Residente:** Salud Quintana Vega (No. de Control: `TI22110151`).
- **Empresa Receptora:** Comisión Federal de Electricidad (CFE) — División Distribución Bajío, Zona Salvatierra.
- **Asesor Externo:** Ing. Israel Olvera López (Jefe del Departamento de Informática TIC - Ext. 15801).
