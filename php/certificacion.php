<?php
session_start();
require "conexion.php";
require "funciones.php";

$codigo = $_GET["codigo"] ?? "";

// Datos de la certificación y su curso relacionado
$stmt = $conexion->prepare("SELECT ce.idCertificacion, ce.codigo, ce.nombre, ce.proveedor, ce.nivel, ce.precio,
                                   cu.codigo AS codigoCurso, cu.nombre AS nombreCurso, a.nombre AS area, a.color
                            FROM certificaciones ce
                            INNER JOIN areas a ON a.idArea = ce.idArea
                            LEFT JOIN cursos cu ON cu.idCurso = ce.idCursoRelacionado
                            WHERE ce.codigo = ?");
$stmt->bind_param("s", $codigo);
$stmt->execute();
$cert = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cert) {
    http_response_code(404);
    die("La certificación no existe. <a href='../html/certificaciones.html'>Volver</a>");
}

// Guía de estudio
$stmt = $conexion->prepare("SELECT orden, titulo, contenido FROM guias WHERE idCertificacion = ? ORDER BY orden");
$stmt->bind_param("i", $cert["idCertificacion"]);
$stmt->execute();
$guia = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$idEstudiante = $_SESSION["idEstudiante"] ?? 0;
$acceso = tieneAcceso($conexion, $idEstudiante, $cert["codigo"]);
$enCarrito = in_array($cert["codigo"], $_SESSION["carrito"] ?? []);

// Intentos del examen del estudiante
$intentos = [];
if ($acceso) {
    $stmt = $conexion->prepare("SELECT correctas, totalPreguntas, aprobado, fecha FROM resultadosExamen
                                WHERE idEstudiante = ? AND idCertificacion = ? ORDER BY fecha DESC");
    $stmt->bind_param("ii", $idEstudiante, $cert["idCertificacion"]);
    $stmt->execute();
    $intentos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
$aprobado = count(array_filter($intentos, fn($i) => $i["aprobado"] == 1)) > 0;

// Descuento: si tiene o lleva el curso relacionado
$conDescuento = $cert["codigoCurso"] && (in_array($cert["codigoCurso"], $_SESSION["carrito"] ?? []) || tieneAcceso($conexion, $idEstudiante, $cert["codigoCurso"]));

$tituloPagina = $cert["nombre"];
$subtituloPagina = $cert["proveedor"] . " · " . $cert["nivel"] . " · " . $cert["area"];
$colorTema = $cert["color"];
$colorTemaOscuro = colorOscuro($cert["color"]);
$paginaActual = "";
require "encabezado.php";
?>

<a class="enlaceVolver" href="../html/certificaciones.html"><i class="bi bi-arrow-left"></i> Volver a Certificaciones</a>

<?php if ($acceso): ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <h2 class="h4 mb-3"><i class="bi bi-book"></i> Guía de estudio</h2>
      <?php foreach ($guia as $g): ?>
        <article class="tarjetaPes p-4 mb-3 leccion">
          <h3 class="h5"><?= e($g["titulo"]) ?></h3>
          <?= mostrarTexto($g["contenido"]) ?>
        </article>
      <?php endforeach; ?>
    </div>
    <aside class="col-lg-4">
      <div class="tarjetaPes p-4 mb-3">
        <h2 class="h5"><i class="bi bi-pencil-square"></i> Examen de práctica</h2>
        <p class="small textoSuave">5 preguntas de opción múltiple. Apruebas con 70 % o más y obtienes tu certificado de Saber Plus.</p>
        <a class="btn btnOficial w-100" href="examen.php?codigo=<?= urlencode($cert["codigo"]) ?>"><?= count($intentos) > 0 ? "Volver a intentar" : "Empezar examen" ?></a>
        <?php if (count($intentos) > 0): ?>
          <h3 class="h6 mt-3">Tus intentos</h3>
          <ul class="list-unstyled small mb-0">
            <?php foreach ($intentos as $i): ?>
              <li><?= e(date("d/m/Y H:i", strtotime($i["fecha"]))) ?> – <?= $i["correctas"] ?>/<?= $i["totalPreguntas"] ?>
                <?= $i["aprobado"] ? '<span class="text-success fw-bold">Aprobado</span>' : '<span class="text-danger">No aprobado</span>' ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <div class="tarjetaPes p-4">
        <h2 class="h5"><i class="bi bi-award"></i> Certificado</h2>
        <?php if ($aprobado): ?>
          <p class="small">¡Felicidades! Ya puedes ver e imprimir tu certificado.</p>
          <a class="btn btnCarrito w-100" href="certificado.php?codigo=<?= urlencode($cert["codigo"]) ?>"><i class="bi bi-award-fill"></i> Ver certificado</a>
        <?php else: ?>
          <p class="small textoSuave mb-0"><i class="bi bi-lock-fill"></i> Se desbloquea al aprobar el examen.</p>
        <?php endif; ?>
      </div>
    </aside>
  </div>
<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="tarjetaPes p-4">
        <h2 class="h5">Qué incluye al comprarla</h2>
        <ul class="listaIncluye">
          <li><i class="bi bi-book"></i> Guía de estudio con <?= count($guia) ?> secciones</li>
          <li><i class="bi bi-pencil-square"></i> Examen de práctica con calificación inmediata</li>
          <li><i class="bi bi-award"></i> Certificado de Saber Plus con tu nombre al aprobar</li>
        </ul>
        <h3 class="h6 tituloAprenderas">Temas de la guía</h3>
        <ol class="listaTemario">
          <?php foreach ($guia as $g): ?>
            <li><span class="textoSuave"><i class="bi bi-lock-fill"></i> <?= e($g["titulo"]) ?></span></li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="tarjetaPes p-4 bloqueado">
        <i class="bi bi-lock-fill display-5"></i>
        <h2 class="h4 mt-2">Contenido bloqueado</h2>
        <div class="bloquePrecio justify-content-center mb-2">
          <?php if ($conDescuento): ?>
            <span class="precioActual"><?= formatoPrecio(round($cert["precio"] * 0.8, 2)) ?></span>
            <span class="precioAnterior"><?= formatoPrecio($cert["precio"]) ?></span><span class="etiquetaOferta">-20%</span>
          <?php else: ?>
            <span class="precioActual <?= $cert["precio"] == 0 ? "precioGratis" : "" ?>"><?= formatoPrecio($cert["precio"]) ?></span>
          <?php endif; ?>
        </div>
        <?php if ($cert["nombreCurso"]): ?>
          <p class="small estadoDescuento <?= $conDescuento ? "conDescuento" : "" ?>">
            <i class="bi bi-tag-fill"></i> 20 % de descuento si tienes o llevas el curso «<?= e($cert["nombreCurso"]) ?>».
          </p>
        <?php endif; ?>
        <p class="small textoSuave">El pago es una simulación: no se cobra nada.</p>
        <?php if ($enCarrito): ?>
          <a class="btn btnOficial btn-lg" href="carrito.php"><i class="bi bi-cart-check"></i> Ya está en tu carrito: ir a pagar</a>
        <?php else: ?>
          <form action="carrito.php" method="post">
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="codigo" value="<?= e($cert["codigo"]) ?>">
            <button type="submit" class="btn btnCarrito btn-lg"><i class="bi bi-cart-plus"></i> Añadir al carrito</button>
          </form>
        <?php endif; ?>
        <?php if (!$idEstudiante): ?>
          <p class="small mt-3 mb-0">¿Ya la compraste? <a href="loginEstudiante.php?volver=<?= urlencode("certificacion.php?codigo=" . $cert["codigo"]) ?>">Inicia sesión</a></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require "pie.php"; ?>
