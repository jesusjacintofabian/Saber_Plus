<?php
session_start();
$vista = $_GET["vista"] ?? "";
if ($vista != "salir") {
    require "conexion.php";
    require "funciones.php";
}

if ($vista == "ingresar") {
$volver = destinoSeguro($_GET["volver"] ?? ($_POST["volver"] ?? "cuenta.php"));

if (isset($_SESSION["idEstudiante"])) {
    header("Location: " . $volver);
    exit;
}

$error = "";
$correo = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";

    if (!validarCsrf()) {
        $error = "La sesión expiró, intenta de nuevo.";
    } elseif ($correo == "" || $clave == "") {
        $error = "Escribe tu correo y tu contraseña.";
    } else {

        $datos = consultarFila($conexion, "SELECT idEstudiante, nombre, clave FROM estudiantes WHERE correo = ?", "s", $correo);

        if ($datos && password_verify($clave, $datos["clave"])) {
            session_regenerate_id(true);
            $_SESSION["idEstudiante"] = $datos["idEstudiante"];
            $_SESSION["nombreEstudiante"] = $datos["nombre"];
            header("Location: " . $volver);
            exit;
        }
        $error = "Correo o contraseña incorrectos.";
    }
}

$tituloPagina = "Ingresar";
$subtituloPagina = "Inicia sesión para pagar y ver tus cursos y certificaciones.";
$colorTema = "#2f6b3f";
$colorTemaOscuro = "#1d4528";
$paginaActual = "cuenta";
require "encabezado.php";
?>
<div class="centrarContenido">
  <form action="cuenta.php?vista=ingresar" method="post" class="formularioSugerencias formularioLogin">
    <div class="text-center mb-3"><i class="bi bi-mortarboard display-5" style="color:var(--colorTema)"></i>
</div>
    <?php if ($error != ""): ?>
      <div class="alert alert-danger"><?= escaparTexto($error) ?></div>
    <?php endif; ?>
    <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
    <input type="hidden" name="volver" value="<?= escaparTexto($volver) ?>">
    <div class="mb-3">
      <label for="correo" class="form-label">Correo electrónico</label>
      <input type="email" class="form-control" id="correo" name="correo" maxlength="120" value="<?= escaparTexto($correo) ?>" required autofocus>
    </div>
    <div class="mb-3">
      <label for="clave" class="form-label">Contraseña</label>
      <input type="password" class="form-control" id="clave" name="clave" required>
    </div>
    <button type="submit" class="btn btnOficial w-100">Iniciar sesión</button>
    <p class="text-center small mt-3 mb-0">¿No tienes cuenta? <a href="cuenta.php?vista=registro&volver=<?= urlencode($volver) ?>">Regístrate</a></p>
  </form>
</div>
<?php require "pie.php"; ?>

<?php

    exit;
}

if ($vista == "registro") {
$volver = destinoSeguro($_GET["volver"] ?? ($_POST["volver"] ?? "cuenta.php"));
$errores = [];
$nombre = "";
$correo = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";
    $confirmacionClave = $_POST["clave2"] ?? "";

    if (!validarCsrf()) {
        $errores[] = "La sesión expiró, intenta de nuevo.";
    }
    if ($nombre == "" || strlen($nombre) > 100) {
        $errores[] = "Escribe tu nombre completo (máximo 100 caracteres).";
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
        $errores[] = "El correo electrónico no es válido.";
    }
    if (strlen($clave) < 8) {
        $errores[] = "La contraseña debe tener al menos 8 caracteres.";
    }
    if ($clave != $confirmacionClave) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    if (count($errores) == 0) {
        $consulta = $conexion->prepare("SELECT idEstudiante FROM estudiantes WHERE correo = ?");
        $consulta->bind_param("s", $correo);
        $consulta->execute();
        if ($consulta->get_result()->fetch_assoc()) {
            $errores[] = "Ya existe una cuenta con ese correo. Inicia sesión.";
        }
        $consulta->close();
    }

    if (count($errores) == 0) {

        $claveHasheada = password_hash($clave, PASSWORD_DEFAULT);
        $fila = consultarFila($conexion, "CALL sp_registrarEstudiante(?, ?, ?)", "sss", $nombre, $correo, $claveHasheada);

        session_regenerate_id(true);
        $_SESSION["idEstudiante"] = $fila["idEstudiante"];
        $_SESSION["nombreEstudiante"] = $nombre;
        guardarMensaje("¡Bienvenido a Saber Plus, " . $nombre . "! Tu cuenta fue creada.");
        header("Location: " . $volver);
        exit;
    }
}

$tituloPagina = "Crear cuenta";
$subtituloPagina = "Regístrate para comprar cursos y certificaciones y tenerlos siempre en Mi cuenta.";
$colorTema = "#2f6b3f";
$colorTemaOscuro = "#1d4528";
$paginaActual = "cuenta";
require "encabezado.php";
?>
<div class="centrarContenido">
  <form action="cuenta.php?vista=registro" method="post" class="formularioSugerencias formularioLogin">
    <?php if (count($errores) > 0): ?>
      <div class="alert alert-danger"><?php foreach ($errores as $error): ?><div><?= escaparTexto($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
    <input type="hidden" name="volver" value="<?= escaparTexto($volver) ?>">
    <div class="mb-3">
      <label for="nombre" class="form-label">Nombre completo</label>
      <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" value="<?= escaparTexto($nombre) ?>" required>
    </div>
    <div class="mb-3">
      <label for="correo" class="form-label">Correo electrónico</label>
      <input type="email" class="form-control" id="correo" name="correo" maxlength="120" value="<?= escaparTexto($correo) ?>" required>
    </div>
    <div class="mb-3">
      <label for="clave" class="form-label">Contraseña (mínimo 8 caracteres)</label>
      <input type="password" class="form-control" id="clave" name="clave" minlength="8" required>
    </div>
    <div class="mb-3">
      <label for="clave2" class="form-label">Repite la contraseña</label>
      <input type="password" class="form-control" id="clave2" name="clave2" minlength="8" required>
    </div>
    <button type="submit" class="btn btnOficial w-100">Crear cuenta</button>
    <p class="text-center small mt-3 mb-0">¿Ya tienes cuenta? <a href="cuenta.php?vista=ingresar&volver=<?= urlencode($volver) ?>">Inicia sesión</a></p>
  </form>
</div>
<?php require "pie.php"; ?>

<?php

    exit;
}

if ($vista == "salir") {
unset($_SESSION["idEstudiante"], $_SESSION["nombreEstudiante"], $_SESSION["carrito"]);
session_regenerate_id(true);
header("Location: ../html/index.html");
exit;

    exit;
}

if ($vista != "") {
    http_response_code(404);
    exit("Página no encontrada.");
}

verificarEstudiante("cuenta.php");

$compras = consultarFilas($conexion, "CALL sp_misCompras(?)", "i", $_SESSION["idEstudiante"]);

$cursos = array_filter($compras, fn($compra) => $compra["tipo"] == "curso");
$certificaciones = array_filter($compras, fn($compra) => $compra["tipo"] == "certificacion");

$tituloPagina = "Mi cuenta";
$subtituloPagina = "Hola, " . $_SESSION["nombreEstudiante"] . ". Aquí están tus cursos y certificaciones.";
$colorTema = "#2f6b3f";
$colorTemaOscuro = "#1d4528";
$paginaActual = "cuenta";
require "encabezado.php";
?>

<div class="d-flex justify-content-end mb-3">
  <a class="btn btn-outline-secondary" href="cuenta.php?vista=salir"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
</div>

<h2 class="h4 mb-3"><i class="bi bi-journal-code"></i> Mis cursos</h2>
<?php if (count($cursos) == 0): ?>
  <div class="tarjetaPes p-4 mb-4 textoSuave">Todavía no tienes cursos. <a href="../html/cursos.php">Ver cursos</a>
</div>
<?php else: ?>
  <div class="row g-3 mb-4">
    <?php foreach ($cursos as $compra): ?>
    <div class="col-md-6 col-xl-4">
      <article class="tarjetaPes p-4 h-100 d-flex flex-column" style="--colorArea:<?= escaparTexto($compra["color"]) ?>">
        <span class="etiquetaNivel nivelOtro" style="background:<?= escaparTexto($compra["color"]) ?>; align-self:flex-start"><?= escaparTexto($compra["area"]) ?></span>
        <h3 class="h5 mt-3 flex-grow-1"><?= escaparTexto($compra["nombreProducto"]) ?></h3>
        <small class="textoSuave mb-3">Comprado el <?= escaparTexto(date("d/m/Y", strtotime($compra["fecha"]))) ?></small>
        <a class="btnOficial" href="curso.php?codigo=<?= urlencode($compra["codigo"]) ?>"><i class="bi bi-play-circle"></i> Entrar al curso</a>
      </article>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<h2 class="h4 mb-3"><i class="bi bi-patch-check"></i> Mis certificaciones</h2>
<?php if (count($certificaciones) == 0): ?>
  <div class="tarjetaPes p-4 textoSuave">Todavía no tienes certificaciones. <a href="../html/certificaciones.html">Ver certificaciones</a>
</div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($certificaciones as $compra): ?>
    <div class="col-md-6 col-xl-4">
      <article class="tarjetaPes p-4 h-100 d-flex flex-column" style="--colorArea:<?= escaparTexto($compra["color"]) ?>">
        <span class="etiquetaNivel nivelOtro" style="background:<?= escaparTexto($compra["color"]) ?>; align-self:flex-start"><?= escaparTexto($compra["area"]) ?></span>
        <h3 class="h5 mt-3 flex-grow-1"><?= escaparTexto($compra["nombreProducto"]) ?></h3>
        <small class="mb-3 <?= $compra["aprobado"] ? "estadoDescuento conDescuento" : "textoSuave" ?>">
          <?= $compra["aprobado"] ? '<i class="bi bi-award-fill"></i> Examen aprobado' : "Examen pendiente" ?>
        </small>
        <a class="btnOficial" href="certificacion.php?codigo=<?= urlencode($compra["codigo"]) ?>"><i class="bi bi-book"></i> Ver guía y examen</a>
      </article>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require "pie.php"; ?>

<?php
