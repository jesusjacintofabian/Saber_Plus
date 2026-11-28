<?php
session_start();
require "conexion.php";
require "funciones.php";

$codigo = $_GET["codigo"] ?? "";
verificarEstudiante("certificado.php?codigo=" . $codigo);

// Busca el primer examen aprobado del estudiante para esta certificación
$stmt = $conexion->prepare("SELECT ce.codigo, ce.nombre, ce.proveedor, a.nombre AS area, a.color,
                                   r.codigoCertificado, r.correctas, r.totalPreguntas, r.fecha, e.nombre AS estudiante
                            FROM resultadosExamen r
                            INNER JOIN certificaciones ce ON ce.idCertificacion = r.idCertificacion
                            INNER JOIN areas a ON a.idArea = ce.idArea
                            INNER JOIN estudiantes e ON e.idEstudiante = r.idEstudiante
                            WHERE r.idEstudiante = ? AND ce.codigo = ? AND r.aprobado = 1
                            ORDER BY r.fecha ASC LIMIT 1");
$stmt->bind_param("is", $_SESSION["idEstudiante"], $codigo);
$stmt->execute();
$certificado = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$certificado) {
    guardarMensaje("Primero debes aprobar el examen de práctica.", "warning");
    header("Location: certificacion.php?codigo=" . urlencode($codigo));
    exit;
}

$meses = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
$fecha = strtotime($certificado["fecha"]);
$fechaTexto = date("j", $fecha) . " de " . $meses[date("n", $fecha) - 1] . " de " . date("Y", $fecha);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Certificado | Saber Plus</title>
  <link rel="icon" type="image/svg+xml" href="../images/logoSaberPlus.svg">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../css/estilo.css">
</head>
<body class="paginaCertificado" style="--colorTema:<?= e($certificado["color"]) ?>">
  <div class="botonesCertificado">
    <a class="btn btn-outline-secondary" href="certificacion.php?codigo=<?= urlencode($certificado["codigo"]) ?>"><i class="bi bi-arrow-left"></i> Volver</a>
    <button type="button" class="btn btnOficial" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir / Guardar PDF</button>
  </div>

  <main class="certificado">
    <div class="d-flex align-items-center justify-content-center gap-2 mb-3">
      <img class="logoMarca" src="../images/logoSaberPlus.svg" alt="Logotipo de Saber Plus">
      <strong class="fs-3">Saber<span style="color:#d99a00">Plus</span></strong>
    </div>
    <p class="text-uppercase textoSuave mb-1">Certificado de aprobación</p>
    <p class="mb-2">Se otorga a</p>
    <h1 class="nombreCertificado"><?= e($certificado["estudiante"]) ?></h1>
    <p class="mb-1">por aprobar el examen de práctica de</p>
    <h2 class="h3 fw-bold" style="color:var(--colorTema)"><?= e($certificado["nombre"]) ?></h2>
    <p class="textoSuave">Área de <?= e($certificado["area"]) ?> · Resultado: <?= $certificado["correctas"] ?>/<?= $certificado["totalPreguntas"] ?></p>
    <div class="d-flex justify-content-between align-items-end mt-5 pieCertificado">
      <div class="text-start"><small class="textoSuave">Fecha</small><br><?= e($fechaTexto) ?></div>
      <div class="text-end"><small class="textoSuave">Código de verificación</small><br><strong><?= e($certificado["codigoCertificado"]) ?></strong></div>
    </div>
    <p class="small textoSuave mt-4 mb-0">Certificado simulado de Saber Plus (proyecto académico UTP – FISC). No reemplaza la certificación oficial de <?= e($certificado["proveedor"]) ?>.</p>
  </main>
</body>
</html>
