<?php
session_start();
require "conexion.php";
require "funciones.php";

$codigo = $_GET["codigo"] ?? "";
verificarEstudiante("examen.php?codigo=" . $codigo);
$idEstudiante = $_SESSION["idEstudiante"];

$stmt = $conexion->prepare("SELECT ce.idCertificacion, ce.codigo, ce.nombre, a.color
                            FROM certificaciones ce INNER JOIN areas a ON a.idArea = ce.idArea
                            WHERE ce.codigo = ?");
$stmt->bind_param("s", $codigo);
$stmt->execute();
$cert = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Solo puede hacer el examen quien compró la certificación
if (!$cert || !tieneAcceso($conexion, $idEstudiante, $cert["codigo"])) {
    guardarMensaje("Debes comprar la certificación para hacer el examen.", "warning");
    header("Location: certificacion.php?codigo=" . urlencode($codigo));
    exit;
}

$stmt = $conexion->prepare("SELECT idPregunta, pregunta, opcionA, opcionB, opcionC, opcionD, respuestaCorrecta
                            FROM preguntas WHERE idCertificacion = ? ORDER BY idPregunta");
$stmt->bind_param("i", $cert["idCertificacion"]);
$stmt->execute();
$preguntas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$resultado = null;
$respuestas = [];

if ($_SERVER["REQUEST_METHOD"] == "POST" && validarCsrf()) {
    // La calificación se hace en el servidor; las respuestas correctas nunca se envían al navegador antes
    $correctas = 0;
    foreach ($preguntas as $p) {
        $respuesta = $_POST["p" . $p["idPregunta"]] ?? "";
        $respuestas[$p["idPregunta"]] = in_array($respuesta, ["A", "B", "C", "D"]) ? $respuesta : "";
        if ($respuestas[$p["idPregunta"]] == $p["respuestaCorrecta"]) {
            $correctas++;
        }
    }
    $total = count($preguntas);

    // Se guarda con el procedimiento almacenado, que decide si aprobó y genera el código
    $stmt = $conexion->prepare("CALL sp_guardarResultado(?, ?, ?, ?)");
    $stmt->bind_param("iiii", $idEstudiante, $cert["idCertificacion"], $correctas, $total);
    $stmt->execute();
    $resultado = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $resultado["correctas"] = $correctas;
    $resultado["total"] = $total;
}

$tituloPagina = "Examen: " . $cert["nombre"];
$subtituloPagina = "Examen de práctica. Necesitas 70 % o más para aprobar.";
$colorTema = $cert["color"];
$colorTemaOscuro = colorOscuro($cert["color"]);
$paginaActual = "";
require "encabezado.php";
?>

<a class="enlaceVolver" href="certificacion.php?codigo=<?= urlencode($cert["codigo"]) ?>"><i class="bi bi-arrow-left"></i> Volver a la guía</a>

<?php if ($resultado): ?>
  <div class="alert <?= $resultado["aprobado"] ? "alert-success" : "alert-danger" ?> d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <strong><?= $resultado["aprobado"] ? "¡Aprobaste!" : "No aprobaste esta vez." ?></strong>
      Respondiste bien <?= $resultado["correctas"] ?> de <?= $resultado["total"] ?> preguntas.
    </div>
    <?php if ($resultado["aprobado"]): ?>
      <a class="btn btn-success" href="certificado.php?codigo=<?= urlencode($cert["codigo"]) ?>"><i class="bi bi-award-fill"></i> Ver certificado</a>
    <?php else: ?>
      <a class="btn btn-outline-danger" href="examen.php?codigo=<?= urlencode($cert["codigo"]) ?>">Intentar de nuevo</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<form action="examen.php?codigo=<?= urlencode($cert["codigo"]) ?>" method="post">
  <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
  <?php foreach ($preguntas as $n => $p): ?>
    <fieldset class="tarjetaPes p-4 mb-3">
      <legend class="h6 fw-bold"><?= $n + 1 ?>. <?= e($p["pregunta"]) ?></legend>
      <?php foreach (["A", "B", "C", "D"] as $letra): ?>
        <?php
          $clase = "";
          if ($resultado) {
              if ($letra == $p["respuestaCorrecta"]) {
                  $clase = "opcionCorrecta";
              } elseif (($respuestas[$p["idPregunta"]] ?? "") == $letra) {
                  $clase = "opcionIncorrecta";
              }
          }
        ?>
        <div class="form-check <?= $clase ?>">
          <input class="form-check-input" type="radio" name="p<?= $p["idPregunta"] ?>" id="p<?= $p["idPregunta"] . $letra ?>" value="<?= $letra ?>"
            <?= ($respuestas[$p["idPregunta"]] ?? "") == $letra ? "checked" : "" ?> <?= $resultado ? "disabled" : "required" ?>>
          <label class="form-check-label" for="p<?= $p["idPregunta"] . $letra ?>"><?= $letra ?>) <?= e($p["opcion" . $letra]) ?></label>
        </div>
      <?php endforeach; ?>
    </fieldset>
  <?php endforeach; ?>
  <?php if (!$resultado): ?>
    <button type="submit" class="btn btnOficial btn-lg"><i class="bi bi-send"></i> Enviar respuestas</button>
  <?php endif; ?>
</form>

<?php require "pie.php"; ?>
