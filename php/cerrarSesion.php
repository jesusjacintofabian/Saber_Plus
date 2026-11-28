<?php
session_start();
// Se borran solo los datos del administrador (si hay un estudiante conectado, sigue conectado)
unset($_SESSION["idUsuario"], $_SESSION["nombreAdmin"]);
session_regenerate_id(true);
header("Location: login.php");
exit;
