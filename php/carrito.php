<?php
session_start();
if (isset($_GET["cantidad"])) {
    header("Content-Type: application/json");
    header("Cache-Control: no-store");
    echo json_encode(["cantidad" => count($_SESSION["carrito"] ?? [])]);
    exit;
}
$vista = $_GET["vista"] ?? "";
if ($vista != "salir") {
    require "conexion.php";
    require "funciones.php";
}

if ($vista == "pagar") {
verificarEstudiante("carrito.php?vista=pagar");
$idEstudiante = $_SESSION["idEstudiante"];

foreach ($_SESSION["carrito"] ?? [] as $codigo) {
    if (tieneAcceso($conexion, $idEstudiante, $codigo)) {
        $_SESSION["carrito"] = array_values(array_diff($_SESSION["carrito"], [$codigo]));
    }
}

$carrito = calcularCarrito($conexion);

if (count($carrito["productos"]) == 0) {
    header("Location: carrito.php");
    exit;
}

$errores = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $metodo = $_POST["metodoPago"] ?? "";

    if (!validarCsrf()) {
        $errores[] = "La sesión expiró, intenta de nuevo.";
    }
    if (!in_array($metodo, ["tarjeta", "yappy"])) {
        $errores[] = "Elige un método de pago.";
    }

    if (count($errores) == 0) {

        $conexion->begin_transaction();
        try {

            foreach ($carrito["productos"] as $producto) {
                if ($producto["tipo"] == "curso" && !consultarFila($conexion, "SELECT idCurso FROM cursos WHERE codigo = ? FOR UPDATE", "s", $producto["codigo"])) {
                    throw new mysqli_sql_exception("El curso ya no está disponible.");
                }
            }
            $total = $carrito["total"];
            $consulta = $conexion->prepare("CALL sp_crearPedido(?, ?)");
            $consulta->bind_param("id", $idEstudiante, $total);
            $consulta->execute();
            $idPedido = $consulta->get_result()->fetch_assoc()["idPedido"];
            $consulta->close();

            $consulta = $conexion->prepare("INSERT INTO detallePedido (idPedido, tipo, codigo, nombreProducto, idArea, precio) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($carrito["productos"] as $producto) {
                $consulta->bind_param("isssid", $idPedido, $producto["tipo"], $producto["codigo"], $producto["nombre"], $producto["idArea"], $producto["precioFinal"]);
                $consulta->execute();
            }
            $consulta->close();

            $conexion->commit();
            $_SESSION["carrito"] = [];
            guardarMensaje("¡Pago simulado aprobado! Pedido #" . $idPedido . " por " . formatoPrecio($total) . ". Tu contenido ya está desbloqueado.");
            header("Location: cuenta.php");
            exit;
        } catch (mysqli_sql_exception $error) {
            $conexion->rollback();
            $errores[] = "No se pudo registrar el pago. Intenta más tarde.";
        }
    }
}

$tituloPagina = "Pago";
$subtituloPagina = "Simulación de pago: no se cobra nada ni se piden datos de tarjeta.";
$colorTema = "#c2571a";
$colorTemaOscuro = "#7f3910";
$paginaActual = "carrito";
require "encabezado.php";
?>

<div class="row g-4">
  <div class="col-lg-7">
    <form action="carrito.php?vista=pagar" method="post" class="formularioSugerencias mw-100">
      <h2 class="h5 mb-3">Método de pago (simulado)</h2>
      <?php if (count($errores) > 0): ?>
        <div class="alert alert-danger"><?php foreach ($errores as $error): ?><div><?= escaparTexto($error) ?></div><?php endforeach; ?></div>
      <?php endif; ?>
      <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
      <p>Comprador: <strong><?= escaparTexto($_SESSION["nombreEstudiante"]) ?></strong></p>
      <div class="form-check opcionPago">
        <input class="form-check-input" type="radio" name="metodoPago" id="pagoTarjeta" value="tarjeta" required>
        <label class="form-check-label" for="pagoTarjeta"><i class="bi bi-credit-card"></i> Tarjeta de crédito o débito</label>
      </div>
      <div class="form-check opcionPago">
        <input class="form-check-input" type="radio" name="metodoPago" id="pagoYappy" value="yappy">
        <label class="form-check-label" for="pagoYappy"><i class="bi bi-phone"></i> Yappy</label>
      </div>
      <div class="alert alert-warning small mt-3"><i class="bi bi-info-circle"></i> Proyecto académico: el pago es una simulación. Al confirmar, el pedido se registra y el contenido se desbloquea al instante.</div>
      <button type="submit" class="btn btnOficial btn-lg"><i class="bi bi-lock-fill"></i> Pagar <?= formatoPrecio($carrito["total"]) ?> (simulación)</button>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="panel">
      <h2 class="h5">Resumen</h2>
      <ul class="list-unstyled mb-0">
        <?php foreach ($carrito["productos"] as $producto): ?>
          <li class="d-flex justify-content-between gap-2 border-bottom py-2">
            <span class="nombreResumen"><?= escaparTexto($producto["nombre"]) ?><?php if ($producto["descuento"]): ?>
              <small class="descuentoCarrito">-20% por el curso relacionado</small>
            <?php elseif ($producto["precioAnterior"] > $producto["precio"]): ?>
              <small class="descuentoCarrito">Oferta: antes <?= formatoPrecio($producto["precioAnterior"]) ?></small>
            <?php endif; ?></span>
            <strong><?= formatoPrecio($producto["precioFinal"]) ?></strong>
          </li>
        <?php endforeach; ?>
        <li class="d-flex justify-content-between pt-2 fs-5"><span>Total</span><strong><?= formatoPrecio($carrito["total"]) ?></strong></li>
      </ul>
    </div>
  </div>
</div>

<?php require "pie.php"; ?>

<?php

    exit;
}

if ($vista != "") {
    http_response_code(404);
    exit("Página no encontrada.");
}

if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $accion = $_POST["accion"] ?? "";
    $codigo = $_POST["codigo"] ?? "";

    if (!preg_match('/^[A-Za-z0-9]{1,80}$/', $codigo)) {
        $codigo = "";
    }

    if ($accion == "agregar" && $codigo != "") {
        $producto = obtenerProducto($conexion, $codigo);

        if (!$producto) {
            guardarMensaje("El producto no existe.", "danger");
        } elseif (tieneAcceso($conexion, $_SESSION["idEstudiante"] ?? 0, $codigo)) {
            guardarMensaje("Ya compraste «" . $producto["nombre"] . "». Lo encuentras en Mi cuenta.", "info");
        } elseif (in_array($codigo, $_SESSION["carrito"])) {
            guardarMensaje("«" . $producto["nombre"] . "» ya está en tu carrito.", "info");
        } else {
            $_SESSION["carrito"][] = $codigo;
            guardarMensaje("«" . $producto["nombre"] . "» se agregó al carrito.");
        }
    } elseif ($accion == "quitar") {
        $_SESSION["carrito"] = array_values(array_diff($_SESSION["carrito"], [$codigo]));
    } elseif ($accion == "vaciar") {
        $_SESSION["carrito"] = [];
    }

    if ($accion == "agregar" && isset($_POST["sinRedireccion"])) {
        header("Content-Type: application/json");
        $mensaje = $_SESSION["mensaje"] ?? ["texto" => "Producto no válido.", "tipo" => "danger"];
        unset($_SESSION["mensaje"]);
        echo json_encode(["cantidad" => cantidadCarrito(), "mensaje" => $mensaje["texto"], "tipo" => $mensaje["tipo"]]);
        exit;
    }
    header("Location: carrito.php");
    exit;
}

$carrito = calcularCarrito($conexion);

$tituloPagina = "Carrito de compras";
$subtituloPagina = "Revisa tus cursos y certificaciones antes de finalizar la compra.";
$colorTema = "#c2571a";
$colorTemaOscuro = "#7f3910";
$paginaActual = "carrito";
require "encabezado.php";
?>

<?php if (count($carrito["productos"]) == 0): ?>
  <div class="tarjetaPes p-5 text-center">
    <i class="bi bi-cart-x display-4 textoSuave"></i>
    <h2 class="encabezadoCurso">Tu carrito está vacío</h2>
    <p class="textoSuave">Agrega cursos o certificaciones desde sus páginas.</p>
    <a class="btnOficial" href="../html/cursos.php">Ver cursos</a>
    <a class="btnIrCurso" href="../html/certificaciones.html">Ver certificaciones</a>
  </div>
<?php else: ?>
  <div class="tarjetaPes p-3 p-md-4">
    <div class="table-responsive">
      <table class="table align-middle tablaDatos">
        <thead>
          <tr>
          <th>Producto</th>
          <th>Tipo</th>
          <th class="text-end">Precio</th>
          <th></th>
</tr>
        </thead>
        <tbody>
          <?php foreach ($carrito["productos"] as $producto): ?>
          <tr>
            <td><strong><?= escaparTexto($producto["nombre"]) ?></strong><br><small class="textoSuave"><?= escaparTexto($producto["proveedor"]) ?></small></td>
            <td><?= $producto["tipo"] == "curso" ? "Curso" : "Certificación" ?></td>
            <td class="text-end celdaPrecio">
              <?php if ($producto["descuento"]): ?>
                <div class="preciosCarrito"><span class="precioAnterior"><?= formatoPrecio($producto["precio"]) ?></span>
                <strong><?= formatoPrecio($producto["precioFinal"]) ?></strong>
</div>
                <small class="descuentoCarrito">-20% por el curso relacionado</small>
              <?php elseif ($producto["precioAnterior"] > $producto["precio"]): ?>
                <div class="preciosCarrito">
                  <span class="precioAnterior"><?= formatoPrecio($producto["precioAnterior"]) ?></span>
                  <strong><?= formatoPrecio($producto["precioFinal"]) ?></strong>
                </div>
                <small class="descuentoCarrito">-<?= round((1 - $producto["precio"] / $producto["precioAnterior"]) * 100) ?>%</small>
              <?php else: ?>
                <strong><?= formatoPrecio($producto["precioFinal"]) ?></strong>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <form action="carrito.php" method="post">
                <input type="hidden" name="accion" value="quitar">
                <input type="hidden" name="codigo" value="<?= escaparTexto($producto["codigo"]) ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Quitar"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
          <th colspan="2" class="text-end">Total</th>
          <th class="text-end fs-5"><?= formatoPrecio($carrito["total"]) ?></th>
          <th></th>
</tr>
        </tfoot>
      </table>
    </div>
    <div class="d-flex flex-wrap justify-content-between gap-2">
      <form action="carrito.php" method="post">
        <input type="hidden" name="accion" value="vaciar">
        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Vaciar carrito</button>
      </form>
      <div class="d-flex gap-2">
        <a class="btnIrCurso" href="../html/cursos.php">Seguir comprando</a>
        <a class="btnOficial" href="carrito.php?vista=pagar"><i class="bi bi-credit-card"></i> Ir a pagar</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require "pie.php"; ?>

<?php
