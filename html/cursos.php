<?php
require "../php/conexion.php";
require "../php/funciones.php";
?>
<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Cursos | Saber Plus</title>
    <link href="../images/logoSaberPlus.svg" rel="icon" type="image/svg+xml"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"/>
    <link href="../css/estilo.css" rel="stylesheet"/>
  </head>
  <body style="--colorTema:#1f4e8c;--colorTemaOscuro:#14335c">
    <header class="encabezadoSitio sticky-top">
      <nav class="navbar navbar-expand-md container-xl">
        <a class="navbar-brand marcaSitio" href="index.html"><img alt="Logotipo de Saber Plus" class="logoMarca" src="../images/logoSaberPlus.svg"/><span class="nombreSitio">Saber<span class="plusMarca">Plus</span></span></a>
        <button aria-label="Abrir menú" class="navbar-toggler botonMenu" data-bs-target="#menuPrincipal" data-bs-toggle="collapse" type="button"><i class="bi bi-list"></i></button>
        <div class="collapse navbar-collapse" id="menuPrincipal">
          <ul class="navbar-nav menuPrincipal">
            <li><a class="enlaceMenu" href="index.html"><i class="bi bi-house-door"></i> Inicio</a></li>
            <li><a class="enlaceMenu paginaActual" href="cursos.php"><i class="bi bi-journal-code"></i> Cursos</a></li>
            <li><a class="enlaceMenu" href="certificaciones.html"><i class="bi bi-patch-check"></i> Certificaciones</a></li>
            <li><a class="enlaceMenu" href="contacto.html"><i class="bi bi-envelope"></i> Contacto</a></li>
            <li><a class="enlaceMenu" href="../php/buscarCursos.php"><i class="bi bi-search"></i> Buscar</a></li>
            <li><a class="enlaceMenu" href="../php/carrito.php"><i class="bi bi-cart3"></i> Carrito <span class="badge text-bg-warning contadorCarrito">0</span></a></li>
            <li><a class="enlaceMenu" href="../php/cuenta.php"><i class="bi bi-person-circle"></i> Mi cuenta</a></li>
          </ul>
        </div>
      </nav>
    </header>
    <section class="presentacionConFoto">
      <img alt="" class="fondoPresentacion" src="../images/stock/procesador.webp"/>
      <div class="contenidoPresentacion">
        <div class="textoPresentacion">
          <span class="etiquetaPresentacion"><i class="bi bi-journal-code"></i> Catálogo de cursos</span>
          <h1>Encuentra tu próximo curso.</h1>
          <p>Explora nuestros cursos de ciberseguridad, programación y redes. Aprende los fundamentos de cada área y desarrolla habilidades tecnológicas mediante lecciones organizadas para principiantes.</p>
          <div class="accionesPresentacion">
            <a class="btnOficial" href="../php/buscarCursos.php">Buscar cursos</a>
            <a class="botonClaro" href="#ciberseguridad">Ver áreas</a>
          </div>
        </div>
        <div class="panelImagen">
          <img alt="Tecnología educativa" class="imagenPresentacion" src="../images/stock/procesador.webp"/>
        </div>
      </div>
    </section>
    <main class="contenidoPrincipal">
      <nav aria-label="Áreas" class="indiceAreas">
        <a href="#ciberseguridad" style="--colorArea:#1f4e8c">Ciberseguridad</a>
        <a href="#programacion" style="--colorArea:#6a3fa0">Programación</a>
        <a href="#redes" style="--colorArea:#0f7a8a">Redes</a>
      </nav>
      <section class="seccionArea" id="ciberseguridad" style="--colorArea:#1f4e8c">
        <div class="cabeceraArea">
          <div class="grupoHorizontal">
            <span class="chipIcono"><img alt="" src="../images/iconoCiberseguridad.svg"/></span>
            <div>
              <h2 class="h4 mb-0">Ciberseguridad</h2>
              <p class="mb-0 textoSuave">Programas introductorios de Saber Plus para entender amenazas, hábitos seguros y roles del área.</p>
            </div>
          </div>
          <a class="btnVerTodos" href="cursosCiberseguridad.php">Ver área completa <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="barraVisualArea">
          <img alt="Centro de operaciones de seguridad" decoding="async" loading="lazy" src="../images/stock/SOC.webp"/>
          <div class="contenidoBarra">
            <h3>Fundamentos de seguridad digital</h3>
            <p>Ideal para estudiantes que quieren iniciar una ruta de aprendizaje en seguridad digital sin sentirse perdidos.</p>
          </div>
        </div>
        <div class="rejillaDos">
          <?php mostrarTarjetasCursos($conexion, 1, ["cursoIntroductionToCybersecurity" => "ciberseguridad.webp", "cursoFoundationsOfCybersecurity" => "seguridad.webp"], "ciberseguridad.webp"); ?>
        </div>
      </section>
      <section class="seccionArea" id="programacion" style="--colorArea:#6a3fa0">
        <div class="cabeceraArea">
          <div class="grupoHorizontal">
            <span class="chipIcono"><img alt="" src="../images/iconoProgramacion.svg"/></span>
            <div>
              <h2 class="h4 mb-0">Programación</h2>
              <p class="mb-0 textoSuave">Cursos de Saber Plus para desarrollar lógica, pensamiento computacional y dominio inicial de Python.</p>
            </div>
          </div>
          <a class="btnVerTodos" href="cursosProgramacion.php">Ver área completa <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="barraVisualArea">
          <img alt="Código en pantalla" decoding="async" loading="lazy" src="../images/stock/codigo2.webp"/>
          <div class="contenidoBarra">
            <h3>De cero a una base sólida</h3>
            <p>Aprende los principios de la programación mediante conceptos y ejemplos de código.</p>
          </div>
        </div>
        <div class="rejillaDos">
          <?php mostrarTarjetasCursos($conexion, 2, ["cursoCs50xIntroductionToComputerScience" => "codigo.webp", "cursoPythonEssentials1" => "codigo2.webp"], "codigo.webp"); ?>
        </div>
      </section>
      <section class="seccionArea" id="redes" style="--colorArea:#0f7a8a">
        <div class="cabeceraArea">
          <div class="grupoHorizontal">
            <span class="chipIcono"><img alt="" src="../images/iconoRedes.svg"/></span>
            <div>
              <h2 class="h4 mb-0">Redes</h2>
              <p class="mb-0 textoSuave">Programas de Saber Plus para comprender conectividad, dispositivos, direccionamiento y soporte básico.</p>
            </div>
          </div>
          <a class="btnVerTodos" href="cursosRedes.php">Ver área completa <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="barraVisualArea">
          <img alt="Cableado de red" decoding="async" loading="lazy" src="../images/stock/redes4.webp"/>
          <div class="contenidoBarra">
            <h3>Conectividad explicada paso a paso</h3>
            <p>Una línea ideal para quienes quieren comprender cómo se comunican los equipos y cómo brindar soporte.</p>
          </div>
        </div>
        <div class="rejillaDos">
          <?php mostrarTarjetasCursos($conexion, 3, ["cursoNetworkingBasics" => "redes.webp", "cursoNetworkingEssentials" => "redes3.webp"], "redes.webp"); ?>
        </div>
      </section>
    </main>
    <footer class="pieDePagina">
      <div class="container-xl">
        <div class="filaPie">
          <div class="bloquePie">
            <span class="marcaPie"><img alt="" class="logoMarca" src="../images/logoSaberPlus.svg"/><strong class="nombreMarcaPie">Saber<span class="plusMarca">Plus</span></strong></span><small>Cursos de tecnología.</small><small><a class="enlacePie" href="../php/admin.php?vista=ingresar"><i class="bi bi-person-lock"></i> Administrador</a></small>
          </div>
          <div class="bloquePie">
            <h4>Contacto</h4>
            <ul class="listaPie">
              <li><i class="bi bi-telephone"></i> +507 6123-4567</li>
              <li><i class="bi bi-envelope"></i> info@saberplus.com</li>
              <li><i class="bi bi-geo-alt"></i> Ciudad de Panamá, Panamá</li>
            </ul>
          </div>
          <div class="bloquePie">
            <h4>Integrantes</h4>
            <ul class="listaPie">
              <li>Mendoza Luis, 20-23-7674</li>
              <li>Jacinto Jesús, 20-58-9524</li>
              <li>Ivaneth Hacock, 3-760-2486</li>
            </ul>
          </div>
        </div>
      </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/carrito.js"></script>
</body>
</html>
