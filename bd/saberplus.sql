-- =========================================================
-- Proyecto 2 - Desarrollo Web
-- Base de datos del sitio Saber Plus
-- Integrantes: Mendoza Luis, Jacinto Jesús, Ivaneth Hacock
-- =========================================================
-- Importar en phpMyAdmin (pestaña Importar) o con:
--   mysql -u root -p < saberplus.sql

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS saberplus;
CREATE DATABASE saberplus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saberplus;

-- ---------------------------------------------------------
-- TABLAS
-- ---------------------------------------------------------

-- Áreas tecnológicas del sitio
CREATE TABLE areas (
  idArea INT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(60) NOT NULL,
  pagina VARCHAR(60) NOT NULL,
  color VARCHAR(10) NOT NULL
);

-- Cursos (el código es el mismo id que tiene el curso en su página HTML)
CREATE TABLE cursos (
  idCurso INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(80) NOT NULL UNIQUE,
  idArea INT NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  proveedor VARCHAR(80) NOT NULL,
  nivel VARCHAR(40) NOT NULL,
  descripcion VARCHAR(255),
  precio DECIMAL(8,2) NOT NULL DEFAULT 0,
  precioAnterior DECIMAL(8,2) NULL,
  urlOficial VARCHAR(255),
  FOREIGN KEY (idArea) REFERENCES areas(idArea)
);

-- Lecciones de cada curso (se desbloquean al comprar el curso)
CREATE TABLE lecciones (
  idLeccion INT AUTO_INCREMENT PRIMARY KEY,
  idCurso INT NOT NULL,
  orden INT NOT NULL,
  titulo VARCHAR(150) NOT NULL,
  contenido TEXT NOT NULL,
  FOREIGN KEY (idCurso) REFERENCES cursos(idCurso) ON DELETE CASCADE
);

-- Certificaciones (20% de descuento si el estudiante tiene o lleva el curso relacionado)
CREATE TABLE certificaciones (
  idCertificacion INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(80) NOT NULL UNIQUE,
  idArea INT NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  proveedor VARCHAR(80) NOT NULL,
  nivel VARCHAR(40) NOT NULL,
  precio DECIMAL(8,2) NOT NULL DEFAULT 0,
  idCursoRelacionado INT NULL,
  FOREIGN KEY (idArea) REFERENCES areas(idArea),
  FOREIGN KEY (idCursoRelacionado) REFERENCES cursos(idCurso)
);

-- Secciones de la guía de estudio de cada certificación
CREATE TABLE guias (
  idGuia INT AUTO_INCREMENT PRIMARY KEY,
  idCertificacion INT NOT NULL,
  orden INT NOT NULL,
  titulo VARCHAR(150) NOT NULL,
  contenido TEXT NOT NULL,
  FOREIGN KEY (idCertificacion) REFERENCES certificaciones(idCertificacion) ON DELETE CASCADE
);

-- Preguntas del examen de práctica de cada certificación
CREATE TABLE preguntas (
  idPregunta INT AUTO_INCREMENT PRIMARY KEY,
  idCertificacion INT NOT NULL,
  pregunta VARCHAR(255) NOT NULL,
  opcionA VARCHAR(150) NOT NULL,
  opcionB VARCHAR(150) NOT NULL,
  opcionC VARCHAR(150) NOT NULL,
  opcionD VARCHAR(150) NOT NULL,
  respuestaCorrecta CHAR(1) NOT NULL,
  FOREIGN KEY (idCertificacion) REFERENCES certificaciones(idCertificacion) ON DELETE CASCADE
);

-- Estudiantes (cuentas de los compradores)
CREATE TABLE estudiantes (
  idEstudiante INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL,
  fechaRegistro DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Usuarios administradores (la clave se guarda con password_hash de PHP)
CREATE TABLE usuarios (
  idUsuario INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(40) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL,
  nombreCompleto VARCHAR(100) NOT NULL,
  fechaCreacion DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Mensajes del formulario de contacto / sugerencias
CREATE TABLE contactos (
  idContacto INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(120) NOT NULL,
  idArea INT NOT NULL,
  tipo ENUM('curso','certificacion') NOT NULL,
  nombreSugerencia VARCHAR(150) NOT NULL,
  motivo VARCHAR(255) NOT NULL,
  comentarios TEXT,
  fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (idArea) REFERENCES areas(idArea)
);

-- Pedidos (pago simulado) de cada estudiante
CREATE TABLE pedidos (
  idPedido INT AUTO_INCREMENT PRIMARY KEY,
  idEstudiante INT NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (idEstudiante) REFERENCES estudiantes(idEstudiante)
);

-- Productos de cada pedido (se guarda el precio con el que se vendió)
CREATE TABLE detallePedido (
  idDetalle INT AUTO_INCREMENT PRIMARY KEY,
  idPedido INT NOT NULL,
  tipo ENUM('curso','certificacion') NOT NULL,
  codigo VARCHAR(80) NOT NULL,
  nombreProducto VARCHAR(120) NOT NULL,
  idArea INT NOT NULL,
  precio DECIMAL(8,2) NOT NULL,
  FOREIGN KEY (idPedido) REFERENCES pedidos(idPedido) ON DELETE CASCADE,
  FOREIGN KEY (idArea) REFERENCES areas(idArea)
);

-- Resultados del examen de práctica (si aprueba se genera el código del certificado)
CREATE TABLE resultadosExamen (
  idResultado INT AUTO_INCREMENT PRIMARY KEY,
  idEstudiante INT NOT NULL,
  idCertificacion INT NOT NULL,
  correctas INT NOT NULL,
  totalPreguntas INT NOT NULL,
  aprobado TINYINT(1) NOT NULL,
  codigoCertificado VARCHAR(20) NULL UNIQUE,
  fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (idEstudiante) REFERENCES estudiantes(idEstudiante),
  FOREIGN KEY (idCertificacion) REFERENCES certificaciones(idCertificacion)
);

-- ---------------------------------------------------------
-- DATOS INICIALES
-- ---------------------------------------------------------

INSERT INTO areas (idArea, codigo, nombre, pagina, color) VALUES
(1, 'ciberseguridad', 'Ciberseguridad', 'cursosCiberseguridad.html', '#1f4e8c'),
(2, 'programacion', 'Programación', 'cursosProgramacion.html', '#6a3fa0'),
(3, 'redes', 'Redes', 'cursosRedes.html', '#0f7a8a');

INSERT INTO cursos (codigo, idArea, nombre, proveedor, nivel, descripcion, precio, precioAnterior, urlOficial) VALUES
('cursoIntroductionToCybersecurity', 1, 'Fundamentos de Ciberseguridad', 'Saber Plus', 'Principiante', 'Saber Plus introduce al estudiante en amenazas digitales, protección de datos, seguridad en línea y hábitos esenciales para navegar de forma segura.', 0.00, NULL, NULL),
('cursoFoundationsOfCybersecurity', 1, 'Bases del Analista de Ciberseguridad', 'Saber Plus', 'Principiante', 'Saber Plus presenta una visión clara del trabajo del analista de ciberseguridad, sus roles, riesgos comunes y herramientas fundamentales.', 39.00, 49.00, NULL),
('cursoCs50xIntroductionToComputerScience', 2, 'Fundamentos de Programación y Ciencias de la Computación', 'Saber Plus', 'Principiante', 'Saber Plus guía al estudiante en algoritmos, estructuras básicas y resolución de problemas para construir una base sólida en programación.', 0.00, NULL, NULL),
('cursoPythonEssentials1', 2, 'Python desde Cero', 'Saber Plus', 'Principiante', 'Saber Plus enseña la sintaxis esencial de Python, variables, estructuras de control y funciones con un enfoque práctico para principiantes.', 29.00, 39.00, NULL),
('cursoNetworkingBasics', 3, 'Fundamentos de Redes', 'Saber Plus', 'Principiante', 'Saber Plus presenta los conceptos esenciales de redes, incluyendo dispositivos, protocolos, topologías y direccionamiento.', 25.00, 35.00, NULL),
('cursoNetworkingEssentials', 3, 'Conectividad y Soporte de Redes', 'Saber Plus', 'Principiante', 'Saber Plus profundiza en conectividad, configuración básica y redes domésticas o de pequeña escala con enfoque práctico.', 35.00, 45.00, NULL);

-- Lecciones de cada curso
INSERT INTO lecciones (idCurso, orden, titulo, contenido) VALUES
((SELECT idCurso FROM cursos WHERE codigo = 'cursoIntroductionToCybersecurity'), 1, '¿Qué es la ciberseguridad?', 'La ciberseguridad es el conjunto de prácticas, tecnologías y procesos que protegen sistemas, redes y datos frente a ataques, daños o accesos no autorizados.

Su objetivo se resume en la tríada CIA:
- Confidencialidad: solo las personas autorizadas pueden ver la información.
- Integridad: la información no se modifica sin permiso.
- Disponibilidad: los sistemas y datos están accesibles cuando se necesitan.

Toda persona que usa internet forma parte de la ciberseguridad: una contraseña débil o un clic en un enlace falso puede abrir la puerta a un atacante.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoIntroductionToCybersecurity'), 2, 'Amenazas y ataques comunes', 'Una amenaza es cualquier cosa que pueda causar daño; un ataque es el intento real de aprovecharla.

Ataques frecuentes:
- Malware: software malicioso como virus, gusanos, troyanos y ransomware.
- Phishing: correos o mensajes falsos que buscan robar contraseñas o datos bancarios.
- Ingeniería social: manipular a las personas para que revelen información.
- Denegación de servicio (DoS): saturar un servicio para que deje de funcionar.

El ransomware cifra los archivos de la víctima y pide un pago para recuperarlos; por eso las copias de seguridad son tan importantes.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoIntroductionToCybersecurity'), 3, 'Protege tus datos y tu privacidad', 'Proteger los datos personales empieza con hábitos sencillos:
- Usa contraseñas largas y distintas para cada cuenta, o un gestor de contraseñas.
- Activa la autenticación de dos factores (2FA) siempre que sea posible.
- Mantén actualizados el sistema operativo y las aplicaciones.
- Haz copias de seguridad periódicas.
- Desconfía de redes Wi-Fi públicas para operaciones bancarias.

Antes de publicar algo en redes sociales, piensa quién podrá verlo. La información pública puede usarse para adivinar contraseñas o preparar ataques de ingeniería social.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoIntroductionToCybersecurity'), 4, 'Carreras en ciberseguridad', 'La ciberseguridad tiene muchos roles posibles:
- Analista de seguridad (SOC): vigila alertas y responde a incidentes.
- Pentester o hacker ético: busca vulnerabilidades con permiso, antes que los atacantes.
- Analista forense: investiga incidentes y recolecta evidencia digital.
- Ingeniero de seguridad: diseña y configura defensas como firewalls y sistemas de detección.

Para empezar conviene aprender redes, sistemas operativos (Windows y Linux) y algo de programación. Certificaciones de nivel inicial ayudan a demostrar lo aprendido.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoFoundationsOfCybersecurity'), 1, 'El rol del analista de seguridad', 'Un analista de seguridad protege los activos de una organización: equipos, datos, aplicaciones y personas.

Sus tareas diarias incluyen:
- Revisar alertas y registros (logs) en busca de actividad sospechosa.
- Responder a incidentes siguiendo procedimientos (playbooks).
- Documentar lo ocurrido y proponer mejoras.

Habilidades técnicas como redes, Linux y SQL se combinan con habilidades blandas: comunicación, trabajo en equipo y atención al detalle.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoFoundationsOfCybersecurity'), 2, 'Historia de los ataques', 'Conocer ataques famosos ayuda a entender por qué existen las defensas actuales.

- Virus Brain (1986): uno de los primeros virus para PC, se propagaba por disquetes.
- Gusano Morris (1988): se replicó por internet y dejó fuera de servicio a miles de equipos.
- LoveLetter (2000): un correo con asunto ''ILOVEYOU'' que infectó millones de computadoras usando ingeniería social.
- Equifax (2017): una vulnerabilidad sin parchear expuso datos de unos 147 millones de personas.

La lección común: mantener sistemas actualizados y capacitar a los usuarios reduce el riesgo.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoFoundationsOfCybersecurity'), 3, 'Marcos y controles de seguridad', 'Un marco de seguridad (framework) es una guía para gestionar riesgos de forma ordenada. Uno muy usado es el NIST Cybersecurity Framework, con sus funciones: Identificar, Proteger, Detectar, Responder y Recuperar (la versión 2.0 agrega Gobernar).

Los controles son las medidas concretas para reducir riesgos:
- Técnicos: firewalls, cifrado, antivirus.
- Administrativos: políticas, capacitación, gestión de accesos.
- Físicos: cerraduras, cámaras, control de entrada.

El principio de mínimo privilegio indica que cada usuario solo debe tener los permisos necesarios para su trabajo.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoFoundationsOfCybersecurity'), 4, 'Herramientas del analista', 'Algunas herramientas comunes en el día a día:
- SIEM (por ejemplo Splunk o Google SecOps): reúne y analiza logs de muchos sistemas.
- Analizadores de red como Wireshark o tcpdump: capturan y revisan paquetes.
- Playbooks: guías paso a paso para responder a cada tipo de incidente.
- Linux y SQL: para buscar en archivos, registros y bases de datos.

La herramienta no reemplaza el criterio: el analista debe interpretar los datos y decidir qué es una amenaza real y qué es un falso positivo.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoCs50xIntroductionToComputerScience'), 1, 'Pensamiento computacional', 'La ciencia de la computación trata de resolver problemas. Un problema tiene entradas, un proceso (algoritmo) y salidas.

Las computadoras representan todo con bits (0 y 1). Con 8 bits (un byte) se pueden representar 256 valores distintos; así se codifican números, letras (ASCII y Unicode), colores y sonidos.

Un algoritmo es una secuencia de pasos precisos. Un buen algoritmo es correcto y eficiente: buscar un nombre en una guía telefónica abriendo por la mitad es mucho más rápido que revisar página por página.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoCs50xIntroductionToComputerScience'), 2, 'Primeros pasos en C', 'CS50 usa el lenguaje C para enseñar cómo funciona la computadora por dentro.

Conceptos básicos:
- Variables y tipos de datos: int, float, char.
- Condicionales: if y else para tomar decisiones.
- Bucles: while y for para repetir instrucciones.
- Funciones: bloques de código reutilizables, como printf para mostrar texto.

En C el código se compila antes de ejecutarse: el compilador lo traduce a lenguaje de máquina. Un error de sintaxis impide compilar, por eso se lee con atención cada mensaje del compilador.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoCs50xIntroductionToComputerScience'), 3, 'Arreglos y algoritmos de búsqueda', 'Un arreglo (array) guarda varios valores del mismo tipo uno junto al otro en memoria, y se accede a cada uno por su índice, empezando en 0.

Algoritmos clásicos:
- Búsqueda lineal: revisa elemento por elemento.
- Búsqueda binaria: en un arreglo ordenado, compara con el centro y descarta la mitad en cada paso.
- Ordenamiento burbuja y por selección: sencillos, pero lentos con muchos datos.
- Merge sort: divide el arreglo, ordena las mitades y las une; es mucho más rápido.

La notación Big O describe cómo crece el tiempo de un algoritmo: la búsqueda lineal es O(n) y la binaria es O(log n).'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoCs50xIntroductionToComputerScience'), 4, 'Memoria y estructuras de datos', 'Cada variable vive en una dirección de memoria. Un puntero es una variable que guarda una dirección.

Con memoria dinámica se pueden crear estructuras flexibles:
- Listas enlazadas: nodos conectados por punteros; crecen sin tamaño fijo.
- Tablas hash: ubican datos rápidamente usando una función hash.
- Árboles: organizan datos de forma jerárquica para buscar con rapidez.

Después de C, el curso pasa a Python, SQL y desarrollo web, donde estas ideas siguen presentes aunque el lenguaje las maneje por ti.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoPythonEssentials1'), 1, 'Introducción a Python', 'Python es un lenguaje interpretado, de alto nivel y fácil de leer. Se usa en desarrollo web, ciencia de datos, automatización y ciberseguridad.

El primer programa clásico es:
- print("Hola, mundo")

Python usa la sangría (indentación) para marcar bloques de código, en lugar de llaves. Los comentarios empiezan con el símbolo #. Para ejecutar código basta con el intérprete de Python o un editor como IDLE o VS Code.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoPythonEssentials1'), 2, 'Variables, tipos y operadores', 'Una variable guarda un valor y se crea al asignarle algo: edad = 20.

Tipos básicos:
- int: números enteros, como 5.
- float: números con decimales, como 3.14.
- str: texto entre comillas, como "Saber Plus".
- bool: True o False.

Operadores importantes: + - * /, // (división entera), % (residuo) y ** (potencia). La función input() lee texto del usuario y int() o float() lo convierten a número.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoPythonEssentials1'), 3, 'Control de flujo y bucles', 'Las condiciones permiten tomar decisiones:
- if nota >= 70: imprime aprobado
- elif para otra condición, else para el caso contrario.

Los bucles repiten instrucciones:
- while se repite mientras una condición sea verdadera.
- for recorre una secuencia, por ejemplo for i in range(5).
- break sale del bucle y continue salta a la siguiente vuelta.

Los operadores lógicos and, or y not combinan condiciones.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoPythonEssentials1'), 4, 'Listas y funciones', 'Una lista guarda varios elementos en orden: numeros = [3, 7, 1].
- numeros[0] es el primer elemento.
- append() agrega al final; len() da la cantidad.
- Las listas se pueden recorrer con for y cortar con slicing: numeros[1:3].

Una función agrupa código reutilizable:
- def saludar(nombre): return "Hola " + nombre

Los parámetros reciben datos y return devuelve un resultado. También existen tuplas (inmutables) y diccionarios (pares clave: valor).'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingBasics'), 1, '¿Qué es una red?', 'Una red es un conjunto de dispositivos conectados que comparten información y recursos.

Tipos según su tamaño:
- LAN: red local, como la de una casa u oficina.
- WAN: une redes lejanas; internet es la WAN más grande.
- WLAN: red local inalámbrica (Wi-Fi).

Los dispositivos finales (computadoras, teléfonos, impresoras) envían y reciben datos; los dispositivos intermedios (switches, routers, puntos de acceso) los dirigen.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingBasics'), 2, 'Dispositivos y medios de red', 'Cada dispositivo intermedio cumple una función:
- Switch: conecta equipos dentro de la misma LAN usando direcciones MAC.
- Router: conecta redes distintas y elige la mejor ruta usando direcciones IP.
- Punto de acceso: permite la conexión inalámbrica.

Los datos viajan por medios:
- Cable de cobre (UTP), el más común en oficinas.
- Fibra óptica, para largas distancias y alta velocidad.
- Inalámbrico, mediante ondas de radio.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingBasics'), 3, 'Protocolos y modelos', 'Un protocolo es un conjunto de reglas para comunicarse. Ejemplos: HTTP/HTTPS para páginas web, DNS para traducir nombres a direcciones IP y DHCP para asignar direcciones automáticamente.

Los modelos dividen la comunicación en capas:
- Modelo OSI: 7 capas (física, enlace de datos, red, transporte, sesión, presentación y aplicación).
- Modelo TCP/IP: 4 capas (acceso a la red, internet, transporte y aplicación).

TCP garantiza la entrega ordenada de los datos; UDP es más rápido pero no confirma la entrega.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingBasics'), 4, 'Direccionamiento IP', 'Cada dispositivo en una red necesita una dirección IP.

- IPv4 usa 32 bits, escritos como cuatro números de 0 a 255: 192.168.1.10.
- La máscara de subred (por ejemplo 255.255.255.0 o /24) separa la parte de red de la parte de host.
- La puerta de enlace (gateway) es el router que permite salir a otras redes.
- IPv6 usa 128 bits y se escribe en hexadecimal, porque las direcciones IPv4 se agotaron.

Las direcciones privadas (10.x.x.x, 172.16–31.x.x y 192.168.x.x) se usan dentro de redes locales y no se enrutan en internet.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingEssentials'), 1, 'Cómo se comunican los dispositivos', 'Cuando un equipo envía datos, la información se divide y se encapsula: cada capa agrega su encabezado (segmento, paquete y trama).

- La dirección MAC identifica la tarjeta de red dentro de la LAN.
- La dirección IP identifica al equipo entre redes.
- El protocolo ARP averigua qué MAC corresponde a una IP en la red local.

El comando ping usa el protocolo ICMP para comprobar si un equipo responde.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingEssentials'), 2, 'Configuración de una red doméstica', 'Un router inalámbrico casero suele combinar router, switch, punto de acceso y servidor DHCP.

Pasos básicos de configuración:
- Cambiar la contraseña de administración por defecto.
- Ponerle un nombre a la red (SSID) y una contraseña fuerte.
- Usar cifrado WPA2 o WPA3.
- Verificar que DHCP asigne direcciones a los equipos.

Es recomendable actualizar el firmware del router y desactivar WPS, que tiene vulnerabilidades conocidas.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingEssentials'), 3, 'Servicios de red', 'Los servicios hacen útil una red:
- DHCP: asigna IP, máscara, gateway y DNS automáticamente.
- DNS: convierte nombres como saberplus.com en direcciones IP.
- NAT: permite que muchos equipos con IP privada salgan a internet con una sola IP pública.
- Servicios en la nube: correo, almacenamiento y aplicaciones accesibles desde cualquier lugar.

Muchos servicios usan puertos conocidos: HTTP 80, HTTPS 443, DNS 53 y SSH 22.'),
((SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingEssentials'), 4, 'Solución de problemas de red', 'Para resolver fallas conviene seguir un método ordenado: identificar el problema, plantear una causa probable, probarla, aplicar la solución y documentar.

Comandos útiles:
- ipconfig (Windows) o ip a (Linux): muestra la configuración IP.
- ping: comprueba conectividad.
- tracert o traceroute: muestra el camino hasta un destino.
- nslookup: prueba la resolución DNS.

Si un equipo tiene una IP 169.254.x.x, significa que no recibió dirección del servidor DHCP.');

-- El curso relacionado se busca por su código
INSERT INTO certificaciones (codigo, idArea, nombre, proveedor, nivel, precio, idCursoRelacionado) VALUES
('certComptiaSecurity', 1, 'CompTIA Security+', 'CompTIA', 'Intermedio', 392.00, (SELECT idCurso FROM cursos WHERE codigo = 'cursoFoundationsOfCybersecurity')),
('certGoogleCybersecurityCertificate', 1, 'Google Cybersecurity Certificate', 'Google', 'Principiante', 49.00, (SELECT idCurso FROM cursos WHERE codigo = 'cursoIntroductionToCybersecurity')),
('certPcepCertifiedEntryLevelPythonProgrammer', 2, 'PCEP – Certified Entry-Level Python Programmer', 'Python Institute', 'Principiante', 59.00, (SELECT idCurso FROM cursos WHERE codigo = 'cursoPythonEssentials1')),
('certPcpp1CertifiedProfessionalInPythonProgramming', 2, 'PCPP1 – Certified Professional in Python Programming', 'Python Institute', 'Avanzado', 195.00, (SELECT idCurso FROM cursos WHERE codigo = 'cursoCs50xIntroductionToComputerScience')),
('certCiscoCertifiedSupportTechnicianCcstNetworking', 3, 'Cisco Certified Support Technician (CCST) Networking', 'Cisco', 'Principiante', 125.00, (SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingBasics')),
('certComptiaNetwork', 3, 'CompTIA Network+', 'CompTIA', 'Intermedio', 369.00, (SELECT idCurso FROM cursos WHERE codigo = 'cursoNetworkingEssentials'));

-- Guías de estudio
INSERT INTO guias (idCertificacion, orden, titulo, contenido) VALUES
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), 1, 'Sobre el examen', 'CompTIA Security+ valida conocimientos de seguridad de nivel intermedio y es una de las certificaciones más pedidas para puestos de analista. La versión vigente es SY0-701.

Dominios principales:
- Conceptos generales de seguridad.
- Amenazas, vulnerabilidades y mitigaciones.
- Arquitectura de seguridad.
- Operaciones de seguridad.
- Gestión y supervisión del programa de seguridad.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), 2, 'Temas clave para estudiar', '- Tríada CIA y principio de mínimo privilegio.
- Tipos de malware e ingeniería social.
- Criptografía: cifrado simétrico (AES) y asimétrico (RSA), hashing (SHA-256) y certificados digitales.
- Autenticación: MFA, contraseñas y biometría.
- Gestión de riesgos y respuesta a incidentes.
- Seguridad en redes: firewalls, VPN, segmentación.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), 3, 'Consejos de preparación', '- Relaciona cada tema con un ejemplo real.
- Practica con preguntas tipo examen y revisa por qué cada respuesta es correcta o incorrecta.
- Haz laboratorios en máquinas virtuales.
- El curso relacionado Foundations of Cybersecurity te da 20 % de descuento en esta certificación.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), 1, 'Sobre el certificado', 'El Google Cybersecurity Certificate es un programa de nivel inicial pensado para conseguir un primer empleo como analista de seguridad. Se completa en línea y combina videos, lecturas y laboratorios prácticos.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), 2, 'Temas clave para estudiar', '- Fundamentos de ciberseguridad y el rol del analista.
- Gestión de riesgos y marcos como NIST CSF.
- Redes y seguridad de redes.
- Linux y SQL para analistas.
- Detección y respuesta a incidentes con SIEM.
- Automatización básica con Python.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), 3, 'Consejos de preparación', '- Practica comandos de Linux todos los días.
- Aprende a leer logs y a identificar actividad sospechosa.
- Arma un portafolio con los laboratorios del curso.
- El curso relacionado Introduction to Cybersecurity te da 20 % de descuento en esta certificación.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), 1, 'Sobre el examen', 'PCEP es la certificación de nivel inicial del Python Institute. Demuestra que entiendes los fundamentos de la programación en Python.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), 2, 'Temas clave para estudiar', '- Conceptos básicos: intérprete, sintaxis, comentarios.
- Tipos de datos, variables, operadores y conversión de tipos.
- Entrada y salida con input() y print().
- Condicionales y bucles (if, while, for, break, continue).
- Listas, tuplas y diccionarios.
- Funciones, parámetros, return y manejo básico de excepciones.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), 3, 'Consejos de preparación', '- Escribe y ejecuta código todos los días, aunque sean ejercicios cortos.
- Presta atención a la precedencia de operadores y a la división entera (//).
- Predice la salida de un programa antes de ejecutarlo.
- El curso relacionado Python Essentials 1 te da 20 % de descuento en esta certificación.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), 1, 'Sobre el examen', 'PCPP1 es una certificación de nivel profesional del Python Institute. Está dirigida a quienes ya programan con soltura y quieren demostrar conocimientos avanzados.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), 2, 'Temas clave para estudiar', '- Programación orientada a objetos avanzada: herencia, polimorfismo, métodos especiales.
- Buenas prácticas y estilo (PEP 8 y PEP 257).
- Interfaces gráficas con tkinter.
- Comunicación en red con sockets y uso de APIs REST.
- Manejo de archivos: CSV, XML, logging y configuración.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), 3, 'Consejos de preparación', '- Antes de PCPP1 se recomienda tener las bases de PCEP y PCAP.
- Construye un proyecto propio que use clases, archivos y una API.
- Lee código de otros y revisa la documentación oficial.
- El curso relacionado CS50x te da 20 % de descuento en esta certificación.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), 1, 'Sobre el examen', 'Cisco Certified Support Technician (CCST) Networking es una certificación de nivel inicial. Valida conocimientos básicos para dar soporte técnico en redes.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), 2, 'Temas clave para estudiar', '- Estándares y conceptos de red: LAN, WAN, modelos OSI y TCP/IP.
- Direccionamiento IPv4 e IPv6 y subredes básicas.
- Dispositivos de red: switches, routers y puntos de acceso.
- Cableado y medios de transmisión.
- Servicios de red: DHCP, DNS y NAT.
- Seguridad básica y solución de problemas.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), 3, 'Consejos de preparación', '- Practica con Cisco Packet Tracer.
- Aprende a calcular subredes /24, /25 y /26 a mano.
- Usa ping, ipconfig y tracert en tu propia red.
- El curso relacionado Networking Basics te da 20 % de descuento en esta certificación.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), 1, 'Sobre el examen', 'CompTIA Network+ valida habilidades para diseñar, configurar y solucionar problemas en redes cableadas e inalámbricas. Es de nivel intermedio.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), 2, 'Temas clave para estudiar', '- Conceptos de red, modelo OSI y puertos comunes.
- Implementación de redes: switching, routing y VLAN.
- Redes inalámbricas y estándares 802.11.
- Operaciones de red: monitoreo, documentación y alta disponibilidad.
- Seguridad de red y solución de problemas.'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), 3, 'Consejos de preparación', '- Memoriza los puertos más comunes (22, 53, 80, 443, 3389).
- Practica la metodología de solución de problemas paso a paso.
- Arma laboratorios con Packet Tracer o equipos reales.
- El curso relacionado Networking Essentials te da 20 % de descuento en esta certificación.');

-- Preguntas del examen de práctica
INSERT INTO preguntas (idCertificacion, pregunta, opcionA, opcionB, opcionC, opcionD, respuestaCorrecta) VALUES
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), '¿Qué significa la ''I'' de la tríada CIA?', 'Internet', 'Integridad', 'Identificación', 'Inspección', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), '¿Qué tipo de cifrado usa la misma clave para cifrar y descifrar?', 'Asimétrico', 'Hash', 'Simétrico', 'Digital', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), '¿Qué ataque engaña a la víctima con correos falsos para robar credenciales?', 'Phishing', 'DoS', 'Fuerza bruta', 'Spoofing ARP', 'A'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), 'Dar a cada usuario solo los permisos necesarios es el principio de…', 'Defensa en profundidad', 'Separación de redes', 'Mínimo privilegio', 'No repudio', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaSecurity'), '¿Qué agrega la autenticación multifactor (MFA)?', 'Una contraseña más larga', 'Más de un tipo de verificación', 'Un antivirus', 'Un firewall', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), '¿Qué herramienta reúne y analiza registros de muchos sistemas?', 'SIEM', 'Compilador', 'Hoja de cálculo', 'Router', 'A'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), '¿Qué es un playbook en ciberseguridad?', 'Un juego educativo', 'Una guía paso a paso para responder incidentes', 'Un tipo de malware', 'Un sistema operativo', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), '¿Qué marco incluye las funciones Identificar, Proteger, Detectar, Responder y Recuperar?', 'OWASP Top 10', 'ISO 9001', 'NIST CSF', 'PCI DSS', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), '¿Qué comando de Linux lista los archivos de una carpeta?', 'ls', 'cd', 'pwd', 'rm', 'A'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certGoogleCybersecurityCertificate'), 'Una alerta que parece ataque pero no lo es se llama…', 'Exploit', 'Falso positivo', 'Ransomware', 'Parche', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), '¿Qué muestra print(7 // 2)?', '3.5', '3', '4', '1', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), '¿Qué tipo de dato es True?', 'str', 'int', 'bool', 'float', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), '¿Qué método agrega un elemento al final de una lista?', 'add()', 'push()', 'insert()', 'append()', 'D'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), '¿Cuál es el primer índice de una lista en Python?', '0', '1', '-1', 'Depende de la lista', 'A'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcepCertifiedEntryLevelPythonProgrammer'), '¿Qué palabra clave se usa para definir una función?', 'function', 'def', 'func', 'define', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), '¿Qué guía define el estilo recomendado de código en Python?', 'PEP 8', 'ISO 27001', 'RFC 2616', 'ECMA-262', 'A'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), '¿Qué módulo estándar se usa para crear interfaces gráficas?', 'socket', 'tkinter', 'json', 'math', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), 'Que una subclase redefina un método de su clase padre es…', 'Encapsulamiento', 'Abstracción', 'Sobrescritura (polimorfismo)', 'Compilación', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), '¿Qué módulo permite comunicación de red a bajo nivel?', 'socket', 'csv', 'random', 'os.path', 'A'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certPcpp1CertifiedProfessionalInPythonProgramming'), '¿Qué método especial se ejecuta al crear un objeto?', '__str__', '__init__', '__del__', '__len__', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), '¿Qué dispositivo conecta redes distintas usando direcciones IP?', 'Switch', 'Router', 'Hub', 'Repetidor', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), '¿Cuántas capas tiene el modelo OSI?', '4', '5', '7', '9', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), '¿Qué protocolo asigna direcciones IP automáticamente?', 'DNS', 'DHCP', 'FTP', 'ARP', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), '¿Cuál de estas es una dirección IPv4 privada?', '8.8.8.8', '192.168.1.20', '200.10.5.1', '1.1.1.1', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certCiscoCertifiedSupportTechnicianCcstNetworking'), '¿Cuántos bits tiene una dirección IPv6?', '32', '64', '128', '256', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), '¿Qué puerto usa HTTPS por defecto?', '80', '22', '443', '53', 'C'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), '¿Qué protocolo traduce nombres de dominio a direcciones IP?', 'DNS', 'DHCP', 'SMTP', 'SNMP', 'A'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), 'Si un equipo tiene la IP 169.254.10.5, probablemente…', 'Tiene IP pública', 'No recibió dirección del DHCP', 'Usa IPv6', 'Está en una VLAN', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), '¿Qué tecnología permite que muchos equipos salgan a internet con una sola IP pública?', 'VLAN', 'NAT', 'ARP', 'VPN', 'B'),
((SELECT idCertificacion FROM certificaciones WHERE codigo = 'certComptiaNetwork'), '¿Qué comando muestra la ruta que siguen los paquetes hasta un destino?', 'ping', 'ipconfig', 'tracert / traceroute', 'nslookup', 'C');

-- Usuario administrador de prueba
-- usuario: admin   contraseña: Admin123*
INSERT INTO usuarios (usuario, clave, nombreCompleto) VALUES
('admin', '$2y$10$R4OP4H9SVh8vkDdL43/qWOpXjcrMq5.8LR60b/FF.QnHaymXRpfUC', 'Administrador Saber Plus');

-- Estudiante de prueba
-- correo: estudiante@saberplus.com   contraseña: Estudiante123*
INSERT INTO estudiantes (nombre, correo, clave) VALUES
('Estudiante de Prueba', 'estudiante@saberplus.com', '$2y$10$VlVtYss4dMSnCk4osbtuyOEqhWES4fuveh.FtbsIgJPZX/xzp4O7G');

-- ---------------------------------------------------------
-- PROCEDIMIENTOS ALMACENADOS
-- ---------------------------------------------------------
DELIMITER //

-- 1. Guarda un mensaje del formulario de contacto
CREATE PROCEDURE sp_guardarContacto(
  IN parametroNombre VARCHAR(100),
  IN parametroCorreo VARCHAR(120),
  IN parametroIdArea INT,
  IN parametroTipo VARCHAR(20),
  IN parametroNombreSugerencia VARCHAR(150),
  IN parametroMotivo VARCHAR(255),
  IN parametroComentarios TEXT
)
BEGIN
  INSERT INTO contactos (nombre, correo, idArea, tipo, nombreSugerencia, motivo, comentarios)
  VALUES (parametroNombre, parametroCorreo, parametroIdArea, parametroTipo, parametroNombreSugerencia, parametroMotivo, parametroComentarios);
END //

-- 2. Busca cursos por texto (nombre, proveedor o descripción) y por área (0 = todas)
CREATE PROCEDURE sp_buscarCursos(
  IN parametroTexto VARCHAR(100),
  IN parametroIdArea INT
)
BEGIN
  SELECT c.codigo, c.nombre, c.proveedor, c.nivel, c.descripcion, c.precio, c.precioAnterior,
         a.nombre AS area, a.color
  FROM cursos c
  INNER JOIN areas a ON a.idArea = c.idArea
  WHERE (c.nombre LIKE CONCAT('%', parametroTexto, '%') OR c.proveedor LIKE CONCAT('%', parametroTexto, '%') OR c.descripcion LIKE CONCAT('%', parametroTexto, '%'))
    AND (parametroIdArea = 0 OR c.idArea = parametroIdArea)
  ORDER BY a.idArea, c.nombre;
END //

-- 3. Registra un estudiante nuevo y devuelve su id
CREATE PROCEDURE sp_registrarEstudiante(
  IN parametroNombre VARCHAR(100),
  IN parametroCorreo VARCHAR(120),
  IN parametroClave VARCHAR(255)
)
BEGIN
  INSERT INTO estudiantes (nombre, correo, clave) VALUES (parametroNombre, parametroCorreo, parametroClave);
  SELECT LAST_INSERT_ID() AS idEstudiante;
END //

-- 4. Crea un pedido (pago simulado) y devuelve su número
CREATE PROCEDURE sp_crearPedido(
  IN parametroIdEstudiante INT,
  IN parametroTotal DECIMAL(10,2)
)
BEGIN
  INSERT INTO pedidos (idEstudiante, total) VALUES (parametroIdEstudiante, parametroTotal);
  SELECT LAST_INSERT_ID() AS idPedido;
END //

-- 5. Indica si el estudiante ya compró un curso o certificación (1 = sí, 0 = no)
CREATE PROCEDURE sp_tieneAcceso(
  IN parametroIdEstudiante INT,
  IN parametroCodigo VARCHAR(80)
)
BEGIN
  SELECT COUNT(*) > 0 AS acceso
  FROM detallePedido d
  INNER JOIN pedidos p ON p.idPedido = d.idPedido
  WHERE p.idEstudiante = parametroIdEstudiante AND d.codigo = parametroCodigo;
END //

-- 6. Lista lo que compró un estudiante (para "Mi cuenta")
CREATE PROCEDURE sp_misCompras(
  IN parametroIdEstudiante INT
)
BEGIN
  SELECT d.tipo, d.codigo, d.nombreProducto, d.precio, p.fecha, a.nombre AS area, a.color,
         (SELECT MAX(r.aprobado) FROM resultadosExamen r
            INNER JOIN certificaciones ce ON ce.idCertificacion = r.idCertificacion
            WHERE r.idEstudiante = parametroIdEstudiante AND ce.codigo = d.codigo) AS aprobado
  FROM detallePedido d
  INNER JOIN pedidos p ON p.idPedido = d.idPedido
  INNER JOIN areas a ON a.idArea = d.idArea
  WHERE p.idEstudiante = parametroIdEstudiante
  ORDER BY d.tipo DESC, p.fecha DESC;
END //

-- 7. Guarda el resultado del examen. Aprueba con 70% o más y genera el código del certificado
CREATE PROCEDURE sp_guardarResultado(
  IN parametroIdEstudiante INT,
  IN parametroIdCertificacion INT,
  IN parametroCorrectas INT,
  IN parametroTotal INT
)
BEGIN
  DECLARE valorAprobado TINYINT DEFAULT 0;
  DECLARE valorCodigo VARCHAR(20) DEFAULT NULL;

  IF parametroTotal > 0 AND parametroCorrectas * 100 / parametroTotal >= 70 THEN
    SET valorAprobado = 1;
    SET valorCodigo = CONCAT('SP-', UPPER(SUBSTRING(MD5(CONCAT(parametroIdEstudiante, '-', parametroIdCertificacion, '-', NOW(), RAND())), 1, 10)));
  END IF;

  INSERT INTO resultadosExamen (idEstudiante, idCertificacion, correctas, totalPreguntas, aprobado, codigoCertificado)
  VALUES (parametroIdEstudiante, parametroIdCertificacion, parametroCorrectas, parametroTotal, valorAprobado, valorCodigo);

  SELECT valorAprobado AS aprobado, valorCodigo AS codigoCertificado;
END //

-- 8. Reporte de ventas por área para el administrador
CREATE PROCEDURE sp_reporteVentas()
BEGIN
  SELECT a.nombre AS area,
         COUNT(d.idDetalle) AS productosVendidos,
         IFNULL(SUM(d.precio), 0) AS totalVendido
  FROM areas a
  LEFT JOIN detallePedido d ON d.idArea = a.idArea
  GROUP BY a.idArea, a.nombre
  ORDER BY totalVendido DESC, a.idArea;
END //

DELIMITER ;
