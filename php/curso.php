<?php
session_start();
require "conexion.php";
require "funciones.php";

$codigo = $_GET["codigo"] ?? "";

$curso = consultarFila($conexion, "SELECT c.idCurso, c.codigo, c.nombre, c.proveedor, c.nivel, c.descripcion, c.precio, c.precioAnterior,
                                   c.urlOficial, a.nombre AS area, a.pagina, a.color
                            FROM cursos c INNER JOIN areas a ON a.idArea = c.idArea
                            WHERE c.codigo = ?", "s", $codigo);

if (!$curso) {
    http_response_code(404);
    die("El curso no existe. <a href='../html/cursos.php'>Volver a cursos</a>");
}

$lecciones = consultarFilas($conexion, "SELECT orden, titulo, contenido FROM lecciones WHERE idCurso = ? ORDER BY orden", "i", $curso["idCurso"]);

$idEstudiante = $_SESSION["idEstudiante"] ?? 0;
$acceso = tieneAcceso($conexion, $idEstudiante, $curso["codigo"]);
$enCarrito = in_array($curso["codigo"], $_SESSION["carrito"] ?? []);

$tituloPagina = $curso["nombre"];
$subtituloPagina = $curso["nivel"] . " · " . $curso["area"] . " · " . $curso["proveedor"];
$colorTema = $curso["color"];
$colorTemaOscuro = colorOscuro($curso["color"]);
$paginaActual = "";
require "encabezado.php";
?>

<a class="enlaceVolver" href="../html/<?= escaparTexto($curso["pagina"]) ?>"><i class="bi bi-arrow-left"></i> Volver a <?= escaparTexto($curso["area"]) ?></a>

<div class="row g-4">
  <!-- Temario -->
  <aside class="col-lg-4">
    <div class="tarjetaPes p-4 temario">
      <h2 class="h6 tituloAprenderas mt-0">Temario</h2>
      <ol class="listaTemario">
        <?php foreach ($lecciones as $leccion): ?>
          <li>
            <?php if ($acceso): ?>
              <a href="#leccion<?= $leccion["orden"] ?>"><?= escaparTexto($leccion["titulo"]) ?></a>
            <?php else: ?>
              <span class="textoSuave"><i class="bi bi-lock-fill"></i> <?= escaparTexto($leccion["titulo"]) ?></span>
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
      <?php foreach ($lecciones as $leccion): ?>
        <article class="panelLeccion" id="leccion<?= $leccion["orden"] ?>">
          <small class="textoSuave">Lección <?= $leccion["orden"] ?></small>
          <h2 class="h4"><?= escaparTexto($leccion["titulo"]) ?></h2>
          <?= mostrarTexto($leccion["contenido"]) ?>
        </article>
      <?php endforeach; ?>
      <div class="panel">
        <?php if ($curso["urlOficial"]): ?>
          <p class="mb-2">Este contenido es un resumen de estudio preparado por Saber Plus. Si quieres consultar una referencia externa adicional, puedes abrir la página oficial relacionada.</p>
          <a class="btnIrCurso" href="<?= escaparTexto($curso["urlOficial"]) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Página de referencia</a>
        <?php else: ?>
          <p class="mb-0">Repasa las lecciones de este curso cuando lo necesites desde tu cuenta de Saber Plus.</p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="panelBloqueado">
        <i class="bi bi-lock-fill display-5"></i>
        <h2 class="h4 mt-2">Contenido bloqueado</h2>
        <p><?= escaparTexto($curso["descripcion"]) ?></p>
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
            <input type="hidden" name="codigo" value="<?= escaparTexto($curso["codigo"]) ?>">
            <button type="submit" class="btn btnCarrito btn-lg"><i class="bi bi-cart-plus"></i> Añadir al carrito</button>
          </form>
        <?php endif; ?>
        <?php if (!$idEstudiante): ?>
          <p class="small mt-3 mb-0">¿Ya lo compraste? <a href="cuenta.php?vista=ingresar&volver=<?= urlencode("curso.php?codigo=" . $curso["codigo"]) ?>">Inicia sesión</a></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require "pie.php"; ?>
