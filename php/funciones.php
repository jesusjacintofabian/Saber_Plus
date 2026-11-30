<?php

function escaparTexto($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, "UTF-8");
}

function formatoPrecio($precio)
{
    if ($precio == 0) {
        return "Gratis";
    }
    return "$" . number_format($precio, 2);
}

function cantidadCarrito()
{
    return isset($_SESSION["carrito"]) ? count($_SESSION["carrito"]) : 0;
}

function mostrarTexto($texto)
{
    $contenidoHtml = "";
    $parrafos = preg_split('/\R\R+/', trim($texto));
    foreach ($parrafos as $parrafo) {
        $lineas = preg_split('/\R/', $parrafo);
        $enLista = false;
        foreach ($lineas as $linea) {
            if (str_starts_with($linea, "- ")) {
                if (!$enLista) {
                    $contenidoHtml .= "<ul>";
                    $enLista = true;
                }
                $contenidoHtml .= "<li>" . escaparTexto(substr($linea, 2)) . "</li>";
            } else {
                if ($enLista) {
                    $contenidoHtml .= "</ul>";
                    $enLista = false;
                }
                $contenidoHtml .= "<p>" . escaparTexto($linea) . "</p>";
            }
        }
        if ($enLista) {
            $contenidoHtml .= "</ul>";
        }
    }
    return $contenidoHtml;
}

function obtenerProducto($conexion, $codigo)
{
    $sentenciaSql = "SELECT 'curso' AS tipo, codigo, nombre, proveedor, precio, precioAnterior, idArea, NULL AS codigoRelacionado
            FROM cursos WHERE codigo = ?";
    $producto = consultarFila($conexion, $sentenciaSql, "s", $codigo);

    if ($producto) {
        return $producto;
    }

    $sentenciaSql = "SELECT 'certificacion' AS tipo, ce.codigo, ce.nombre, ce.proveedor, ce.precio, NULL AS precioAnterior, ce.idArea,
                   cu.codigo AS codigoRelacionado
            FROM certificaciones ce
            LEFT JOIN cursos cu ON cu.idCurso = ce.idCursoRelacionado
            WHERE ce.codigo = ?";
    $producto = consultarFila($conexion, $sentenciaSql, "s", $codigo);

    return $producto;
}

function tieneAcceso($conexion, $idEstudiante, $codigo)
{
    if (!$idEstudiante || !$codigo) {
        return false;
    }
    $fila = consultarFila($conexion, "CALL sp_tieneAcceso(?, ?)", "is", $idEstudiante, $codigo);
    return $fila["acceso"] == 1;
}

function calcularCarrito($conexion)
{
    $productos = [];
    $total = 0;
    $codigos = isset($_SESSION["carrito"]) ? $_SESSION["carrito"] : [];
    $idEstudiante = $_SESSION["idEstudiante"] ?? 0;

    foreach ($codigos as $codigo) {
        $producto = obtenerProducto($conexion, $codigo);
        if (!$producto) {
            continue;
        }
        $producto["descuento"] = false;
        $producto["precioFinal"] = $producto["precio"];

        if ($producto["tipo"] == "certificacion" && $producto["codigoRelacionado"] != null) {
            $relacionado = $producto["codigoRelacionado"];
            if (in_array($relacionado, $codigos) || tieneAcceso($conexion, $idEstudiante, $relacionado)) {
                $producto["descuento"] = true;
                $producto["precioFinal"] = round($producto["precio"] * 0.8, 2);
            }
        }

        $total += $producto["precioFinal"];
        $productos[] = $producto;
    }

    return ["productos" => $productos, "total" => $total];
}

function tokenCsrf()
{
    if (empty($_SESSION["token"])) {
        $_SESSION["token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["token"];
}

function validarCsrf()
{
    return isset($_POST["token"], $_SESSION["token"]) && hash_equals($_SESSION["token"], $_POST["token"]);
}

function verificarAdmin()
{
    if (!isset($_SESSION["idUsuario"])) {
        header("Location: admin.php?vista=ingresar");
        exit;
    }
}

function verificarEstudiante($volver)
{
    if (!isset($_SESSION["idEstudiante"])) {
        header("Location: cuenta.php?vista=ingresar&volver=" . urlencode($volver));
        exit;
    }
}

function destinoSeguro($volver)
{
    if (preg_match('/^[A-Za-z]+\.php(\?[A-Za-z0-9=&]*)?$/', $volver)) {
        return $volver;
    }
    return "cuenta.php";
}

function guardarMensaje($texto, $tipo = "success")
{
    $_SESSION["mensaje"] = ["texto" => $texto, "tipo" => $tipo];
}

function mostrarMensaje()
{
    if (isset($_SESSION["mensaje"])) {
        $mensajeGuardado = $_SESSION["mensaje"];
        unset($_SESSION["mensaje"]);
        return '<div class="alert alert-' . escaparTexto($mensajeGuardado["tipo"]) . '">' . escaparTexto($mensajeGuardado["texto"]) . '</div>';
    }
    return "";
}

function colorOscuro($color)
{
    $colores = ["#1f4e8c" => "#14335c", "#6a3fa0" => "#452868", "#0f7a8a" => "#0a525d"];
    return $colores[$color] ?? "#1c2733";
}

function consultar($conexion, $sentenciaSql, $tipos, $parametros, $variasFilas)
{
    $consulta = $conexion->prepare($sentenciaSql);
    $consulta->bind_param($tipos, ...$parametros);
    $consulta->execute();
    $resultado = $consulta->get_result();
    $datos = $variasFilas ? $resultado->fetch_all(MYSQLI_ASSOC) : $resultado->fetch_assoc();
    $resultado->free();
    $consulta->close();
    return $datos;
}

function consultarFila($conexion, $sentenciaSql, $tipos, ...$parametros)
{
    return consultar($conexion, $sentenciaSql, $tipos, $parametros, false);
}

function consultarFilas($conexion, $sentenciaSql, $tipos, ...$parametros)
{
    return consultar($conexion, $sentenciaSql, $tipos, $parametros, true);
}


function mostrarTarjetasCursos($conexion, $idArea, $imagenes, $imagenPredeterminada)
{
    $cursos = consultarFilas($conexion, "SELECT * FROM cursos WHERE idArea = ? ORDER BY idCurso", "i", $idArea);
    if (!$cursos) {
        echo "<p>No hay cursos disponibles en esta área.</p>";
    }
    foreach ($cursos as $curso):
        $imagen = $imagenes[$curso["codigo"]] ?? $imagenPredeterminada;
        ?>
        <article class="tarjetaCurso">
          <img class="tarjetaImagen" src="../images/stock/<?= escaparTexto($imagen) ?>" alt="<?= escaparTexto($curso['nombre']) ?>" loading="lazy">
          <div class="contenidoTarjeta">
            <span class="nivelPrincipiante"><?= escaparTexto($curso["nivel"]) ?></span>
            <h3 class="encabezadoTarjeta"><?= escaparTexto($curso["nombre"]) ?></h3>
            <p class="nombreProveedor"><?= escaparTexto($curso["proveedor"]) ?></p>
            <p class="textoTemas"><?= escaparTexto($curso["descripcion"]) ?></p>
          </div>
          <div class="pieTarjeta">
            <div class="bloquePrecio">
              <span class="precioActual"><?= formatoPrecio($curso["precio"]) ?></span>
              <?php if ($curso["precioAnterior"] > $curso["precio"]): ?>
                <span class="precioAnterior"><?= formatoPrecio($curso["precioAnterior"]) ?></span>
                <span class="etiquetaOferta">Oferta</span>
              <?php endif; ?>
            </div>
            <div class="acciones">
              <form action="../php/carrito.php" method="post">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="codigo" value="<?= escaparTexto($curso['codigo']) ?>">
                <button class="btnCarrito" type="submit">Añadir al carrito</button>
              </form>
              <a class="btnIrCurso" href="../php/curso.php?codigo=<?= urlencode($curso['codigo']) ?>">Ir al curso</a>
            </div>
          </div>
        </article>
        <?php
    endforeach;
}
