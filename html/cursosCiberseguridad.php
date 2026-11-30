<?php
require "../php/conexion.php";
require "../php/funciones.php";
?>
<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Ciberseguridad | Saber Plus</title>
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
      <img alt="" class="fondoPresentacion" src="../images/stock/seguridad.webp"/>
      <div class="contenidoPresentacion">
        <div class="textoPresentacion">
          <span class="etiquetaPresentacion"><i class="bi bi-layers"></i> Área de Ciberseguridad</span>
          <h1>Ciberseguridad con enfoque Saber Plus</h1>
          <p>Fortalece la base del estudiante con contenido claro, visual y orientado a seguridad digital.</p>
          <div class="accionesPresentacion">
            <a class="btnOficial" href="cursos.php">Ver todo el catálogo</a>
            <a class="botonClaro" href="../php/buscarCursos.php">Buscar cursos</a>
          </div>
        </div>
        <div class="panelImagen">
          <img alt="Ciberseguridad" class="imagenPresentacion" src="../images/stock/seguridad.webp"/>
        </div>
      </div>
    </section>
    <main class="contenidoPrincipal">
      <section class="seccionBloque">
        <div class="bloquePromocional">
          <div>
            <h2 class="h3">¿Qué aprenderás?</h2>
            <p class="textoSuave">Aprende a identificar amenazas digitales, proteger datos y comprender las tareas de un analista de seguridad.</p>
            <ul class="listaPuntos textoSuave">
              <li>Amenazas y buenas prácticas de seguridad.</li>
              <li>Protección de información y privacidad.</li>
              <li>Fundamentos del análisis de seguridad.</li>
            </ul>
          </div>
          <div class="bannerVisual">
            <img alt="Ciberseguridad" decoding="async" loading="lazy" src="../images/stock/ciberseguridad.webp"/>
          </div>
        </div>
      </section>
      <section class="seccionBloque">
        <div class="tituloSeccion">
          <div>
            <h2>Programas disponibles</h2>
            <p>Selecciona tu curso y comienza a aprender.</p>
          </div>
        </div>
        <div class="rejillaDosAmplia">
          <?php mostrarTarjetasCursos($conexion, 1, ["cursoIntroductionToCybersecurity" => "SOC.webp", "cursoFoundationsOfCybersecurity" => "forense.webp"], "ciberseguridad.webp"); ?>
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
