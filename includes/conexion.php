<?php

//para no saturar el servidor, en cada peticion se reutiliza la conexion que ya este abierta.
//si una funcion maneja su propia transaccion, debe indicar $conexionNueva = true antes del require
$conexionViva = false;
if(empty($conexionNueva) && !empty($GLOBALS['conexionAbierta'])){
  try {
    $conexionViva = mysqli_thread_id($GLOBALS['conexionAbierta']) > 0;
  } catch (\Throwable $th) {
    //la conexion ya fue cerrada, se abrira una nueva
    $conexionViva = false;
  }
}

if($conexionViva){
  $conexion = $GLOBALS['conexionAbierta'];
}elseif(gethostname() == "DESKTOP-AUI7NQT"){
  $us = "root";
  $pw = "#Tecuani.Joel";
  $ht = "localhost";
  $db = "u427759545_cierre022026";

  $conexion = mysqli_connect($ht,$us,$pw)or die
  ("Ocurrio un error al comunicarse con la base de datos: ".mysqli_error($conexion));
  mysqli_select_db($conexion, $db)or die("No se establecio la conexion con la tabla: ".mysqli_error($conexion));
  mysqli_set_charset($conexion, "utf8");
  date_default_timezone_set('America/Mazatlan');
}else{
  $us = "u427759545_adminRepair";
  $pw = "Af=c[KM3Kn.d7uf4*";
  $ht = "localhost";
  $db = "u427759545_postrepair";

  $conexion = mysqli_connect($ht,$us,$pw)or die
  ("Ocurrio un error al comunicarse con la base de datos: ".mysqli_error($conexion));
  mysqli_select_db($conexion, $db)or die("No se establecio la conexion con la tabla: ".mysqli_error($conexion));
  mysqli_set_charset($conexion, "utf8");
  date_default_timezone_set('America/Mazatlan');
}

if(!$conexionViva && empty($conexionNueva)){
  $GLOBALS['conexionAbierta'] = $conexion;
}
?>