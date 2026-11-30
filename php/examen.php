<?php
session_start();
require "conexion.php";
require "funciones.php";

$codigo = $_GET["codigo"] ?? "";
verificarEstudiante("examen.php?codigo=" . $codigo);
$idEstudiante = $_SESSION["idEstudiante"];

$certificacion = consultarFila($conexion, "SELECT ce.idCertificacion, ce.codigo, ce.nombre, a.color
                            FROM certificaciones ce INNER JOIN areas a ON a.idArea = ce.idArea
                            WHERE ce.codigo = ?", "s", $codigo);

if (!$certificacion || !tieneAcceso($conexion, $idEstudiante, $certificacion["codigo"])) {
    guardarMensaje("Debes comprar la certificación para hacer el examen.", "warning");
    header("Location: certificacion.php?codigo=" . urlencode($codigo));
    exit;
}

$preguntas = consultarFilas($conexion, "SELECT idPregunta, pregunta, opcionA, opcionB, opcionC, opcionD, respuestaCorrecta
                            FROM preguntas WHERE idCertificacion = ? ORDER BY idPregunta", "i", $certificacion["idCertificacion"]);

$resultado = null;
$respuestas = [];

if ($_SERVER["REQUEST_METHOD"] == "POST" && validarCsrf()) {

    $correctas = 0;
    foreach ($preguntas as $pregunta) {
        $respuesta = $_POST["p" . $pregunta["idPregunta"]] ?? "";
        $respuestas[$pregunta["idPregunta"]] = in_array($respuesta, ["A", "B", "C", "D"]) ? $respuesta : "";
        if ($respuestas[$pregunta["idPregunta"]] == $pregunta["respuestaCorrecta"]) {
            $correctas++;
        }
    }
    $total = count($preguntas);

    $resultado = consultarFila($conexion, "CALL sp_guardarResultado(?, ?, ?, ?)", "iiii", $idEstudiante, $certificacion["idCertificacion"], $correctas, $total);
    $resultado["correctas"] = $correctas;
    $resultado["total"] = $total;
}

$tituloPagina = "Examen: " . $certificacion["nombre"];
$subtituloPagina = "Examen de práctica. Necesitas 70 % o más para aprobar.";
$colorTema = $certificacion["color"];
$colorTemaOscuro = colorOscuro($certificacion["color"]);
$paginaActual = "";
require "encabezado.php";
?>

<a class="enlaceVolver" href="certificacion.php?codigo=<?= urlencode($certificacion["codigo"]) ?>"><i class="bi bi-arrow-left"></i> Volver a la guía</a>

<?php if ($resultado): ?>
  <div class="alert <?= $resultado["aprobado"] ? "alert-success" : "alert-danger" ?> d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <strong><?= $resultado["aprobado"] ? "¡Aprobaste!" : "No aprobaste esta vez." ?></strong>
      Respondiste bien <?= $resultado["correctas"] ?> de <?= $resultado["total"] ?> preguntas.
    </div>
    <?php if ($resultado["aprobado"]): ?>
      <a class="btn btn-success" href="certificado.php?codigo=<?= urlencode($certificacion["codigo"]) ?>"><i class="bi bi-award-fill"></i> Ver certificado</a>
    <?php else: ?>
      <a class="btn btn-outline-danger" href="examen.php?codigo=<?= urlencode($certificacion["codigo"]) ?>">Intentar de nuevo</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<form action="examen.php?codigo=<?= urlencode($certificacion["codigo"]) ?>" method="post">
  <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
  <?php foreach ($preguntas as $numero => $pregunta): ?>
    <fieldset class="panelSeparado">
      <legend class="h6 fw-bold"><?= $numero + 1 ?>. <?= escaparTexto($pregunta["pregunta"]) ?></legend>
      <?php foreach (["A", "B", "C", "D"] as $letra): ?>
        <?php
          $clase = "";
          if ($resultado) {
              if ($letra == $pregunta["respuestaCorrecta"]) {
                  $clase = "opcionCorrecta";
              } elseif (($respuestas[$pregunta["idPregunta"]] ?? "") == $letra) {
                  $clase = "opcionIncorrecta";
              }
          }
        ?>
        <div class="form-check <?= $clase ?>">
          <input class="form-check-input" type="radio" name="p<?= $pregunta["idPregunta"] ?>" id="p<?= $pregunta["idPregunta"] . $letra ?>" value="<?= $letra ?>"
            <?= ($respuestas[$pregunta["idPregunta"]] ?? "") == $letra ? "checked" : "" ?> <?= $resultado ? "disabled" : "required" ?>>
          <label class="form-check-label" for="p<?= $pregunta["idPregunta"] . $letra ?>"><?= $letra ?>) <?= escaparTexto($pregunta["opcion" . $letra]) ?></label>
        </div>
      <?php endforeach; ?>
    </fieldset>
  <?php endforeach; ?>
  <?php if (!$resultado): ?>
    <button type="submit" class="btn btnOficial btn-lg"><i class="bi bi-send"></i> Enviar respuestas</button>
  <?php endif; ?>
</form>

<?php require "pie.php"; ?>
