<?php
// Funciones que se usan en varias páginas

// Escapa el texto antes de mostrarlo en HTML (evita XSS)
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, "UTF-8");
}

// Muestra el precio como $25.00 o Gratis
function formatoPrecio($precio)
{
    if ($precio == 0) {
        return "Gratis";
    }
    return "$" . number_format($precio, 2);
}

// Cantidad de productos en el carrito (para el menú)
function cantidadCarrito()
{
    return isset($_SESSION["carrito"]) ? count($_SESSION["carrito"]) : 0;
}

// Muestra el contenido de una lección o guía.
// Los párrafos van separados por una línea en blanco y las líneas con "- " se muestran como lista.
function mostrarTexto($texto)
{
    $html = "";
    $parrafos = preg_split('/\R\R+/', trim($texto));
    foreach ($parrafos as $parrafo) {
        $lineas = preg_split('/\R/', $parrafo);
        $enLista = false;
        foreach ($lineas as $linea) {
            if (str_starts_with($linea, "- ")) {
                if (!$enLista) {
                    $html .= "<ul>";
                    $enLista = true;
                }
                $html .= "<li>" . e(substr($linea, 2)) . "</li>";
            } else {
                if ($enLista) {
                    $html .= "</ul>";
                    $enLista = false;
                }
                $html .= "<p>" . e($linea) . "</p>";
            }
        }
        if ($enLista) {
            $html .= "</ul>";
        }
    }
    return $html;
}

// Busca un curso o una certificación por su código.
// El precio siempre se toma de la BD, nunca del formulario.
function obtenerProducto($conexion, $codigo)
{
    $sql = "SELECT 'curso' AS tipo, codigo, nombre, proveedor, precio, idArea, NULL AS codigoRelacionado
            FROM cursos WHERE codigo = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($producto) {
        return $producto;
    }

    $sql = "SELECT 'certificacion' AS tipo, ce.codigo, ce.nombre, ce.proveedor, ce.precio, ce.idArea,
                   cu.codigo AS codigoRelacionado
            FROM certificaciones ce
            LEFT JOIN cursos cu ON cu.idCurso = ce.idCursoRelacionado
            WHERE ce.codigo = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $producto; // null si no existe
}

// ¿El estudiante ya compró este curso o certificación? (procedimiento almacenado)
function tieneAcceso($conexion, $idEstudiante, $codigo)
{
    if (!$idEstudiante || !$codigo) {
        return false;
    }
    $stmt = $conexion->prepare("CALL sp_tieneAcceso(?, ?)");
    $stmt->bind_param("is", $idEstudiante, $codigo);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila["acceso"] == 1;
}

// Arma la lista del carrito con precios finales.
// Regla del sitio: 20% de descuento en la certificación si el curso relacionado
// está en el carrito o el estudiante ya lo compró antes.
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

// Token para proteger los formularios (CSRF)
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

// Si no hay sesión de administrador, regresa al login
function verificarAdmin()
{
    if (!isset($_SESSION["idUsuario"])) {
        header("Location: login.php");
        exit;
    }
}

// Si no hay sesión de estudiante, va al login y luego regresa a la página donde estaba
function verificarEstudiante($volver)
{
    if (!isset($_SESSION["idEstudiante"])) {
        header("Location: loginEstudiante.php?volver=" . urlencode($volver));
        exit;
    }
}

// Solo se permite regresar a páginas PHP del propio sitio (evita redirecciones a otros sitios)
function destinoSeguro($volver)
{
    if (preg_match('/^[A-Za-z]+\.php(\?[A-Za-z0-9=&]*)?$/', $volver)) {
        return $volver;
    }
    return "misCursos.php";
}

// Mensaje que se muestra una sola vez (después de una redirección)
function guardarMensaje($texto, $tipo = "success")
{
    $_SESSION["mensaje"] = ["texto" => $texto, "tipo" => $tipo];
}

function mostrarMensaje()
{
    if (isset($_SESSION["mensaje"])) {
        $m = $_SESSION["mensaje"];
        unset($_SESSION["mensaje"]);
        return '<div class="alert alert-' . e($m["tipo"]) . '">' . e($m["texto"]) . '</div>';
    }
    return "";
}

// Color oscuro de cada área para el encabezado (el mismo que usan las páginas HTML)
function colorOscuro($color)
{
    $colores = ["#1f4e8c" => "#14335c", "#6a3fa0" => "#452868", "#0f7a8a" => "#0a525d"];
    return $colores[$color] ?? "#1c2733";
}
