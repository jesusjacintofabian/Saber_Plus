**Saber Plus**

Sitio web académico que reúne **cursos y certificaciones de tecnología**, organizados por área y nivel, para que quien empieza pueda explorar qué existe y qué se estudia en cada campo.

**Integrantes**

- Mendoza Luis, 20-23-7674
- Jacinto Jesús, 20-58-9524
- Ivaneth Hacock, 3-760-2486

**Áreas tecnológicas**

Ciberseguridad, Programación y Redes, con 2 cursos y 2 certificaciones por área.

Cada área tiene su página: cursosCiberseguridad.html, cursosProgramacion.html y cursosRedes.html.

**Características**

- Encabezado y pie de página horizontales en todas las páginas.
- Color distinto por página y por área.
- Logotipo propio (images/logoSaberPlus.svg), también usado como icono de la pestaña.
- Precios y ofertas en cada curso.
- Certificaciones con descuento del 20 % si el estudiante compró o lleva en el carrito el curso relacionado.
- Botón **Añadir al carrito** funcional con **pago simulado** (no se cobra nada).
- Cuentas de estudiante: lo comprado queda en **Mi cuenta**.
- Cada curso tiene su página interna (`php/curso.php`) con lecciones que **se desbloquean al pagar**.
- Cada certificación (`php/certificacion.php`) desbloquea al pagar una **guía de estudio**, un **examen de práctica** y, al aprobarlo, un **certificado** imprimible con el nombre del estudiante.
- Botón **Ir al curso**: abre la página interna del curso en Saber Plus.
- Diseño adaptable a celular, tableta y computadora.

**Cómo ejecutarlo (Proyecto 2, con PHP y MySQL)**

> **Importante:** el sitio solo funciona ejecutándolo con **XAMPP** (Apache + PHP + MySQL).
> Si se abre `index.html` con doble clic (`file:///...`) o se publica en GitHub Pages, las páginas se ven, pero el carrito, el contacto, la búsqueda y el login **no funcionan**, porque necesitan PHP y la base de datos.

1. Instala **XAMPP** y enciende **Apache** y **MySQL**.
   - Windows: desde el XAMPP Control Panel.
   - Linux: `sudo /opt/lampp/lampp start`
2. Coloca el proyecto en la carpeta `htdocs` con el nombre `SaberPlus` (sin espacio):
   - Windows: `C:\xampp\htdocs\SaberPlus`
   - Linux: `/opt/lampp/htdocs/SaberPlus`
   - O clónalo directamente: `git clone https://github.com/jesusjacintofabian/Saber_Plus.git SaberPlus`
3. Importa la base de datos `bd/saberplus.sql` (crea la base `saberplus` con sus tablas, datos y procedimientos almacenados):
   - Desde `http://localhost/phpmyadmin`, pestaña **Importar**, o
   - Desde la terminal en Linux: `/opt/lampp/bin/mysql -u root -p < /opt/lampp/htdocs/SaberPlus/bd/saberplus.sql`
4. Abre el sitio en el navegador escribiendo `http://localhost/SaberPlus/`.

**Datos de acceso**

| Para qué | Usuario | Contraseña | Dónde se configura |
| --- | --- | --- | --- |
| Conexión de PHP a MySQL | `root` | (vacía) | `php/conexion.php` (`$claveBD`) |
| Panel de administrador del sitio | `admin` | `Admin123*` | Tabla `usuarios` (guardada con `password_hash`) |
| Estudiante de prueba | `estudiante@saberplus.com` | `Estudiante123*` | Tabla `estudiantes` (también puedes crear una cuenta en **Ingresar**) |

- La contraseña de MySQL de este proyecto está vacía por defecto. Si tu XAMPP usa otra (por defecto XAMPP no tiene contraseña), cambia `$claveBD` en `php/conexion.php`; por ejemplo `$claveBD = "";`.
- Al panel de administrador se entra con el enlace **Administrador** del pie de página (`php/admin.php?vista=ingresar`).
- Se necesita conexión a internet para cargar Bootstrap y Bootstrap Icons.

**Tecnologías**

- HTML5 y CSS3
- PHP 8 (mysqli con sentencias preparadas)
- MySQL / MariaDB con procedimientos almacenados
- [Bootstrap 5.3 (CDN)](https://getbootstrap.com/ "https://getbootstrap.com/")
- [Bootstrap Icons 1.11 (CDN)](https://icons.getbootstrap.com/ "https://icons.getbootstrap.com/")

**Convención de nombres**

Se usa **camelCase** en clases, identificadores y nombres de archivos de imágenes y páginas, por ejemplo: tarjetaCurso, precioActual, iconoDesarrolloWeb.svg, cursosBasesDeDatos.html.

**Notas**

- Los **precios y descuentos son valores de ejemplo** del proyecto; el costo real lo define cada proveedor.
- La sección «Lo que aprenderás» de cada curso es un resumen basado en los temas del curso y debe contrastarse con la página oficial del proveedor.
- La compra es una **simulación**: no se piden datos de tarjeta ni se cobra nada; solo se registra el pedido y se desbloquea el contenido.
- Las lecciones y guías son resúmenes de estudio de Saber Plus; el certificado es simulado y no reemplaza la certificación oficial del proveedor.
- El examen de práctica se aprueba con 70 % o más (4 de 5 preguntas).

**Proyecto 2: base de datos y PHP**

Archivos PHP:

- `php/conexion.php`: conexión a MySQL (servidor, usuario, contraseña y nombre de la base).
- `php/funciones.php`: funciones comunes (escapar HTML, carrito, acceso a lo comprado, token CSRF, sesiones).
- `php/encabezado.php` y `php/pie.php`: encabezado y pie de las páginas PHP.
- `php/guardarContacto.php`: guarda el formulario de contacto.
- `php/carrito.php` y `php/carrito.php?vista=pagar`: carrito y pago simulado.
- `php/cuenta.php?vista=registro`, `php/cuenta.php?vista=ingresar`, `php/cuenta.php?vista=salir`: cuentas de estudiante.
- `php/cuenta.php`: Mi cuenta (cursos y certificaciones compradas).
- `php/curso.php`: página interna del curso (lecciones bloqueadas hasta pagar).
- `php/certificacion.php`, `php/examen.php`, `php/certificado.php`: guía, examen de práctica y certificado.
- `php/buscarCursos.php`: consulta de cursos por nombre, proveedor y área.
- `php/admin.php?vista=ingresar`, `php/admin.php?vista=salir`: sesión del administrador.
- `php/admin.php`: resumen, reporte de ventas, pedidos, estudiantes y sugerencias con filtros.
- `php/admin.php?vista=agregar`: el administrador ingresa cursos nuevos con su primera lección.

Tablas (12): `areas`, `cursos`, `lecciones`, `certificaciones`, `guias`, `preguntas`, `estudiantes`, `usuarios`, `contactos`, `pedidos`, `detallePedido`, `resultadosExamen`.

Procedimientos almacenados (8):

| Procedimiento | Uso |
| --- | --- |
| `sp_guardarContacto` | Inserta el mensaje del formulario de contacto |
| `sp_buscarCursos` | Búsqueda de cursos por texto y área |
| `sp_registrarEstudiante` | Crea la cuenta del estudiante |
| `sp_crearPedido` | Crea el pedido del pago simulado |
| `sp_tieneAcceso` | Indica si el estudiante compró un curso o certificación (desbloqueo) |
| `sp_misCompras` | Lista lo comprado para Mi cuenta |
| `sp_guardarResultado` | Guarda el examen, decide si aprobó (70 %) y genera el código del certificado |
| `sp_reporteVentas` | Reporte de ventas por área en el panel |

Seguridad aplicada:

- Sentencias preparadas (`prepare` + `bind_param`) en todas las consultas con datos del usuario, para evitar inyección SQL.
- Validación de los datos en el servidor (no solo con `required` en HTML).
- `htmlspecialchars` al mostrar datos, para evitar XSS.
- Contraseñas de estudiantes y administrador guardadas con `password_hash` y comprobadas con `password_verify`.
- `session_regenerate_id` al iniciar sesión; páginas de estudiante y administrador protegidas.
- El contenido de cursos y certificaciones solo se muestra si la compra está registrada en la BD.
- El examen se califica en el servidor; las respuestas correctas no se envían al navegador antes de responder.
- Token CSRF en los formularios de login, registro, pago, examen y agregar curso.
- El precio se lee siempre de la base de datos, no del formulario.

**Institución**

Universidad Tecnológica de Panamá (UTP) – Facultad de Ingeniería de Sistemas Computacionales (FISC).


**Versión simplificada:** `cuenta.php` agrupa cuenta, ingreso, registro y salida; `admin.php` agrupa panel, ingreso, alta de cursos y salida; `carrito.php` agrupa carrito y pago. Los procedimientos SQL originales se conservan. No reimportes el SQL si ya tienes datos: contiene DROP DATABASE.


Actualización visual: se añadieron imágenes del archivo img.zip, un carrusel interactivo en inicio y una narrativa comercial donde los cursos se presentan como oferta propia de Saber Plus.
