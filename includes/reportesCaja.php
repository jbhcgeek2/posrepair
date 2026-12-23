<?php 

session_start();

if(!empty($_SESSION['usuarioPOS'])){
  //insertamos los archivos que necesitamos
  include("articulos.php");
  include("usuarios.php");
  include("conexion.php");
  include("empresas.php");

  $usuario = $_SESSION['usuarioPOS'];
  $empresa = datoEmpresaSesion($usuario,"id");
  $empresa = json_decode($empresa);
  $idEmpresaSesion = $empresa->dato;

  $dataUSer = getDataUser($usuario,$idEmpresaSesion);
  $dataUSer = json_decode($dataUSer);
  $idSucursal = $dataUSer->sucursalID;
  $idUsuario = $dataUSer->idUsuario;
  
  // $idSucursal = json_decode($datosUsuario)->sucursalID;
  // $idUsuario = json_decode($datosUsuario)->idUsuario;

  $tipoRol = verTipoUsuario($usuario);
  $tipoUsuario = json_decode($tipoRol);
  $rolUsuario = "";
  // print_r($tipoUsuario);
  if($tipoUsuario->status == "ok"){
    $rolUsuario = $tipoUsuario->data;
  }else{
    $rolUsuario = "error";
  }

  if(!empty($_POST['tipoReporte'])){
    //reportes por periodo, ver includes/reportesPeriodo.php
    include("reportesPeriodo.php");
    $filtros = filtrosReporte($_POST,$idEmpresaSesion,$rolUsuario,$idSucursal,$idUsuario);
    if($filtros === false){
      $res = ['status'=>'error','mensaje'=>'Asegurate de indicar fechas validas.'];
      echo json_encode($res);
    }else{
      try {
        $reporte = generaReporte($conexion,$_POST['tipoReporte'],$filtros);
        if($reporte === false){
          $res = ['status'=>'error','mensaje'=>'Reporte no disponible.'];
        }else{
          $res = ['status'=>'ok','data'=>$reporte,'mensaje'=>'operationComplete'];
        }
        echo json_encode($res);
      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ocurrio un error al generar el reporte.'];
        echo json_encode($res);
      }
    }
  }elseif(!empty($_POST['fechaIniBus'])){
    //seccion para realizar la busqeuda de ventas por fecha
    $fechaIni = $_POST['fechaIniBus'];
    $fechaFin = $_POST['fechaFinBus'];

    //el administrador ve toda la empresa, el encargado su sucursal y los demas solo sus ventas
    $extra = "";
    $extraGasto = "";
    $tipos = "iss";
    $valores = [$idEmpresaSesion,$fechaIni,$fechaFin];
    if($rolUsuario == "Encargado"){
      $extra = " AND b.sucursalID = ?";
      $extraGasto = " AND sucursalMovID = ?";
      $tipos .= "i";
      $valores[] = $idSucursal;
    }elseif($rolUsuario != "Administrador"){
      $extra = " AND a.usuarioID = ?";
      $extraGasto = " AND usuarioMov = ?";
      $tipos .= "i";
      $valores[] = $idUsuario;
    }

    //se muestra lo realmente cobrado, repartido entre los renglones de cada ticket
    $sql = "SELECT a.idVenta,a.fechaVenta,a.tipoPago,b.cantidadVenta,b.usuarioVenta,b.articuloID,b.trabajoID,
    c.nombreSuc,d.nombreArticulo,e.marca,e.modelo,f.nombreServicio,g.codigoChip,
    ROUND(b.subtotalVenta * a.totalVenta / NULLIF((SELECT SUM(z.subtotalVenta) FROM DETALLEVENTA z 
    WHERE z.ventaID = a.idVenta),0),2) AS montoCobrado 
    FROM VENTAS a INNER JOIN DETALLEVENTA b ON a.idVenta = b.ventaID 
    INNER JOIN SUCURSALES c ON b.sucursalID = c.idSucursal 
    LEFT JOIN ARTICULOS d ON b.articuloID = d.idArticulo 
    LEFT JOIN TRABAJOS e ON b.trabajoID = e.idTrabajo 
    LEFT JOIN SERVICIOS f ON e.servicioID = f.idServicio 
    LEFT JOIN DETALLECHIP g ON b.chipID = g.idChip 
    WHERE a.empresaID = ? AND (a.fechaVenta BETWEEN ? AND ?) $extra ORDER BY a.idVenta ASC, b.idDetalleVenta ASC";

    $sqlGasto = "SELECT montoMov,tipoMov FROM MOVCAJAS WHERE empresaMovID = ? AND 
    (fechaMovimiento BETWEEN ? AND ?) AND conceptoMov IN ('15','2') $extraGasto";

    $gastos = 0;
    $ingresos = 0;
    try {
      $queryGasto = mysqli_prepare($conexion, $sqlGasto);
      mysqli_stmt_bind_param($queryGasto,$tipos,...$valores);
      mysqli_stmt_execute($queryGasto);
      $resultGasto = mysqli_stmt_get_result($queryGasto);
      while($fetchGasto = mysqli_fetch_assoc($resultGasto)){
        if($fetchGasto['tipoMov'] == "E"){
          //es un ingreso extra
          $ingresos = $ingresos + $fetchGasto['montoMov'];
        }else{
          //es un gasto
          $gastos = $gastos + $fetchGasto['montoMov'];
        }
      }//fin del while

      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,$tipos,...$valores);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      $datos = ['tabla'=>[],'gastos'=>$gastos,'ingresos'=>$ingresos];
      while($fetch = mysqli_fetch_assoc($result)){
        //verificamos si la venta fue producto o servicio
        if(!empty($fetch['articuloID'])){
          $nombreCosa = $fetch['nombreArticulo']." ".$fetch['codigoChip'];
          $esServicio = "No";
        }else{
          $nombreCosa = $fetch['nombreServicio']." - ".$fetch['marca']." ".$fetch['modelo'];
          $esServicio = "Si";
        }
        $datos['tabla'][] = ['venta'=>$fetch['idVenta'],'producto'=>mb_strtoupper(trim($nombreCosa)),
        'cantidad'=>$fetch['cantidadVenta'],'totalVenta'=>$fetch['montoCobrado'] ?? 0,'usuario'=>$fetch['usuarioVenta'],
        'sucursalVenta'=>$fetch['nombreSuc'],'fechaVenta'=>$fetch['fechaVenta'],'tipoPago'=>$fetch['tipoPago'],
        'servicio'=>$esServicio];
      }//fin del while
      $res = ["status"=>"ok","data"=>$datos];
      echo json_encode($res);
    } catch (\Throwable $th) {
      $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al consultar las ventas."];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['fechaIniMov'])){
    //seccion para buscar movimienots de efectivo
    $fechaIniMov = $_POST['fechaIniMov'];
    $fechaFinMov = $_POST['fechaFinMov'];
    $extra = "";
    $tipos = "iss";
    $valores = [$idEmpresaSesion,$fechaIniMov,$fechaFinMov];
    if($rolUsuario == "Encargado"){
      $extra = " AND a.sucursalMovID = ?";
      $tipos .= "i";
      $valores[] = $idSucursal;
    }elseif($rolUsuario != "Administrador"){
      $extra = " AND a.usuarioMov = ?";
      $tipos .= "i";
      $valores[] = $idUsuario;
    }

    $sql = "SELECT a.*,b.userName AS usmov,c.nombreSuc AS sucNameMov,d.nombreConcepto AS concepName 
    FROM MOVCAJAS a LEFT JOIN USUARIOS b ON b.idUsuario = a.usuarioMov 
    LEFT JOIN SUCURSALES c ON c.idSucursal = a.sucursalMovID 
    LEFT JOIN CONCEPTOSMOV d ON d.idConcepto = a.conceptoMov 
    WHERE a.empresaMovID = ? AND (a.fechaMovimiento BETWEEN ? AND ?) $extra ORDER BY a.idMov ASC";

    try {
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,$tipos,...$valores);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      $data = [];
      while($fetch = mysqli_fetch_assoc($result)){
        $data[] = $fetch;
      }//fin del while
      $res = ["status"=>"ok","data"=>count($data) > 0 ? $data : "NoData"];
      echo json_encode($res);
    } catch (\Throwable $th) {
      //error al consultar los movimientos de caja
      $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al consultar los movimientos de caja."];
      echo json_encode($res);
    }


  }elseif(!empty($_POST['fechaIniMerca'])){
    //seccion para buscar salidas y entrada por mercancia
    $fechaIniMerca = $_POST['fechaIniMerca'];
    $fechaFinMerca = $_POST['fechaFinMerca'];
    $extra = "";
    $tipos = "iss";
    $valores = [$idEmpresaSesion,$fechaIniMerca,$fechaFinMerca];
    if($rolUsuario != "Administrador"){
      //los demas usuarios solo ven los movimientos de su sucursal
      $extra = " AND b.sucursalID = ?";
      $tipos .= "i";
      $valores[] = $idSucursal;
    }

    $sql = "SELECT a.idSucursal,a.nombreSuc,b.*,c.nombreArticulo AS nombreProdMov 
    FROM SUCURSALES a INNER JOIN DETALLEINGRESO b ON a.idSucursal = b.sucursalID 
    LEFT JOIN ARTICULOS c ON c.idArticulo = b.prodMov WHERE 
    a.empresaSucID = ? AND (b.fechaMov BETWEEN ? AND ?) $extra ORDER BY b.idDetalleIngreso ASC";

    try {
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,$tipos,...$valores);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      $data = [];
      while($fetch = mysqli_fetch_assoc($result)){
        if($rolUsuario != "Administrador"){
          //el precio de compra solo es visible para el administrador
          $fetch['precioCompra'] = "";
        }
        $data[] = $fetch;
      }//fin del while
      $res = ["status"=>"ok","data"=>count($data) > 0 ? $data : "NoData"];
      echo json_encode($res);
    } catch (\Throwable $th) {
      //error en la consulta de movimientos
      $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al consultar los movimientos de mercancia."];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['fecIniUser'])){
    // seccion para realizar la busqueda de ventas por usuario y fechas

    $fechaIni = $_POST['fecIniUser'];
    $fechaFin = $_POST['fecFinUSer'];
    $userVenta = $_POST['repUserVent'];

    //se validan empresa y rol, y se muestra lo realmente cobrado
    $sql = "SELECT a.idVenta,a.fechaVenta,b.cantidadVenta,b.articuloID,b.trabajoID,d.nombreSuc,c.nombreArticulo,
    e.marca,e.modelo,f.nombreServicio,ROUND(b.subtotalVenta * a.totalVenta / NULLIF((SELECT SUM(z.subtotalVenta) 
    FROM DETALLEVENTA z WHERE z.ventaID = a.idVenta),0),2) AS subtotalVenta 
    FROM VENTAS a INNER JOIN DETALLEVENTA b ON a.idVenta = b.ventaID 
    INNER JOIN SUCURSALES d ON b.sucursalID = d.idSucursal 
    LEFT JOIN ARTICULOS c ON b.articuloID = c.idArticulo 
    LEFT JOIN TRABAJOS e ON b.trabajoID = e.idTrabajo 
    LEFT JOIN SERVICIOS f ON e.servicioID = f.idServicio 
    WHERE a.empresaID = ? AND COALESCE(NULLIF(a.usuarioVenta,0),a.usuarioID) = ? AND a.fechaVenta BETWEEN ? AND ? 
    ORDER BY a.idVenta ASC";
    try {
      if($rolUsuario != "Administrador"){
        $userVenta = $idUsuario;
      }
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,"iiss",$idEmpresaSesion,$userVenta,$fechaIni,$fechaFin);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      $data = [];
      while($fetch = mysqli_fetch_assoc($result)){
        $fila = $fetch;
        //verificamos si es trabajo o articulo
        if($fetch['articuloID'] != null){
          $fila['dataArticulo'] = ['nombreArticulo'=>$fetch['nombreArticulo']];
        }else{
          $fila['dataTrabajo'] = ['marca'=>$fetch['marca'],'modelo'=>$fetch['modelo'],'nombreServicio'=>$fetch['nombreServicio']];
        }
        $data[] = $fila;
      }//fin del while
      if(count($data) > 0){
        $res = ['status'=>'ok','data'=>$data,'mensaje'=>'operationSuccess'];
      }else{
        //sin datos
        $res = ['status'=>'ok','data'=>'noData','mensaje'=>'noData'];
      }
      echo json_encode($res);
    } catch (\Throwable $th) {
      $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar el reporte.'];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['fechaIniVen'])){
    //metodo para buscar la venta de productos por fechas y sucursal
    $fechaIni = $_POST['fechaIniVen'];
    $fechaFin = $_POST['fechaFinVen'];
    $sucVenta = $_POST['sucVentas'];

    if($fechaFin >= $fechaIni){
      //verificamos si se indico una sucursal o todas
      $extra = "";
      $tipos = "iss";
      $valores = [$idEmpresaSesion,$fechaIni,$fechaFin];
      if($sucVenta != "" && $sucVenta != "todas"){
        $extra = " AND a.sucursalID = ?";
        $tipos .= "i";
        $valores[] = $sucVenta;
      }
      $sql = "SELECT a.articuloID,c.nombreArticulo,SUM(a.cantidadVenta) AS vendidos,
      ROUND(SUM(a.subtotalVenta * b.totalVenta / NULLIF((SELECT SUM(z.subtotalVenta) FROM DETALLEVENTA z 
      WHERE z.ventaID = b.idVenta),0)),2) AS importe 
      FROM DETALLEVENTA a INNER JOIN VENTAS b ON a.ventaID = b.idVenta 
      INNER JOIN ARTICULOS c ON a.articuloID = c.idArticulo 
      WHERE b.empresaID = ? AND (b.fechaVenta BETWEEN ? AND ?) $extra 
      GROUP BY a.articuloID,c.nombreArticulo ORDER BY vendidos DESC, c.nombreArticulo ASC";

      try {
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt,$tipos,...$valores);
        mysqli_stmt_execute($stmt);
        $query = mysqli_stmt_get_result($stmt);
        $x = 0;
        $data = [];
        while($fetch = mysqli_fetch_assoc($query)){
          $data[$x] = $fetch;
          $x++;
        }//fin del while

        $res = ['status'=>'ok','data'=>$data];
        echo json_encode($res);
      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar la informacion: '.$th];
        echo json_encode($res);
      }
    }else{
      //fechas incorrectas
      $res = ['status'=>'error','mensaje'=>'Asegurate de indicar fechas validas.'];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['fechaIniRefa'])){
    //metodo para buscar refacciones en trabajos
    $fechaIni = $_POST['fechaIniRefa'];
    $fechaFin = $_POST['fechaFinRefa'];

    //primero verificamos que las fechas sean validas
    if($fechaFin >= $fechaIni){
      //buscamos
      $sql = "SELECT * FROM DETALLETRABAJO a INNER JOIN TRABAJOS c 
      ON a.trabajoID = c.idTrabajo INNER JOIN SERVICIOS d ON c.servicioID = d.idServicio
      WHERE (a.fechaMovimiento BETWEEN ? AND ?) AND a.empresaID = ?";

      try {
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt,"ssi",$fechaIni,$fechaFin,$idEmpresaSesion);
        mysqli_stmt_execute($stmt);
        $query = mysqli_stmt_get_result($stmt);
        $data = [];
        $x = 0;
        while($fetch = mysqli_fetch_assoc($query)){
          $data[$x] = $fetch;
          $x++;
        }//fin del while

        $res = ['status'=>'ok','data'=>$data,'mensaje'=>'operationComplete'];
        echo json_encode($res);

      } catch (\Throwable $th) {
        //error de base de datos
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error: '.$th];
        echo json_encode($res);
      }
    }else{
      //fechas invalidas
      $res = ['status'=>'error','mensaje'=>'Indique fechas validas'];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['fechaIniTrab'])){
    //seccion para ver los trabajos realizados
    $fechaIniTrab = $_POST['fechaIniTrab'];
    $fechaFinTrab = $_POST['fechaFinTrab'];
    if($fechaFinTrab >= $fechaIniTrab){
      
      $sql = "SELECT * FROM TRABAJOS a INNER JOIN SERVICIOS b ON 
      a.servicioID = b.idServicio WHERE (a.fechaTermino BETWEEN ? AND ?)
      AND a.empresaID = ? ORDER BY a.fechaTermino DESC";

      try {
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt,"ssi",$fechaIniTrab,$fechaFinTrab,$idEmpresaSesion);
        mysqli_stmt_execute($stmt);
        $query = mysqli_stmt_get_result($stmt);
        $datos = [];
        $x = 0;
        while($fetch = mysqli_fetch_assoc($query)){
          $datos[$x] = $fetch;
          $x++;
        }//fin del while

        $res = ['status'=>'ok','data'=>$datos,'mensaje'=>'operationComplete'];
        echo json_encode($res);

      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error interno: '.$th];
        echo json_encode($res);  
      }
    }else{
      $res = ['status'=>'error','mensaje'=>'Asegurate de indicar fechas correctas.'];
      echo json_encode($res);
    }
  }
}else{
  //sin sesion
}

?>