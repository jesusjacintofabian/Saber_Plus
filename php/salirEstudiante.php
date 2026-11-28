<?php
session_start();
// Se borran los datos del estudiante y su carrito
unset($_SESSION["idEstudiante"], $_SESSION["nombreEstudiante"], $_SESSION["carrito"]);
session_regenerate_id(true);
header("Location: ../html/index.html");
exit;
