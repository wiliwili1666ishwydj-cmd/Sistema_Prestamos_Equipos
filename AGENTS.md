# Sistema de Préstamos de Equipos

## Alcance autorizado
Aplicación exclusivamente local, Vue 3 JavaScript + Bootstrap 5 + Vite + Router + Pinia; CodeIgniter 4.7.6 PHP 8.4 MVC; MySQL 8 real. No publicar, GitHub, nube, pagos ni documentación escolar. No modificar otros proyectos o servicios ni borrar PDFs. Todos los archivos dentro de esta raíz.

## Fuentes
Cuatro PDF originales en raíz, conservados: instrucciones finales > tercer avance > segundo avance > propuesta; prompt del usuario complementa y actualiza tecnología. Análisis inicial: SQL pp.5–11 del segundo avance legible salvo cierre de solicitudes; ER parcial, no atribuir detalles ilegibles. Conservar atributos originales (grupo/telefono alumnos, clave_carrera, descripciones, fecha_registro equipos, gravedad incidencias, costo opcional mantenimiento). No numero_empleado.

## Arquitectura y seguridad
18 entidades de negocio: roles, carreras, categorias_equipo, marcas, estados_equipo, tipos_incidencia, usuarios, alumnos, docentes, equipos, solicitudes, detalle_solicitud, prestamos, devoluciones, incidencias, mantenimientos, sanciones, evidencias. Modelos específicos; controladores por módulo; servicios transaccionales; filtros autenticación y roles. Identidad de sesión, nunca del cliente. Contraseñas hash; no mostrar secretos. CSRF, SQL parametrizado, archivos fuera de public, MIME real, máximo 5 MB JPG/PNG/PDF.

## Integridad
Un préstamo individual por equipo; una devolución por préstamo; no préstamos activos simultáneos. Reservas autorizadas por intervalo separado del estado físico. Bloqueos transaccionales para autorización, entrega y devolución. No entregar sin autorización; daños a mantenimiento; pérdidas sin devolución física; responsables y fechas en cada movimiento. No multas automáticas. Historial conservado; DELETE solo catálogos sin dependencias.

## Roles
Administrador: administración y operación. Encargado: operación y consulta, sin alta de usuarios, editar inventario, roles ni solicitudes. Alumno/Docente: disponibilidad, solicitudes propias, historial propio. Backend impone 403 y alcance por propietario.

## Desarrollo y verificación
Fetch central con JSON y FormData, nunca Axios. DataTables Vue oficial + Bootstrap, SweetAlert2, Chart.js/vue-chartjs, Lucide; Dompdf y PhpSpreadsheet. PHPUnit, Vitest, Playwright. No declarar pruebas aprobadas sin ejecutarlas. RF-01..15 del prompt deben verificarse.

## Entorno verificado 2026-12-01
PHP C:/xampp/php/php.exe 8.4.26; Composer 2.11.2; Node24.22.1; npm11.19.1; Git C:/Program Files/Git/cmd/git.exe 2.56.1. MySQL55 existente puerto3306 NO TOCAR. XAMPP MariaDB10.4.32 NO presentarlo como MySQL8. Usuario autorizó mediante pregunta estructurada instalar MySQL8 aislado dentro de runtime, sin servicio Windows ni modificaciones ajenas. Puerto propuesto3307, bind127.0.0.1. Frontend5173/backend8080 verificados libres inicialmente.

## Responsabilidad de trabajo paralelo
Backend y database: tarea backend-prestamos. Frontend: tarea frontend-prestamos. Integración/runtime/scripts/pruebas finales: sesión principal. Revisar backend/API.md para contratos compartidos.
