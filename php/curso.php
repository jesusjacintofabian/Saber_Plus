<?php
session_start();
require "conexion.php";
require "funciones.php";

$codigo = $_GET["codigo"] ?? "";

// Datos del curso
$stmt = $conexion->prepare("SELECT c.idCurso, c.codigo, c.nombre, c.proveedor, c.nivel, c.descripcion, c.precio, c.precioAnterior,
                                   c.urlOficial, a.nombre AS area, a.pagina, a.color
                            FROM cursos c INNER JOIN areas a ON a.idArea = c.idArea
                            WHERE c.codigo = ?");
$stmt->bind_param("s", $codigo);
$stmt->execute();
$curso = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$curso) {
    http_response_code(404);
    die("El curso no existe. <a href='../html/cursos.html'>Volver a cursos</a>");
}

// Lecciones del curso
$stmt = $conexion->prepare("SELECT orden, titulo, contenido FROM lecciones WHERE idCurso = ? ORDER BY orden");
$stmt->bind_param("i", $curso["idCurso"]);
$stmt->execute();
$lecciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ¿Ya lo compró? Solo así se ve el contenido completo
$idEstudiante = $_SESSION["idEstudiante"] ?? 0;
$acceso = tieneAcceso($conexion, $idEstudiante, $curso["codigo"]);
$enCarrito = in_array($curso["codigo"], $_SESSION["carrito"] ?? []);

$tituloPagina = $curso["nombre"];
$subtituloPagina = $curso["proveedor"] . " · " . $curso["nivel"] . " · " . $curso["area"];
$colorTema = $curso["color"];
$colorTemaOscuro = colorOscuro($curso["color"]);
$paginaActual = "";
require "encabezado.php";
?>

<a class="enlaceVolver" href="../html/<?= e($curso["pagina"]) ?>"><i class="bi bi-arrow-left"></i> Volver a <?= e($curso["area"]) ?></a>

<div class="row g-4">
  <!-- Temario -->
  <aside class="col-lg-4">
    <div class="tarjetaPes p-4 temario">
      <h2 class="h6 tituloAprenderas mt-0">Temario</h2>
      <ol class="listaTemario">
        <?php foreach ($lecciones as $l): ?>
          <li>
            <?php if ($acceso): ?>
              <a href="#leccion<?= $l["orden"] ?>"><?= e($l["titulo"]) ?></a>
            <?php else: ?>
              <span class="textoSuave"><i class="bi bi-lock-fill"></i> <?= e($l["titulo"]) ?></span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php if (count($lecciones) == 0): ?><p class="textoSuave small mb-0">El temario está en preparación.</p><?php endif; ?>
      <?php if ($acceso): ?>
        <div class="alert alert-success small mb-0 mt-3"><i class="bi bi-unlock-fill"></i> Curso desbloqueado</div>
      <?php endif; ?>
    </div>
  </aside>

  <!-- Contenido -->
  <div class="col-lg-8">
    <?php if ($acceso): ?>
      <?php foreach ($lecciones as $l): ?>
        <article class="tarjetaPes p-4 mb-3 leccion" id="leccion<?= $l["orden"] ?>">
          <small class="textoSuave">Lección <?= $l["orden"] ?></small>
          <h2 class="h4"><?= e($l["titulo"]) ?></h2>
          <?= mostrarTexto($l["contenido"]) ?>
        </article>
      <?php endforeach; ?>
      <div class="tarjetaPes p-4">
        <p class="mb-2">Este contenido es un resumen de estudio preparado por Saber Plus. Para el curso completo y su certificado oficial visita la página del proveedor.</p>
        <?php if ($curso["urlOficial"]): ?>
          <a class="btn btnIrCurso" href="<?= e($curso["urlOficial"]) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Página oficial</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="tarjetaPes p-4 bloqueado">
        <i class="bi bi-lock-fill display-5"></i>
        <h2 class="h4 mt-2">Contenido bloqueado</h2>
        <p><?= e($curso["descripcion"]) ?></p>
        <p class="textoSuave">Compra el curso para desbloquear sus <?= count($lecciones) ?> lecciones completas. El pago es una simulación: no se cobra nada.</p>
        <div class="bloquePrecio justify-content-center mb-3">
          <span class="precioActual <?= $curso["precio"] == 0 ? "precioGratis" : "" ?>"><?= formatoPrecio($curso["precio"]) ?></span>
          <?php if ($curso["precioAnterior"]): ?><span class="precioAnterior">$<?= number_format($curso["precioAnterior"], 2) ?></span><?php endif; ?>
        </div>
        <?php if ($enCarrito): ?>
          <a class="btn btnOficial btn-lg" href="carrito.php"><i class="bi bi-cart-check"></i> Ya está en tu carrito: ir a pagar</a>
        <?php else: ?>
          <form action="carrito.php" method="post">
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="codigo" value="<?= e($curso["codigo"]) ?>">
            <button type="submit" class="btn btnCarrito btn-lg"><i class="bi bi-cart-plus"></i> Añadir al carrito</button>
          </form>
        <?php endif; ?>
        <?php if (!$idEstudiante): ?>
          <p class="small mt-3 mb-0">¿Ya lo compraste? <a href="loginEstudiante.php?volver=<?= urlencode("curso.php?codigo=" . $curso["codigo"]) ?>">Inicia sesión</a></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require "pie.php"; ?>
