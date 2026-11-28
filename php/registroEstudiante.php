<?php
session_start();
require "conexion.php";
require "funciones.php";

$volver = destinoSeguro($_GET["volver"] ?? ($_POST["volver"] ?? "misCursos.php"));
$errores = [];
$nombre = "";
$correo = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $clave = $_POST["clave"] ?? "";
    $clave2 = $_POST["clave2"] ?? "";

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
    if ($clave != $clave2) {
        $errores[] = "Las contraseñas no coinciden.";
    }

    // Revisar que el correo no esté registrado
    if (count($errores) == 0) {
        $stmt = $conexion->prepare("SELECT idEstudiante FROM estudiantes WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $errores[] = "Ya existe una cuenta con ese correo. Inicia sesión.";
        }
        $stmt->close();
    }

    if (count($errores) == 0) {
        // La contraseña se guarda cifrada con password_hash
        $claveHash = password_hash($clave, PASSWORD_DEFAULT);
        $stmt = $conexion->prepare("CALL sp_registrarEstudiante(?, ?, ?)");
        $stmt->bind_param("sss", $nombre, $correo, $claveHash);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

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
<div class="d-flex justify-content-center">
  <form action="registroEstudiante.php" method="post" class="formularioSugerencias formularioLogin">
    <?php if (count($errores) > 0): ?>
      <div class="alert alert-danger"><?php foreach ($errores as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
    <input type="hidden" name="volver" value="<?= e($volver) ?>">
    <div class="mb-3">
      <label for="nombre" class="form-label">Nombre completo</label>
      <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" value="<?= e($nombre) ?>" required>
    </div>
    <div class="mb-3">
      <label for="correo" class="form-label">Correo electrónico</label>
      <input type="email" class="form-control" id="correo" name="correo" maxlength="120" value="<?= e($correo) ?>" required>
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
    <p class="text-center small mt-3 mb-0">¿Ya tienes cuenta? <a href="loginEstudiante.php?volver=<?= urlencode($volver) ?>">Inicia sesión</a></p>
  </form>
</div>
<?php require "pie.php"; ?>
