<?php
session_start();
require "conexion.php";
require "funciones.php";

$codigo = $_GET["codigo"] ?? "";

$certificacion = consultarFila($conexion, "SELECT ce.idCertificacion, ce.codigo, ce.nombre, ce.proveedor, ce.nivel, ce.precio,
                                   cu.codigo AS codigoCurso, cu.nombre AS nombreCurso, a.nombre AS area, a.color
                            FROM certificaciones ce
                            INNER JOIN areas a ON a.idArea = ce.idArea
                            LEFT JOIN cursos cu ON cu.idCurso = ce.idCursoRelacionado
                            WHERE ce.codigo = ?", "s", $codigo);

if (!$certificacion) {
    http_response_code(404);
    die("La certificación no existe. <a href='../html/certificaciones.html'>Volver</a>");
}

$guia = consultarFilas($conexion, "SELECT orden, titulo, contenido FROM guias WHERE idCertificacion = ? ORDER BY orden", "i", $certificacion["idCertificacion"]);

$idEstudiante = $_SESSION["idEstudiante"] ?? 0;
$acceso = tieneAcceso($conexion, $idEstudiante, $certificacion["codigo"]);
$enCarrito = in_array($certificacion["codigo"], $_SESSION["carrito"] ?? []);

$intentos = [];
if ($acceso) {
    $intentos = consultarFilas($conexion, "SELECT correctas, totalPreguntas, aprobado, fecha FROM resultadosExamen
                                WHERE idEstudiante = ? AND idCertificacion = ? ORDER BY fecha DESC", "ii", $idEstudiante, $certificacion["idCertificacion"]);
}
$aprobado = count(array_filter($intentos, fn($intento) => $intento["aprobado"] == 1)) > 0;

$conDescuento = $certificacion["codigoCurso"] && (in_array($certificacion["codigoCurso"], $_SESSION["carrito"] ?? []) || tieneAcceso($conexion, $idEstudiante, $certificacion["codigoCurso"]));

$tituloPagina = $certificacion["nombre"];
$subtituloPagina = $certificacion["proveedor"] . " · " . $certificacion["nivel"] . " · " . $certificacion["area"];
$colorTema = $certificacion["color"];
$colorTemaOscuro = colorOscuro($certificacion["color"]);
$paginaActual = "";
require "encabezado.php";
?>

<a class="enlaceVolver" href="../html/certificaciones.html"><i class="bi bi-arrow-left"></i> Volver a Certificaciones</a>

<?php if ($acceso): ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <h2 class="h4 mb-3"><i class="bi bi-book"></i> Guía de estudio</h2>
      <?php foreach ($guia as $seccionGuia): ?>
        <article class="panelLeccion">
          <h3 class="h5"><?= escaparTexto($seccionGuia["titulo"]) ?></h3>
          <?= mostrarTexto($seccionGuia["contenido"]) ?>
        </article>
      <?php endforeach; ?>
    </div>
    <aside class="col-lg-4">
      <div class="panelSeparado">
        <h2 class="h5"><i class="bi bi-pencil-square"></i> Examen de práctica</h2>
        <p class="small textoSuave">5 preguntas de opción múltiple. Apruebas con 70 % o más y obtienes tu certificado de Saber Plus.</p>
        <a class="btn btnOficial w-100" href="examen.php?codigo=<?= urlencode($certificacion["codigo"]) ?>"><?= count($intentos) > 0 ? "Volver a intentar" : "Empezar examen" ?></a>
        <?php if (count($intentos) > 0): ?>
          <h3 class="h6 mt-3">Tus intentos</h3>
          <ul class="list-unstyled small mb-0">
            <?php foreach ($intentos as $intento): ?>
              <li><?= escaparTexto(date("d/m/Y H:i", strtotime($intento["fecha"]))) ?> – <?= $intento["correctas"] ?>/<?= $intento["totalPreguntas"] ?>
                <?= $intento["aprobado"] ? '<span class="text-success fw-bold">Aprobado</span>' : '<span class="text-danger">No aprobado</span>' ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <div class="panel">
        <h2 class="h5"><i class="bi bi-award"></i> Certificado</h2>
        <?php if ($aprobado): ?>
          <p class="small">¡Felicidades! Ya puedes ver e imprimir tu certificado.</p>
          <a class="btn btnCarrito w-100" href="certificado.php?codigo=<?= urlencode($certificacion["codigo"]) ?>"><i class="bi bi-award-fill"></i> Ver certificado</a>
        <?php else: ?>
          <p class="small textoSuave mb-0"><i class="bi bi-lock-fill"></i> Se desbloquea al aprobar el examen.</p>
        <?php endif; ?>
      </div>
    </aside>
  </div>
<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="panel">
        <h2 class="h5">Qué incluye al comprarla</h2>
        <ul class="listaIncluye">
          <li><i class="bi bi-book"></i> Guía de estudio con <?= count($guia) ?> secciones</li>
          <li><i class="bi bi-pencil-square"></i> Examen de práctica con calificación inmediata</li>
          <li><i class="bi bi-award"></i> Certificado de Saber Plus con tu nombre al aprobar</li>
        </ul>
        <h3 class="h6 tituloAprenderas">Temas de la guía</h3>
        <ol class="listaTemario">
          <?php foreach ($guia as $seccionGuia): ?>
            <li><span class="textoSuave"><i class="bi bi-lock-fill"></i> <?= escaparTexto($seccionGuia["titulo"]) ?></span></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="panelBloqueado">
        <i class="bi bi-lock-fill display-5"></i>
        <h2 class="h4 mt-2">Contenido bloqueado</h2>
        <div class="bloquePrecio justify-content-center mb-2">
          <?php if ($conDescuento): ?>
            <span class="precioActual"><?= formatoPrecio(round($certificacion["precio"] * 0.8, 2)) ?></span>
            <span class="precioAnterior"><?= formatoPrecio($certificacion["precio"]) ?></span><span class="etiquetaOferta">-20%</span>
          <?php else: ?>
            <span class="precioActual <?= $certificacion["precio"] == 0 ? "precioGratis" : "" ?>"><?= formatoPrecio($certificacion["precio"]) ?></span>
          <?php endif; ?>
        </div>
        <?php if ($certificacion["nombreCurso"]): ?>
          <p class="small estadoDescuento <?= $conDescuento ? "conDescuento" : "" ?>">
            <i class="bi bi-tag-fill"></i> 20 % de descuento si tienes o llevas el curso «<?= escaparTexto($certificacion["nombreCurso"]) ?>».
          </p>
        <?php endif; ?>
        <p class="small textoSuave">El pago es una simulación: no se cobra nada.</p>
        <?php if ($enCarrito): ?>
          <a class="btn btnOficial btn-lg" href="carrito.php"><i class="bi bi-cart-check"></i> Ya está en tu carrito: ir a pagar</a>
        <?php else: ?>
          <form action="carrito.php" method="post">
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="codigo" value="<?= escaparTexto($certificacion["codigo"]) ?>">
            <button type="submit" class="btn btnCarrito btn-lg"><i class="bi bi-cart-plus"></i> Añadir al carrito</button>
          </form>
        <?php endif; ?>
        <?php if (!$idEstudiante): ?>
          <p class="small mt-3 mb-0">¿Ya la compraste? <a href="cuenta.php?vista=ingresar&volver=<?= urlencode("certificacion.php?codigo=" . $certificacion["codigo"]) ?>">Inicia sesión</a></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require "pie.php"; ?>
