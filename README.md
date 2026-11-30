# Carpintería Carpin – Sistema Web de Gestión

Sistema web para gestionar una carpintería familiar (muebles a pedido y reparaciones). Proyecto de la experiencia educativa **Gestión de Procesos de Desarrollo de Software**, Facultad de Estadística e Informática, Universidad Veracruzana. **Equipo 6** · Scrum en 4 Sprints.

## Estado del proyecto

| Fase | Contenido | Estado |
|---|---|---|
| Fase 0 – Setup | Estructura, Composer + Dompdf, configuración, core, base de datos y datos de prueba | ✅ Terminada y aprobada |
| Fase 1 – Sprint 1 | Acceso por roles, usuarios, proyectos, actividades, fases, portal del cliente y notificaciones | ✅ Terminada y aprobada |
| Fase 2 – Sprint 2 | Producción, página pública, cotizaciones, reparaciones y formas de pago | ✅ Terminada y aprobada |
| Fase 3 – Sprint 3 | Inventario, reportes de daño, asistencia, pagos de clientes y saldos vencidos | ✅ Terminada y aprobada |
| Fase 4 – Sprint 4 | Nómina, proveedores, presupuestos, costos y PDF | Terminada (pendiente de revisión del equipo) |

## Tecnologías

* **Backend:** PHP 8.3 puro con arquitectura MVC sencilla, sin frameworks.
* **Acceso a datos:** PDO con sentencias preparadas.
* **Base de datos:** MariaDB 10.11 (XAMPP 8.3.36), esquema `carpin_db`, InnoDB, utf8mb4.
* **Frontend:** HTML5, CSS3 y JavaScript nativo.
* **Estilos:** Bootstrap 5.3.3 y Bootstrap Icons 1.11.3 (locales en `public/assets/vendor`).
* **Gráficas:** Chart.js 4.4.9 (local).
* **Fuentes:** Merriweather (títulos) e Inter (texto), locales en `public/assets/vendor/fuentes`.
* **PDF:** Dompdf 3.x (única dependencia de Composer).

## Publicación en Railway

El repositorio trae un `Dockerfile` (PHP 8.3 + Apache) que Railway detecta solo. En XAMPP no cambia nada: sin las variables de abajo, el sistema usa los valores locales.

1. En un proyecto de Railway agrega una base **MySQL** y un servicio desde este repositorio de GitHub.
2. En el servicio del sistema, en **Variables**:

   | Variable | Valor |
   |---|---|
   | `MYSQLHOST` | `${{MySQL.MYSQLHOST}}` |
   | `MYSQLPORT` | `${{MySQL.MYSQLPORT}}` |
   | `MYSQLUSER` | `${{MySQL.MYSQLUSER}}` |
   | `MYSQLPASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
   | `MYSQLDATABASE` | `carpin_db` (la base que crea `schema.sql`) |
   | `CARPIN_PASSWORD_INICIAL` | Contraseña inicial de las 6 cuentas (8 o más caracteres, con letra y número). No uses `Carpin2026`. |

3. En **Settings → Networking**, genera un dominio público (la URL se toma de `RAILWAY_PUBLIC_DOMAIN`; también se puede fijar con `APP_URL`).
4. Agrega un **volumen** al servicio con la ruta de montaje `/var/www/html/public/uploads` para conservar fotos, logo y comprobantes entre despliegues.
5. Con la [CLI de Railway](https://docs.railway.com/guides/cli), carga la base una sola vez:

   ```bash
   railway link
   railway ssh
   php database/instalar.php
   ```

   `instalar.php` ejecuta `schema.sql`, `seed.sql`, `seed.php` y `verificar.php`. Si la base ya tiene datos, se niega a borrarla salvo que se agregue `--borrar`.
6. Entra con `admin` y la contraseña de `CARPIN_PASSWORD_INICIAL`, y cambia la contraseña de cada cuenta desde **Mi cuenta**.
