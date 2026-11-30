<?php

$servidor = "localhost";
$usuarioBaseDatos = "root";
$claveBaseDatos = "";
$nombreBaseDatos = "saberplus";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli($servidor, $usuarioBaseDatos, $claveBaseDatos, $nombreBaseDatos);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $error) {

    die("No se pudo conectar con la base de datos. Revisa que MySQL esté encendido y que importaste bd/saberplus.sql.");
}
