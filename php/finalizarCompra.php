<?php
session_start();
require "conexion.php";
require "funciones.php";

// Para pagar hay que tener cuenta: así lo comprado queda guardado en "Mi cuenta"
verificarEstudiante("finalizarCompra.php");
$idEstudiante = $_SESSION["idEstudiante"];

// Si en el carrito hay algo que ya compró antes, se quita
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
        // Transacción: o se guarda todo el pedido o no se guarda nada
        $conexion->begin_transaction();
        try {
            // 1. Crear el pedido con el procedimiento almacenado
            $total = $carrito["total"];
            $stmt = $conexion->prepare("CALL sp_crearPedido(?, ?)");
            $stmt->bind_param("id", $idEstudiante, $total);
            $stmt->execute();
            $idPedido = $stmt->get_result()->fetch_assoc()["idPedido"];
            $stmt->close();

            // 2. Guardar cada producto: esto es lo que desbloquea el contenido
            $stmt = $conexion->prepare("INSERT INTO detallePedido (idPedido, tipo, codigo, nombreProducto, idArea, precio) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($carrito["productos"] as $producto) {
                $stmt->bind_param("isssid", $idPedido, $producto["tipo"], $producto["codigo"], $producto["nombre"], $producto["idArea"], $producto["precioFinal"]);
                $stmt->execute();
            }
            $stmt->close();

            $conexion->commit();
            $_SESSION["carrito"] = [];
            guardarMensaje("¡Pago simulado aprobado! Pedido #" . $idPedido . " por " . formatoPrecio($total) . ". Tu contenido ya está desbloqueado.");
            header("Location: misCursos.php");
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
    <form action="finalizarCompra.php" method="post" class="formularioSugerencias mw-100">
      <h2 class="h5 mb-3">Método de pago (simulado)</h2>
      <?php if (count($errores) > 0): ?>
        <div class="alert alert-danger"><?php foreach ($errores as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
      <?php endif; ?>
      <input type="hidden" name="token" value="<?= tokenCsrf() ?>">
      <p>Comprador: <strong><?= e($_SESSION["nombreEstudiante"]) ?></strong></p>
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
    <div class="tarjetaPes p-4">
      <h2 class="h5">Resumen</h2>
      <ul class="list-unstyled mb-0">
        <?php foreach ($carrito["productos"] as $producto): ?>
          <li class="d-flex justify-content-between gap-2 border-bottom py-2">
            <span><?= e($producto["nombre"]) ?><?= $producto["descuento"] ? ' <small class="estadoDescuento conDescuento">-20%</small>' : "" ?></span>
            <strong><?= formatoPrecio($producto["precioFinal"]) ?></strong>
          </li>
        <?php endforeach; ?>
        <li class="d-flex justify-content-between pt-2 fs-5"><span>Total</span><strong><?= formatoPrecio($carrito["total"]) ?></strong></li>
      </ul>
    </div>
  </div>
</div>

<?php require "pie.php"; ?>
