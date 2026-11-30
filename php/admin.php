<?php
session_start();
$vista = $_GET["vista"] ?? "";

if ($vista == "salir") {
    unset($_SESSION["idUsuario"], $_SESSION["nombreAdmin"]);
    session_regenerate_id(true);
    header("Location: admin.php?vista=ingresar");
    exit;
}

require "conexion.php";
require "funciones.php";
$colorTema = "#3b4a63";
$colorTemaOscuro = "#232c3b";
$paginaActual = "admin";

if ($vista == "ingresar") {
    if (isset($_SESSION["idUsuario"])) {
        header("Location: admin.php");
        exit;
    }

    $error = "";
    $usuario = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $usuario = trim($_POST["usuario"] ?? "");
        $clave = $_POST["clave"] ?? "";

        if (!validarCsrf()) {
            $error = "La sesión expiró, intenta de nuevo.";
        } elseif ($usuario == "" || $clave == "") {
            $error = "Escribe el usuario y la contraseña.";
        } else {
            $datos = consultarFila($conexion, "SELECT idUsuario, clave, nombreCompleto FROM usuarios WHERE usuario = ?", "s", $usuario);

            if ($datos && password_verify($clave, $datos["clave"])) {
                session_regenerate_id(true);
                $_SESSION["idUsuario"] = $datos["idUsuario"];
                $_SESSION["nombreAdmin"] = $datos["nombreCompleto"];
                header("Location: admin.php");
                exit;
            }

            $error = "Usuario o contraseña incorrectos.";
        }
    }

    $tituloPagina = "Acceso de administrador";
    $subtituloPagina = "Inicia sesión para ver reportes, pedidos y sugerencias.";
    require "encabezado.php";
?>
<div class="centrarContenido">
  <form action="admin.php?vista=ingresar" method="post" class="formularioSugerencias formularioLogin">
    <div class="text-center mb-3"><i class="bi bi-person-lock display-5" style="color:var(--colorTema)"></i>
</div>
    <?php if ($error != ""): ?>
      <div class="alert alert-danger"><?= escaparTexto($error) ?></div>
    <?php endif; ?>
    <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
    <div class="mb-3">
      <label for="usuario" class="form-label">Usuario</label>
      <input type="text" class="form-control" id="usuario" name="usuario" maxlength="40" value="<?= escaparTexto($usuario) ?>" required autofocus>
    </div>
    <div class="mb-3">
      <label for="clave" class="form-label">Contraseña</label>
      <input type="password" class="form-control" id="clave" name="clave" required>
    </div>
    <button type="submit" class="btn btnOficial w-100">Iniciar sesión</button>
  </form>
</div>
<?php
    require "pie.php";
    exit;
}

if ($vista == "agregar") {
    verificarAdmin();

    $areas = $conexion->query("SELECT idArea, nombre FROM areas ORDER BY idArea")->fetch_all(MYSQLI_ASSOC);
    $niveles = ["Principiante", "Intermedio", "Avanzado"];

    $errores = [];
    $mensaje = "";
    $datosIniciales = ["idArea" => 0, "nombre" => "", "proveedor" => "", "nivel" => "", "descripcion" => "", "precio" => "", "precioAnterior" => "", "urlOficial" => "", "tituloLeccion" => "", "contenidoLeccion" => ""];
    $datos = $datosIniciales;

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        foreach ($datos as $campo => $valor) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }
        $datos["idArea"] = (int) $datos["idArea"];

        if (!validarCsrf()) {
            $errores[] = "La sesión expiró, intenta de nuevo.";
        }
        if (!in_array($datos["idArea"], array_column($areas, "idArea"))) {
            $errores[] = "Selecciona un área.";
        }
        if ($datos["nombre"] == "" || strlen($datos["nombre"]) > 120) {
            $errores[] = "El nombre es obligatorio (máximo 120 caracteres).";
        }
        if ($datos["proveedor"] == "" || strlen($datos["proveedor"]) > 80) {
            $errores[] = "El proveedor es obligatorio (máximo 80 caracteres).";
        }
        if (!in_array($datos["nivel"], $niveles)) {
            $errores[] = "Selecciona un nivel.";
        }
        if (strlen($datos["descripcion"]) > 255) {
            $errores[] = "La descripción no puede pasar de 255 caracteres.";
        }
        if (!is_numeric($datos["precio"]) || $datos["precio"] < 0) {
            $errores[] = "El precio debe ser un número mayor o igual a 0.";
        }
        if ($datos["precioAnterior"] != "" && (!is_numeric($datos["precioAnterior"]) || $datos["precioAnterior"] < 0)) {
            $errores[] = "El precio anterior debe ser un número.";
        }
        if ($datos["urlOficial"] != "" && !filter_var($datos["urlOficial"], FILTER_VALIDATE_URL)) {
            $errores[] = "La URL oficial no es válida.";
        }
        if (strlen($datos["tituloLeccion"]) > 150) {
            $errores[] = "El título de la lección no puede pasar de 150 caracteres.";
        }
        if (($datos["tituloLeccion"] == "") != ($datos["contenidoLeccion"] == "")) {
            $errores[] = "Para agregar la primera lección escribe el título y el contenido.";
        }

        if (!$errores) {
            $palabras = preg_split('/[^A-Za-z0-9]+/', iconv("UTF-8", "ASCII//TRANSLIT", $datos["nombre"]), -1, PREG_SPLIT_NO_EMPTY);
            $codigo = "curso" . implode("", array_map(fn($palabra) => ucfirst(strtolower($palabra)), $palabras));
            $codigo = substr($codigo, 0, 70) . rand(100, 999);

            $precio = (float) $datos["precio"];
            $precioAnterior = $datos["precioAnterior"] == "" ? null : (float) $datos["precioAnterior"];

            $consulta = $conexion->prepare("INSERT INTO cursos (codigo, idArea, nombre, proveedor, nivel, descripcion, precio, precioAnterior, urlOficial)
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $consulta->bind_param("sissssdds", $codigo, $datos["idArea"], $datos["nombre"], $datos["proveedor"], $datos["nivel"],
                              $datos["descripcion"], $precio, $precioAnterior, $datos["urlOficial"]);
            $consulta->execute();
            $idCurso = $consulta->insert_id;
            $consulta->close();

            if ($datos["tituloLeccion"] != "") {
                $consulta = $conexion->prepare("INSERT INTO lecciones (idCurso, orden, titulo, contenido) VALUES (?, 1, ?, ?)");
                $consulta->bind_param("iss", $idCurso, $datos["tituloLeccion"], $datos["contenidoLeccion"]);
                $consulta->execute();
                $consulta->close();
            }

            $mensaje = "Curso «" . $datos["nombre"] . "» agregado. Ya aparece en la página Buscar.";
            $datos = $datosIniciales;
        }
    }

    $tituloPagina = "Agregar curso";
    $subtituloPagina = "Registra un curso nuevo en la base de datos.";
    require "encabezado.php";
?>
<a class="enlaceVolver" href="admin.php"><i class="bi bi-arrow-left"></i> Volver al panel</a>
<div class="centrarContenido">
  <form action="admin.php?vista=agregar" method="post" class="formularioSugerencias">
    <?php if ($mensaje != ""): ?><div class="alert alert-success"><?= escaparTexto($mensaje) ?></div><?php endif; ?>
    <?php if (count($errores) > 0): ?>
      <div class="alert alert-danger"><?php foreach ($errores as $error): ?><div><?= escaparTexto($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
    <div class="row g-3">
      <div class="col-md-6">
        <label for="idArea" class="form-label">Área</label>
        <select class="form-select" id="idArea" name="idArea" required>
          <option value="">Selecciona un área</option>
          <?php foreach ($areas as $area): ?>
            <option value="<?= $area["idArea"] ?>" <?= $area["idArea"] == $datos["idArea"] ? "selected" : "" ?>><?= escaparTexto($area["nombre"]) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label for="nivel" class="form-label">Nivel</label>
        <select class="form-select" id="nivel" name="nivel" required>
          <option value="">Selecciona un nivel</option>
          <?php foreach ($niveles as $nivel): ?>
            <option <?= $nivel == $datos["nivel"] ? "selected" : "" ?>><?= $nivel ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label for="nombre" class="form-label">Nombre del curso</label>
        <input type="text" class="form-control" id="nombre" name="nombre" maxlength="120" value="<?= escaparTexto($datos["nombre"]) ?>" required>
      </div>
      <div class="col-md-6">
        <label for="proveedor" class="form-label">Proveedor</label>
        <input type="text" class="form-control" id="proveedor" name="proveedor" maxlength="80" value="<?= escaparTexto($datos["proveedor"]) ?>" required>
      </div>
      <div class="col-12">
        <label for="descripcion" class="form-label">Descripción</label>
        <input type="text" class="form-control" id="descripcion" name="descripcion" maxlength="255" value="<?= escaparTexto($datos["descripcion"]) ?>">
      </div>
      <div class="col-md-6">
        <label for="precio" class="form-label">Precio ($)</label>
        <input type="number" class="form-control" id="precio" name="precio" min="0" step="0.01" value="<?= escaparTexto($datos["precio"]) ?>" required>
      </div>
      <div class="col-md-6">
        <label for="precioAnterior" class="form-label">Precio anterior ($, opcional)</label>
        <input type="number" class="form-control" id="precioAnterior" name="precioAnterior" min="0" step="0.01" value="<?= escaparTexto($datos["precioAnterior"]) ?>">
      </div>
      <div class="col-12">
        <label for="urlOficial" class="form-label">URL oficial (opcional)</label>
        <input type="url" class="form-control" id="urlOficial" name="urlOficial" maxlength="255" value="<?= escaparTexto($datos["urlOficial"]) ?>">
      </div>
      <div class="col-12">
      <h2 class="h6 tituloAprenderas mb-0">Primera lección (opcional)</h2>
</div>
      <div class="col-12">
        <label for="tituloLeccion" class="form-label">Título de la lección</label>
        <input type="text" class="form-control" id="tituloLeccion" name="tituloLeccion" maxlength="150" value="<?= escaparTexto($datos["tituloLeccion"]) ?>">
      </div>
      <div class="col-12">
        <label for="contenidoLeccion" class="form-label">Contenido (separa los párrafos con una línea en blanco; usa "- " para listas)</label>
        <textarea class="form-control" id="contenidoLeccion" name="contenidoLeccion" rows="5"><?= escaparTexto($datos["contenidoLeccion"]) ?></textarea>
      </div>
    </div>
    <button type="submit" class="btn btnOficial btn-lg mt-3">Guardar curso</button>
  </form>
</div>
<?php
    require "pie.php";
    exit;
}


if ($vista != "") {
    http_response_code(404);
    exit("Página no encontrada.");
}

verificarAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST" && ($_POST["accion"] ?? "") == "eliminarCurso") {
    $idCurso = (int) ($_POST["idCurso"] ?? 0);
    if (!validarCsrf()) {
        guardarMensaje("La sesión expiró.", "danger");
    } else {
        $conexion->begin_transaction();
        try {
            $curso = consultarFila($conexion, "SELECT codigo FROM cursos WHERE idCurso = ? FOR UPDATE", "i", $idCurso);
            if (!$curso) {
                guardarMensaje("El curso ya no existe.", "warning");
            } else {
                $compras = consultarFila($conexion, "SELECT COUNT(*) AS cantidad FROM detallePedido WHERE tipo = 'curso' AND codigo = ?", "s", $curso["codigo"]);
                if ($compras["cantidad"] > 0) {
                    guardarMensaje("Un estudiante tiene este curso. No se puede eliminar.", "warning");
                } else {
                    $consulta = $conexion->prepare("UPDATE certificaciones SET idCursoRelacionado = NULL WHERE idCursoRelacionado = ?");
                    $consulta->bind_param("i", $idCurso);
                    $consulta->execute();
                    $consulta->close();
                    $consulta = $conexion->prepare("DELETE FROM cursos WHERE idCurso = ?");
                    $consulta->bind_param("i", $idCurso);
                    $consulta->execute();
                    $consulta->close();
                    guardarMensaje("Curso eliminado correctamente.");
                }
            }
            $conexion->commit();
        } catch (mysqli_sql_exception $error) {
            $conexion->rollback();
            guardarMensaje("No se pudo eliminar el curso.", "danger");
        }
    }
    header("Location: admin.php#cursos");
    exit;
}

$cursos = $conexion->query("SELECT c.idCurso, c.nombre, c.precio,
    (SELECT COUNT(*) FROM detallePedido d WHERE d.tipo = 'curso' AND d.codigo = c.codigo) AS compras,
    (SELECT COUNT(*) FROM certificaciones ce WHERE ce.idCursoRelacionado = c.idCurso) AS certificaciones
    FROM cursos c ORDER BY c.nombre")->fetch_all(MYSQLI_ASSOC);

$resumen = $conexion->query("SELECT
    (SELECT COUNT(*) FROM pedidos) AS pedidos,
    (SELECT IFNULL(SUM(total), 0) FROM pedidos) AS ventas,
    (SELECT COUNT(*) FROM estudiantes) AS estudiantes,
    (SELECT COUNT(*) FROM cursos) AS cursos")->fetch_assoc();

$resultado = $conexion->query("CALL sp_reporteVentas()");
$reporte = $resultado->fetch_all(MYSQLI_ASSOC);
$resultado->free();
$conexion->next_result();

$buscarCorreo = trim($_GET["correo"] ?? "");
$filtroCorreo = "%" . $buscarCorreo . "%";
$pedidos = consultarFilas($conexion, "SELECT p.idPedido, e.nombre AS nombreCliente, e.correo AS correoCliente, p.total, p.fecha, COUNT(d.idDetalle) AS productos
                            FROM pedidos p
                            INNER JOIN estudiantes e ON e.idEstudiante = p.idEstudiante
                            LEFT JOIN detallePedido d ON d.idPedido = p.idPedido
                            WHERE e.correo LIKE ?
                            GROUP BY p.idPedido
                            ORDER BY p.fecha DESC", "s", $filtroCorreo);

$verPedido = (int) ($_GET["pedido"] ?? 0);
$detalle = [];
if ($verPedido > 0) {
    $detalle = consultarFilas($conexion, "SELECT d.tipo, d.nombreProducto, d.precio, a.nombre AS area
                                FROM detallePedido d INNER JOIN areas a ON a.idArea = d.idArea
                                WHERE d.idPedido = ?", "i", $verPedido);
}

$estudiantes = $conexion->query("SELECT e.nombre, e.correo, e.fechaRegistro,
        (SELECT COUNT(*) FROM detallePedido d INNER JOIN pedidos p ON p.idPedido = d.idPedido WHERE p.idEstudiante = e.idEstudiante) AS compras,
        (SELECT COUNT(DISTINCT r.idCertificacion) FROM resultadosExamen r WHERE r.idEstudiante = e.idEstudiante AND r.aprobado = 1) AS aprobados
    FROM estudiantes e ORDER BY e.fechaRegistro DESC")->fetch_all(MYSQLI_ASSOC);

$areas = $conexion->query("SELECT idArea, nombre FROM areas ORDER BY idArea")->fetch_all(MYSQLI_ASSOC);
$areaSugerencia = (int) ($_GET["areaSugerencia"] ?? 0);
$sugerencias = consultarFilas($conexion, "SELECT c.nombre, c.correo, c.tipo, c.nombreSugerencia, c.motivo, c.comentarios, c.fecha, a.nombre AS area
                            FROM contactos c INNER JOIN areas a ON a.idArea = c.idArea
                            WHERE (? = 0 OR c.idArea = ?)
                            ORDER BY c.fecha DESC", "ii", $areaSugerencia, $areaSugerencia);

$tituloPagina = "Panel de administración";
$subtituloPagina = "Bienvenido, " . $_SESSION["nombreAdmin"] . ".";
require "encabezado.php";
?>

<div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
  <a class="btnOficial" href="admin.php?vista=agregar"><i class="bi bi-plus-circle"></i> Agregar curso</a>
  <a class="btn btn-outline-secondary" href="admin.php?vista=salir"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
</div>

<!-- Resumen -->
<div class="row g-3 mb-4">
  <?php
  $estadisticas = [
      "Pedidos" => $resumen["pedidos"],
      "Total vendido" => "$" . number_format($resumen["ventas"], 2),
      "Estudiantes" => $resumen["estudiantes"],
      "Cursos en la BD" => $resumen["cursos"]
  ];
  foreach ($estadisticas as $etiqueta => $valor): ?>
    <div class="col-6 col-lg-3">
      <div class="panelResumen">
        <small><?= $etiqueta ?>: </small><strong><?= $valor ?></strong>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Cursos -->
<section class="tarjetaPes p-3 p-md-4 mb-4" id="cursos">
  <h2 class="h5">Gestionar cursos</h2>
  <div class="table-responsive">
    <table class="table tablaDatos">
      <thead><tr><th>Curso</th><th>Precio</th><th>Acción</th></tr></thead>
      <tbody>
        <?php foreach ($cursos as $curso): ?>
          <tr>
            <td><?= escaparTexto($curso["nombre"]) ?></td>
            <td><?= formatoPrecio($curso["precio"]) ?></td>
            <td>
              <?php if ($curso["compras"] > 0): ?>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="alert('Un estudiante tiene este curso. No se puede eliminar.')">Eliminar</button>
              <?php else: ?>
                <form method="post" action="admin.php" onsubmit="return confirm('¿Deseas eliminar este curso?<?= $curso['certificaciones'] > 0 ? ' Se quitará su relación con las certificaciones.' : '' ?>')">
                  <input type="hidden" name="accion" value="eliminarCurso">
                  <input type="hidden" name="idCurso" value="<?= $curso['idCurso'] ?>">
                  <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
                  <button class="btn btn-outline-danger btn-sm" type="submit">Eliminar</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Reporte de ventas -->
<section class="tarjetaPes p-3 p-md-4 mb-4">
  <h2 class="h5">Reporte de ventas por área</h2>
  <div class="table-responsive">
    <table class="table table-sm tablaDatos">
      <thead>
        <tr>
          <th>Área</th>
          <th class="text-end">Productos vendidos</th>
          <th class="text-end">Total vendido</th>
        </tr></thead>
      <tbody>
        <?php foreach ($reporte as $fila): ?>
        <tr>
        <td><?= escaparTexto($fila["area"]) ?></td>
        <td class="text-end"><?= $fila["productosVendidos"] ?></td>
        <td class="text-end">$<?= number_format($fila["totalVendido"], 2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Pedidos -->
<section class="tarjetaPes p-3 p-md-4 mb-4" id="pedidos">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h2 class="h5 mb-0">Pedidos</h2>
    <form action="admin.php#pedidos" method="get" class="d-flex gap-2">
      <input type="text" class="form-control form-control-sm" name="correo" maxlength="120" value="<?= escaparTexto($buscarCorreo) ?>" placeholder="Buscar por correo">
      <button type="submit" class="btn btn-sm btnOficial"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle tablaDatos">
      <thead>
        <tr>
          <th>#</th>
          <th>Cliente</th>
          <th>Correo</th>
          <th>Fecha</th>
          <th class="text-end">Productos</th>
          <th class="text-end">Total</th>
          <th></th>
        </tr></thead>
      <tbody>
        <?php if (count($pedidos) == 0): ?>
          <tr>
          <td colspan="7" class="textoSuave">No hay pedidos.</td>
        </tr>
        <?php endif; ?>
        <?php foreach ($pedidos as $pedido): ?>
        <tr>
          <td><?= $pedido["idPedido"] ?></td>
          <td><?= escaparTexto($pedido["nombreCliente"]) ?></td>
          <td><?= escaparTexto($pedido["correoCliente"]) ?></td>
          <td><?= escaparTexto($pedido["fecha"]) ?></td>
          <td class="text-end"><?= $pedido["productos"] ?></td>
          <td class="text-end">$<?= number_format($pedido["total"], 2) ?></td>
          <td class="text-end"><a class="btn btn-sm btnIrCurso" href="admin.php?pedido=<?= $pedido["idPedido"] ?>&correo=<?= urlencode($buscarCorreo) ?>#pedidos">Ver</a></td>
        </tr>
        <?php if ($verPedido == $pedido["idPedido"]): ?>
        <tr>
        <td colspan="7" class="bg-light">
          <strong>Detalle del pedido #<?= $verPedido ?>:</strong>
          <ul class="mb-0">
            <?php foreach ($detalle as $productoDetalle): ?>
              <li><?= escaparTexto($productoDetalle["nombreProducto"]) ?> (<?= $productoDetalle["tipo"] == "curso" ? "Curso" : "Certificación" ?>, <?= escaparTexto($productoDetalle["area"]) ?>) – <?= formatoPrecio($productoDetalle["precio"]) ?></li>
            <?php endforeach; ?>
          </ul>
        </td>
        </tr>
        <?php endif; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Estudiantes -->
<section class="tarjetaPes p-3 p-md-4 mb-4" id="estudiantes">
  <h2 class="h5">Estudiantes registrados</h2>
  <div class="table-responsive">
    <table class="table table-sm tablaDatos">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Correo</th>
          <th>Registro</th>
          <th class="text-end">Productos comprados</th>
          <th class="text-end">Exámenes aprobados</th>
        </tr></thead>
      <tbody>
        <?php foreach ($estudiantes as $estudiante): ?>
        <tr>
        <td><?= escaparTexto($estudiante["nombre"]) ?></td>
        <td><?= escaparTexto($estudiante["correo"]) ?></td>
        <td><?= escaparTexto($estudiante["fechaRegistro"]) ?></td>
        <td class="text-end"><?= $estudiante["compras"] ?></td>
        <td class="text-end"><?= $estudiante["aprobados"] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Sugerencias -->
<section class="tarjetaPes p-3 p-md-4" id="sugerencias">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h2 class="h5 mb-0">Sugerencias recibidas</h2>
    <form action="admin.php#sugerencias" method="get" class="d-flex gap-2">
      <select class="form-select form-select-sm" name="areaSugerencia">
        <option value="0">Todas las áreas</option>
        <?php foreach ($areas as $area): ?>
          <option value="<?= $area["idArea"] ?>" <?= $area["idArea"] == $areaSugerencia ? "selected" : "" ?>><?= escaparTexto($area["nombre"]) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm btnOficial">Filtrar</button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-sm tablaDatos">
      <thead>
        <tr>
          <th>Fecha</th>
          <th>Nombre</th>
          <th>Correo</th>
          <th>Área</th>
          <th>Tipo</th>
          <th>Sugerencia</th>
          <th>Motivo</th>
          <th>Comentarios</th>
        </tr></thead>
      <tbody>
        <?php if (count($sugerencias) == 0): ?>
          <tr>
          <td colspan="8" class="textoSuave">No hay sugerencias.</td>
        </tr>
        <?php endif; ?>
        <?php foreach ($sugerencias as $sugerencia): ?>
        <tr>
          <td><?= escaparTexto($sugerencia["fecha"]) ?></td>
          <td><?= escaparTexto($sugerencia["nombre"]) ?></td>
          <td><?= escaparTexto($sugerencia["correo"]) ?></td>
          <td><?= escaparTexto($sugerencia["area"]) ?></td>
          <td><?= $sugerencia["tipo"] == "curso" ? "Curso" : "Certificación" ?></td>
          <td><?= escaparTexto($sugerencia["nombreSugerencia"]) ?></td>
          <td><?= escaparTexto($sugerencia["motivo"]) ?></td>
          <td><?= escaparTexto($sugerencia["comentarios"]) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require "pie.php"; ?>
