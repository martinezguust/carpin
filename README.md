# Carpintería Carpin – Sistema Web de Gestión

Sistema web para gestionar una carpintería familiar (muebles a pedido y reparaciones). Proyecto de la experiencia educativa **Gestión de Procesos de Desarrollo de Software**, Facultad de Estadística e Informática, Universidad Veracruzana. Equipo 6 · Scrum en 4 Sprints.

**Sistema en línea:** https://carpin-production.up.railway.app

## Equipo 6

| Integrante | Rol |
|---|---|
| Gustavo Adolfo Martínez Martínez | Scrum Master y apoyo en frontend |
| Alfonso Díaz Merino | Administrador de base de datos (DBA) |
| Danna Gabriela García Castillo | Programadora |
| Natalia Guerrero Cabrera | Diseñadora UX/UI |
| Álvaro Adair Hernández Sánchez | Analista de prototipos y pruebas |
| Luis Eder Aguilar Martínez | Backend y pruebas |

**Docente:** Mtra. María de los Ángeles Navarro Guerrero

## Estado del proyecto

| Fase | Contenido | Estado |
|---|---|---|
| Fase 0 – Setup | Estructura, Composer + Dompdf, configuración, core, base de datos y datos de prueba | ✅ Terminada y aprobada |
| Fase 1 – Sprint 1 | Acceso por roles, usuarios, proyectos, actividades, fases, portal del cliente y notificaciones | ✅ Terminada y aprobada |
| Fase 2 – Sprint 2 | Producción, página pública, cotizaciones, reparaciones y formas de pago | ✅ Terminada y aprobada |
| Fase 3 – Sprint 3 | Inventario, reportes de daño, asistencia, pagos de clientes y saldos vencidos | ✅ Terminada y aprobada |
| Fase 4 – Sprint 4 | Nómina, proveedores, presupuestos, costos, PDF y validación de campos | ✅ Terminada y aprobada |

## Tecnologías

- **Backend:** PHP 8.3 puro con arquitectura MVC sencilla, sin frameworks.
- **Acceso a datos:** PDO con sentencias preparadas.
- **Base de datos:** MariaDB 10.11 en XAMPP y MySQL 8 en Railway; esquema `carpin_db`, InnoDB, utf8mb4.
- **Frontend:** HTML5, CSS3 y JavaScript nativo.
- **Estilos:** Bootstrap 5.3.3 y Bootstrap Icons 1.11.3 (locales).
- **Gráficas:** Chart.js 4.4.9 (local).
- **Fuentes:** Merriweather (títulos) e Inter (texto), locales.
- **PDF:** Dompdf 3.x (única dependencia de Composer).
- **Publicación:** Docker (PHP 8.3 + Apache) en Railway.

## Publicación en Railway

1. Crea un proyecto con una base **MySQL** y un servicio desde este repositorio (Railway detecta el `Dockerfile`).
2. En **Variables** del servicio: `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER` y `MYSQLPASSWORD` con referencias a la base (`${{MySQL.…}}`), `MYSQLDATABASE=carpin_db` y `CARPIN_PASSWORD_INICIAL` (contraseña inicial de las cuentas, 8+ caracteres con letra y número).
3. En **Settings → Networking**, genera el dominio público.
4. Agrega un **volumen** con la ruta `/var/www/html/public/uploads`.
5. Para cargar la base **una sola vez**, pon `php database/instalar.php` como **Pre-deploy Command**, despliega y, cuando el log diga "RESULTADO: todo correcto", bórralo y vuelve a desplegar.
