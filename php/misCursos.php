<?php
session_start();
require "conexion.php";
require "funciones.php";
verificarEstudiante("misCursos.php");

// Compras del estudiante (procedimiento almacenado)
$stmt = $conexion->prepare("CALL sp_misCompras(?)");
$stmt->bind_param("i", $_SESSION["idEstudiante"]);
$stmt->execute();
$compras = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$cursos = array_filter($compras, fn($c) => $c["tipo"] == "curso");
$certificaciones = array_filter($compras, fn($c) => $c["tipo"] == "certificacion");

$tituloPagina = "Mi cuenta";
$subtituloPagina = "Hola, " . $_SESSION["nombreEstudiante"] . ". Aquí están tus cursos y certificaciones.";
$colorTema = "#2f6b3f";
$colorTemaOscuro = "#1d4528";
$paginaActual = "cuenta";
require "encabezado.php";
?>

<div class="d-flex justify-content-end mb-3">
  <a class="btn btn-outline-secondary" href="salirEstudiante.php"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
</div>

<h2 class="h4 mb-3"><i class="bi bi-journal-code"></i> Mis cursos</h2>
<?php if (count($cursos) == 0): ?>
  <div class="tarjetaPes p-4 mb-4 textoSuave">Todavía no tienes cursos. <a href="../html/cursos.html">Ver cursos</a></div>
<?php else: ?>
  <div class="row g-3 mb-4">
    <?php foreach ($cursos as $c): ?>
    <div class="col-md-6 col-xl-4">
      <article class="tarjetaPes p-4 h-100 d-flex flex-column" style="--colorArea:<?= e($c["color"]) ?>">
        <span class="etiquetaNivel" style="background:<?= e($c["color"]) ?>; align-self:flex-start"><?= e($c["area"]) ?></span>
        <h3 class="h5 mt-3 flex-grow-1"><?= e($c["nombreProducto"]) ?></h3>
        <small class="textoSuave mb-3">Comprado el <?= e(date("d/m/Y", strtotime($c["fecha"]))) ?></small>
        <a class="btn btnOficial" href="curso.php?codigo=<?= urlencode($c["codigo"]) ?>"><i class="bi bi-play-circle"></i> Entrar al curso</a>
      </article>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h2 class="h4 mb-3"><i class="bi bi-patch-check"></i> Mis certificaciones</h2>
<?php if (count($certificaciones) == 0): ?>
  <div class="tarjetaPes p-4 textoSuave">Todavía no tienes certificaciones. <a href="../html/certificaciones.html">Ver certificaciones</a></div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($certificaciones as $c): ?>
    <div class="col-md-6 col-xl-4">
      <article class="tarjetaPes p-4 h-100 d-flex flex-column" style="--colorArea:<?= e($c["color"]) ?>">
        <span class="etiquetaNivel" style="background:<?= e($c["color"]) ?>; align-self:flex-start"><?= e($c["area"]) ?></span>
        <h3 class="h5 mt-3 flex-grow-1"><?= e($c["nombreProducto"]) ?></h3>
        <small class="mb-3 <?= $c["aprobado"] ? "estadoDescuento conDescuento" : "textoSuave" ?>">
          <?= $c["aprobado"] ? '<i class="bi bi-award-fill"></i> Examen aprobado' : "Examen pendiente" ?>
        </small>
        <a class="btn btnOficial" href="certificacion.php?codigo=<?= urlencode($c["codigo"]) ?>"><i class="bi bi-book"></i> Ver guía y examen</a>
      </article>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require "pie.php"; ?>
