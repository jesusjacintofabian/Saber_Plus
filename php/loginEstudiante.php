<?php
session_start();
require "conexion.php";
require "funciones.php";

$volver = destinoSeguro($_GET["volver"] ?? ($_POST["volver"] ?? "misCursos.php"));

// Si ya inició sesión, va directo a donde iba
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
        // Sentencia preparada para evitar inyección SQL
        $stmt = $conexion->prepare("SELECT idEstudiante, nombre, clave FROM estudiantes WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $datos = $stmt->get_result()->fetch_assoc();
        $stmt->close();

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
<div class="d-flex justify-content-center">
  <form action="loginEstudiante.php" method="post" class="formularioSugerencias formularioLogin">
    <div class="text-center mb-3"><i class="bi bi-mortarboard display-5" style="color:var(--colorTema)"></i></div>
    <?php if ($error != ""): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
    <input type="hidden" name="volver" value="<?= e($volver) ?>">
    <div class="mb-3">
      <label for="correo" class="form-label">Correo electrónico</label>
      <input type="email" class="form-control" id="correo" name="correo" maxlength="120" value="<?= e($correo) ?>" required autofocus>
    </div>
    <div class="mb-3">
      <label for="clave" class="form-label">Contraseña</label>
      <input type="password" class="form-control" id="clave" name="clave" required>
    </div>
    <button type="submit" class="btn btnOficial w-100">Iniciar sesión</button>
    <p class="text-center small mt-3 mb-0">¿No tienes cuenta? <a href="registroEstudiante.php?volver=<?= urlencode($volver) ?>">Regístrate</a></p>
  </form>
</div>
<?php require "pie.php"; ?>
