<?php 
  session_start();

  if(!empty($_SESSION['usuarioPOS'])){
    //se detecto la sesion, cargamos las funciones
    include("empresas.php");
    include("conexion.php");
    include("usuarios.php");
    include("trabajos.php");
    include("articulos.php");
    include("cliente.php");

    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
		$empresa = json_decode($empresa);
		$idEmpresaSesion = $empresa->dato;

    $dataUSer = getDataUser($usuario,$idEmpresaSesion);
		$dataUSer = json_decode($dataUSer);
		$idSucursalN = $dataUSer->sucursalID;
    $idUsuario = $dataUSer->idUsuario;
    

    //verificamos la existencia de metodos
    if(!empty($_POST['servCheck'])){
      //verificamos la existencia y precio de un servicio
      $idServ = $_POST['servCheck'];

      $sql = "SELECT * FROM SERVICIOS WHERE empresaID = '$idEmpresaSesion' 
      AND idServicio = '$idServ'";
      try {
        $query = mysqli_query($conexion, $sql);

        if(mysqli_num_rows($query) == 1){
          $fetch = mysqli_fetch_assoc($query);
          $precio = "";
          if($fetch['precioFijo'] == 1){
            $precio = $fetch['precioFijo'];
          }else{
            $precio = "0";
          }
          $res = ['status'=>'ok','mensaje'=>'operationComplete','data'=>$precio];
          echo json_encode($res);
        }else{
          //servicio no localizado
          $res = ['status'=>'error','mensaje'=>'No se localizo el servicio'];
          echo json_encode($res);
        }
      } catch (\Throwable $th) {
        //error de consulta BD
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al consultar el servicio'];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['clienteTrabajo'])){
      //seccion para dar de alta un nuevo trabajo
      //verificamos que esten capturados todos los campos
      $requeridos = ['clienteTrabajo','fechaServicio','tipoDispositivo','tipoServicio','marcaServicio',
      'modeloServicio','descripcionProblema'];
      $pasa = 0;

      for ($i=0; $i < count($requeridos); $i++) { 
        $valorCampo = $_POST[$requeridos[$i]];

        if(empty($valorCampo)){
          //campo vacio
          $pasa = 1;
        }
      }//fin del for

      if($pasa == 0){
        //captuiramos los datos en variables
        $cliente = $_POST['clienteTrabajo'];
        $fechaAlta = $_POST['fechaServicio'];
        $tipoDispo = $_POST['tipoDispositivo'];
        $tipoServ = $_POST['tipoServicio'];
        $marca = $_POST['marcaServicio'];
        $modeloServicio = $_POST['modeloServicio'];
        $serieDispo = $_POST['numberDevice'];
        $accesorios = $_POST['accesorioServicio'];
        $problema = $_POST['descripcionProblema'];
        $observacion = $_POST['observServicio'];
        $contraDispo = $_POST['contraDisp'];
        $fechaEntrega = $_POST['fechaEntrega'];
        $costoServ = $_POST['costoServicio'];
        $anticipo = $_POST['anticipoServicio'];
        //verificamos que la fecha no sea pasada
        $fechaActual = date('Y-m-d');
        $horaActual = date('H:i:s');

        if($fechaAlta <= $fechaActual){
          if($fechaEntrega >= $fechaActual){
            //verificamos si el cliente existe
            $existeCliente = verCliente($cliente,$idEmpresaSesion);
            if(json_decode($existeCliente)->status == "ok"){
              //las fechas son correectas, podemos registrar el producto
              $nuevoTrabajo = altaTrabajo($cliente,$fechaAlta,$tipoDispo,$tipoServ,$marca,$modeloServicio,
              $serieDispo,$accesorios,$problema,$observacion,$contraDispo,$fechaEntrega,$costoServ,$anticipo,
              $usuario,$idSucursalN,$idEmpresaSesion,$idUsuario);

              //verificamos la respuesta para registrar el ticket
              if($anticipo > 0){
                //el trabajo tiene anticipo, asi que registramos el movimiento en cajas
                //vamos a ahcer las cosas al revez, primero insertaremos la venta y despues el detalle venta
                $sqlAux1 = "SELECT COUNT(*) AS numVentasByUser FROM VENTAS WHERE usuarioID = '$idUsuario' AND empresaID = '$idEmpresaSesion'";
                $queryAux1 = mysqli_query($conexion, $sqlAux1);
                $fetchAux1 = mysqli_fetch_assoc($queryAux1);
                $numT = $fetchAux1['numVentasByUser']+1;

                $sqlAux2 = "INSERT INTO VENTAS (num_comprobante,fechaVenta,horaVenta,totalVenta,montoPago,cambioPago,
                tipoPago,clienteID,empresaID,usuarioID) VALUES ('$numT','$fechaActual','$horaActual','$anticipo',
                '$anticipo','0','Efectivo','$cliente','$idEmpresaSesion','$idUsuario')";
                try {
                  $queryAux2 = mysqli_query($conexion, $sqlAux2);
                  $idVenta = mysqli_insert_id($conexion);
                  $datosTrab = json_decode($nuevoTrabajo);
                  $idTrabajo = $datosTrab->data;
                  //ahora insertamos el detalleventa
                  $sqlAux3 = "INSERT INTO DETALLEVENTA (cantidadVenta,precioUnitario,subtotalVenta,usuarioVenta,
                  sucursalID,trabajoID,ventaID) VALUES ('1','$anticipo','$anticipo','$usuario','$idSucursalN',
                  '$idTrabajo','$idVenta')";
                  try {
                    $queryAux3 = mysqli_query($conexion, $sqlAux3);
                    //hasta aqui podemos tar por terminado el alta del trabajo
                    echo $nuevoTrabajo;
                  } catch (\Throwable $th) {
                    //ocurrio un error al insertar el detalleventa
                    $res =['status'=>'error','mensaje'=>'Ocurrio un error al insertar el detalle de venta: '.$th];
                    echo json_encode($res);
                  }
                } catch (\Throwable $th) {
                  //ocurrio un error al insertar la venta
                  $res =['status'=>'error','mensaje'=>'Ocurrio un error al insertar la venta: '.$th];
                  echo json_encode($res);
                }
              }else{
                echo $nuevoTrabajo;
              }
            }else{
              //no se indico un cliente correcto
              $res =['status'=>'error','mensaje'=>'Asegurate de seleccionar el cliente de manera correcta.'];
              echo json_encode($res);
            }
          }else{
            //fecha de entrega incorrecta
            $res = ['status'=>'error','mensaje'=>'Asegurate de ingresar una fecha de entrega correcta.'];
            echo json_encode($res);
          }
        }else{
          //fecha de alta incorrecta
          $res = ['status'=>'error','mensaje'=>'No se pueden ingresar fechas futuras.'];
          echo json_encode($res);
        }
        
      }else{
        //ocurrieron errores en los campos
        $res = ['status'=>'error','mensaje'=>'Asegurate de capturar todos los campos requeridos'];
        echo json_encode($res);
      }

    }elseif(!empty($_POST['trabajoStatus'])){
      //metodo para actualizar el estatus de un trabajo
      $idTrabajo = $_POST['trabajoStatus'];
      $status = $_POST['nuevoStatus'];

      $sql = "UPDATE TRABAJOS SET estatusTrabajo = '$status' WHERE idTrabajo = '$idTrabajo' AND 
      empresaID = '$idEmpresaSesion'";
      try {
        $query = mysqli_query($conexion, $sql);
        //se completo el registro
        $res = ['status'=>'ok','mensaje'=>'operationComplete'];
        echo json_encode($res);

      } catch (\Throwable $th) {
        //error al actualizar el estatus
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al actualizar el estatus: '.$th];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['getAtArti'])){
      $categoria = $_POST['getAtArti'];
      
      $sql = "SELECT * FROM ARTICULOS a INNER JOIN ARTICULOSUCURSAL b ON a.idArticulo = b.articuloID 
      WHERE a.categoriaID = '$categoria' AND b.sucursalID = '$idSucursalN' AND b.existenciaSucursal > '0'";
      try {
        $query = mysqli_query($conexion, $sql);
        if(mysqli_num_rows($query) > 0){
          $datos = [];
          $x = 0;
          while($fetch = mysqli_fetch_assoc($query)){
            $datos[$x] = $fetch;
            $x++;
          }//fin del while
          $res = ['status'=>'ok','data'=>$datos];
          echo json_encode($res);
        }else{
          //sin articulos
          $res = ['status'=>'ok','data'=>'noData'];
          echo json_encode($res);
        }
      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al consultar los articulos disponibles'];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['artiServicio'])){
      //seccion para registrar la pieza a un servicio/trabajo
      $articulo = $_POST['artiServicio'];
      $precioArticulo = $_POST['precioArtiServ'];
      $cantidadArti = $_POST['cantidadArtiServ'];
      $totalArti = $_POST['totalArtiServ'];
      $trabajo = $_POST['trabajoArtiServ'];
      $fecha = date('Y-m-d');
      $hora = date('H:i:s');
      $nombreArti = getNameProd($articulo,$idEmpresaSesion);
      $nombreArti = json_decode($nombreArti)->data;

      $existenciaActual = getArtiSucursal($idSucursalN,$articulo);
      $existenciaActual = json_decode($existenciaActual);
      if($existenciaActual->status == "ok" && $existenciaActual->mensaje == "operationSuccess"){
        //verificamos si cuenta con la cantidad necesaria
        if($existenciaActual->data >= $cantidadArti){
          //si se cuenta con el inventario suficiente, consultramos el nombre

          //primero insertaremos y despues descontaremos la pieza
          $sql = "INSERT INTO DETALLETRABAJO (nombreDetalle,articuloID,cantidad,precioUnitario,subTotalArticulo,
          sucursalID,empresaID,trabajoID,usuarioUtiliza,fechaMovimiento,horaMovimiento) VALUES 
          ('$nombreArti','$articulo','$cantidadArti','$precioArticulo','$totalArti','$idSucursalN','$idEmpresaSesion',
          '$trabajo','$usuario','$fecha','$hora')";
          try {
            $query = mysqli_query($conexion,$sql);
            //se inserto ahora, vamos a descontar el articulo del inventario
            $nuevaCantidad = $existenciaActual->data - $cantidadArti;

            $updateCant = setCantidad($nuevaCantidad,$articulo,$idSucursalN);
            $updateCant = json_decode($updateCant);
            if($updateCant->status == 'ok'){
              if($_POST['idCodEspe'] > 0){
                //se agrego un articulo/chip
                $codigoChip = $_POST['idCodEspe'];
                $sql2 = "UPDATE DETALLECHIP SET estatusChip = 'Vendido', fechaVenta = '$fecha',
                trabajoID = '$trabajo' WHERE idChip = '$codigoChip'";
                try {
                  $query2 = mysqli_query($conexion, $sql2);
                  //se completo el proceso
                  $res = ['status'=>'ok','mensaje'=>'operationComplete'];
                  echo json_encode($res);
                } catch (\Throwable $th) {
                  //error al registrar la venta del chip
                  $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error fatal, contacta a soporte tecnico.'];
                  echo json_encode($res);
                }
              }else{
                //hasta aqui se termina el proceso
                $res = ['status'=>'ok','mensaje'=>'operationComplete'];
                echo json_encode($res);
              }
              
            }else{
              //error, le decimos que contacte a soporte
              $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error fatal, contacta a soporte tecnico.'];
              echo json_encode($res);
            }
          } catch (\Throwable $th) {
            //no se proceso la consulta
            $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al insertar el articulo: '.$th];
            echo json_encode($res);
          }
        }else{
          //no cuenta con el inventario suficiente
          $res = ['status'=>'error','mensaje'=>'No cuentas con el inventario suficiente para registrar el articulo.'];
          echo json_encode($res);
        }
      }else{
        //no tiene inventario
        $res = ['status'=>'error','mensaje'=>'No se cuenta con inventario en la sucursal.'];
        echo json_encode($res);
      }

      

    }elseif(!empty($_POST['terminaTrabajo'])){
      $idTrabajo = $_POST['terminaTrabajo'];
      $precioFinal = $_POST['precioFinalTer'];
      $fecha = date('Y-m-d');
      $hora = date('H:i:s');

      $sql = "UPDATE TRABAJOS SET estatusTrabajo = 'Finalizado', fechaTermino = '$fecha', 
      horaTermino = '$hora', usuarioTermino = '$usuario', costoFinal = '$precioFinal' WHERE idTrabajo = '$idTrabajo'";
      try {
        $query = mysqli_query($conexion, $sql);
        //podemos dar por terminado
        $res = ['status'=>'ok','mensaje'=>'operationComplete'];
        echo json_encode($res);
      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al actualizar el trabajo: '.$th];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['paginaTrabajos'])){
      //listado paginado de trabajos con filtros, se usa en verTrabajos.php
      $pagina = intval($_POST['paginaTrabajos']);
      $porPagina = 20;
      $folio = trim($_POST['folioTrabajo'] ?? "");
      $estatus = $_POST['estatusTrabajo'] ?? "";
      $cliente = trim($_POST['clienteTrabajoBus'] ?? "");
      $sucursalBus = $_POST['sucursalTrabajo'] ?? "";
      $tipoFecha = $_POST['tipoFecha'] ?? "";
      $fechaIni = $_POST['fechaIniTra'] ?? "";
      $fechaFin = $_POST['fechaFinTra'] ?? "";

      //los nombres de los campos son fijos, los valores siempre se mandan en el bind
      $camposFecha = ["registro"=>"a.fechaTrabajo","entrega"=>"a.fechaEntrega",
      "termino"=>"a.fechaTermino","cobro"=>"a.fechaCobro"];
      $campoFecha = $camposFecha[$tipoFecha] ?? "a.fechaTrabajo";

      $filtros = "a.empresaID = ?";
      $tipos = "i";
      $valores = [$idEmpresaSesion];

      if($folio != ""){
        //el folio es unico por empresa, se ignora el estatus para que siempre lo encuentre
        $filtros .= " AND a.numTrabajo = ?";
        $tipos .= "s";
        $valores[] = ltrim($folio,"0#");
      }elseif($estatus == "pendientes"){
        $filtros .= " AND a.estatusTrabajo IN ('En Proceso','En Espera')";
      }elseif($estatus == "porCobrar"){
        $filtros .= " AND a.estatusTrabajo = 'Finalizado' AND a.fechaCobro IS NULL";
      }elseif($estatus != ""){
        $filtros .= " AND a.estatusTrabajo = ?";
        $tipos .= "s";
        $valores[] = $estatus;
      }
      if($cliente != ""){
        $filtros .= " AND (b.nombreCliente LIKE ? OR b.telefonoCliente LIKE ? OR CONCAT(a.marca,' ',a.modelo) LIKE ?)";
        $tipos .= "sss";
        $clienteLike = "%".$cliente."%";
        array_push($valores,$clienteLike,$clienteLike,$clienteLike);
      }
      if($sucursalBus > 0){
        $filtros .= " AND a.sucursalID = ?";
        $tipos .= "i";
        $valores[] = $sucursalBus;
      }
      if($fechaIni != ""){
        $filtros .= " AND $campoFecha >= ?";
        $tipos .= "s";
        $valores[] = $fechaIni;
      }
      if($fechaFin != ""){
        $filtros .= " AND $campoFecha <= ?";
        $tipos .= "s";
        $valores[] = $fechaFin;
      }

      try {
        $sql = "SELECT COUNT(*) AS totalTrabajos FROM TRABAJOS a LEFT JOIN CLIENTES b ON a.clienteID = b.idClientes 
        LEFT JOIN SERVICIOS c ON a.servicioID = c.idServicio WHERE $filtros";
        $query = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($query,$tipos,...$valores);
        mysqli_stmt_execute($query);
        $result = mysqli_stmt_get_result($query);
        $fetch = mysqli_fetch_assoc($result);
        $totalTrabajos = $fetch['totalTrabajos'];
        $totalPaginas = max(1,ceil($totalTrabajos / $porPagina));
        $pagina = min(max(1,$pagina),$totalPaginas);
        $inicio = ($pagina - 1) * $porPagina;

        $sql2 = "SELECT a.idTrabajo,a.numTrabajo,a.fechaTrabajo,a.fechaEntrega,a.estatusTrabajo,a.fechaCobro,
        a.tipoDispositivo,a.marca,a.modelo,b.nombreCliente,b.telefonoCliente,c.nombreServicio,d.nombreSuc 
        FROM TRABAJOS a LEFT JOIN CLIENTES b ON a.clienteID = b.idClientes 
        LEFT JOIN SERVICIOS c ON a.servicioID = c.idServicio LEFT JOIN SUCURSALES d ON a.sucursalID = d.idSucursal 
        WHERE $filtros ORDER BY CAST(a.numTrabajo AS UNSIGNED) DESC, a.idTrabajo DESC LIMIT ?,?";
        $tipos2 = $tipos."ii";
        $valores2 = $valores;
        array_push($valores2,$inicio,$porPagina);
        $query2 = mysqli_prepare($conexion, $sql2);
        mysqli_stmt_bind_param($query2,$tipos2,...$valores2);
        mysqli_stmt_execute($query2);
        $result2 = mysqli_stmt_get_result($query2);
        $datos = [];
        while($fetch2 = mysqli_fetch_assoc($result2)){
          $datos[] = $fetch2;
        }//fin del while
        $res = ['status'=>'ok','data'=>$datos,'total'=>$totalTrabajos,'pagina'=>$pagina,
        'paginas'=>$totalPaginas,'mensaje'=>'operationComplete'];
        echo json_encode($res);
      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar los trabajos.'];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['estatusBusqueda'])){
      //seccion para buscar trabajos por el estatus y nombre
      $estatus = $_POST['estatusBusqueda'];
      $cliente = $_POST['nombreCli'];
      $extra = "";
      if($estatus == "Finalizado"){
        $extra = " ORDER BY fechaTermino DESC";
      }

      // $sql = "SELECT * FROM TRABAJOS WHERE estatusTrabajo = '$estatus' AND empresaID = '$idEmpresaSesion' 
      // AND sucursalID = '$idSucursalN'";
      if(empty($cliente)){
        $sql = "SELECT * FROM TRABAJOS a INNER JOIN CLIENTES b ON a.clienteID = b.idClientes 
        INNER JOIN SERVICIOS c ON a.servicioID = c.idServicio WHERE 
        a.empresaID = '$idEmpresaSesion' AND a.sucursalID = '$idSucursalN' AND a.estatusTrabajo = '$estatus' $extra";
      }else{
        $sql = "SELECT * FROM TRABAJOS a INNER JOIN CLIENTES b ON a.clienteID = b.idClientes 
        INNER JOIN SERVICIOS c ON a.servicioID = c.idServicio WHERE 
        a.empresaID = '$idEmpresaSesion' AND a.sucursalID = '$idSucursalN' AND a.estatusTrabajo = '$estatus' 
        AND b.nombreCliente LIKE '%$cliente%' $extra";
      }
      
      try {
        $query = mysqli_query($conexion, $sql);
        if(mysqli_num_rows($query)> 0){
          $datos = [];
          $x = 0;
          while($fetch = mysqli_fetch_assoc($query)){
            $datos[$x] = $fetch;
            $x++;
          }//fin del while
          $res = ['status'=>'ok','data'=>$datos,'mensaje'=>'dataOk'];
          echo json_encode($res);
        }else{
          //sin resultados
          $res = ['status'=>'ok','mensaje'=>'noData'];
          echo json_encode($res);
        }
      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar los trabajos: '.$th];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['buscarByCliente'])){
      $nombreCliente = $_POST['buscarByCliente'];
      $estatusTra = $_POST['estatusTraCli'];

      if(empty($estatusTra)){
        $sql = "SELECT * FROM TRABAJOS a INNER JOIN CLIENTES b ON a.clienteID = b.idClientes 
        INNER JOIN SERVICIOS c ON a.servicioID = c.idServicio WHERE 
        a.empresaID = '$idEmpresaSesion' AND a.sucursalID = '$idSucursalN' AND  b.nombreCliente LIKE '%$nombreCliente%'";
      }else{
        $sql = "SELECT * FROM TRABAJOS a INNER JOIN CLIENTES b ON a.clienteID = b.idClientes 
        INNER JOIN SERVICIOS c ON a.servicioID = c.idServicio WHERE 
        a.empresaID = '$idEmpresaSesion' AND a.sucursalID = '$idSucursalN' AND a.estatusTrabajo = '$estatusTra' 
        AND b.nombreCliente LIKE '%$nombreCliente%'";
      }
      try {
        $query = mysqli_query($conexion, $sql);
        if(mysqli_num_rows($query)> 0){
          $datos = [];
          $x = 0;
          while($fetch = mysqli_fetch_assoc($query)){
            $datos[$x] = $fetch;
            $x++;
          }//fin del while
          $res = ['status'=>'ok','data'=>$datos,'mensaje'=>'dataOk'];
          echo json_encode($res);
        }else{
          //sin resultados
          $res = ['status'=>'ok','mensaje'=>'noData'];
          echo json_encode($res);
        }
      } catch (\Throwable $th) {
        $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar los trabajos: '.$th];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['tipoServUpdate'])){
      //seccion para actualizar el tipo de servicio
      $tipoServicio = $_POST['tipoServUpdate'];
      $idTrabajo = $_POST['trabajoServUpdate'];

      //comenzamos a actualizar

      $sql = "UPDATE TRABAJOS SET servicioID = '$tipoServicio' 
      WHERE idTrabajo = '$idTrabajo' AND empresaID = '$idEmpresaSesion'";
      try {
        $query = mysqli_query($conexion, $sql);
        //podemos dar por terminado la modificacion
        $res = ['status'=>'ok','mensaje'=>'operationComplete'];
        echo json_encode($res);
      } catch (\Throwable $th) {
        //fallo
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al actualizar el trabajo'];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['solucionUpdate'])){
      $solucion = $_POST['solucionUpdate'];
      $idTrabajo = $_POST['datoTrabajoSol'];

      $sql = "UPDATE TRABAJOS SET solucionTrabajo = '$solucion' WHERE 
      idTrabajo = '$idTrabajo' AND empresaID = '$idEmpresaSesion'";
      try {
        $query = mysqli_query($conexion, $sql);
        //se completo el proceso
        $res = ['status'=>'ok','mensaje'=>'operationComplete'];
        echo json_encode($res);
      } catch (\Throwable $th) {
        //ocurrio un error al actualizar
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al actualizar la solucion'];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['motivoGastoAdd'])){
      $motivoGasto = $_POST['motivoGastoAdd'];
      $montoGasto = $_POST['montoGastioAdd'];
      $trabajoGasto = $_POST['trabajoGastoAdd'];
      $fecha = date('Y-m-d');
      $hora = date('H:i:s');

      $sql = "INSERT INTO DETALLETRABAJO (nombreDetalle,cantidad,precioUnitario,subTotalArticulo,
      sucursalID,empresaID,trabajoID,usuarioUtiliza,fechaMovimiento,horaMovimiento) VALUES 
      ('$motivoGasto','1','$montoGasto','$montoGasto','$idSucursalN','$idEmpresaSesion',
      '$trabajoGasto','$usuario','$fecha','$hora')";
      try {
        $query = mysqli_query($conexion, $sql);
        //podemos decir que se inserto correctamente
        $res = ['status'=>'ok','mensaje'=>'operationSuccess'];
        echo json_encode($res);
      } catch (\Throwable $th) {
        //throw $th; 
        $res = ['status'=>'error','mensaje'=>'Ocurrio un error al registrar el gasto.'];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['codigoProdTrabajo'])){
      //seccion para buscar articulo por codigo
      $codigo = $_POST['codigoProdTrabajo'];

      //primero consultamos los articulos que no sean chips
      $sql = "SELECT * FROM ARTICULOS a INNER JOIN ARTICULOSUCURSAL b ON a.idArticulo = b.articuloID WHERE a.codigoProducto = '$codigo' AND 
      a.empresaID = '$idEmpresaSesion' AND a.estatusArticulo = '1' AND b.sucursalID = '$idSucursalN'";
      try {
        $query = mysqli_query($conexion, $sql);
        if(mysqli_num_rows($query) == 1){
          $fetch = mysqli_fetch_assoc($query);
          $res = ['status'=>'ok','data'=>$fetch];
          echo json_encode($res);
        }else{
          // el articulo no se localizo, buscamos en los chips
          $sql2 = "SELECT * FROM DETALLECHIP a INNER JOIN ARTICULOS b ON a.productoID = b.idArticulo WHERE 
          a.codigoChip = '$codigo' AND a.empresaID ='$idEmpresaSesion' AND a.sucursalID = '$idSucursalN'";
          try {
            $query2 = mysqli_query($conexion, $sql2);
            if(mysqli_num_rows($query2) == 1){
              //si se localizo el articulo
              $fetch2 = mysqli_fetch_assoc($query2);
              $res = ['status'=>'ok','data'=>$fetch2];
              echo json_encode($res);
            }else{
              //articulo no localizado
              $res = ['status'=>'error','data'=>'noData','mensaje'=>'No se localizo el articulo'];
              echo json_encode($res);
            }
          } catch (\Throwable $th) {
            //error al consultar el chip
            $res = ['status'=>'error','data'=>'noData','mensaje'=>'Ha ocurrido un erro al consultar la BD 2: '.$th];
            echo json_encode($res);
          }
        }
      } catch (\Throwable $th) {
        //throw $th;
        $res = ['status'=>'error','data'=>'noData','mensaje'=>'Ha ocurrido un erro al consultar la BD: '.$th];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['trabajoUpdateCosto'])){
      //Seccion para actualizar el precio inicial de un trabajo
      $idTrabajo = $_POST['trabajoUpdateCosto'];
      $costo = $_POST['updateNewCosto'];

      //actualizamos el costo
      $sql = "UPDATE TRABAJOS SET costoInicial = '$costo' WHERE idTrabajo = '$idTrabajo'";
      try {
        $query = mysqli_query($conexion, $sql);
        //se completo el proceso
        $res = ['status'=>'ok','mensaje'=>'operationSuccess'];
        echo json_encode($res);
      } catch (\Throwable $th) {
        //throw $th;
        $res = ['status'=>'error','mensaje'=>'Ha ocurrido un error al actualizar el costo: '.$th];
        echo json_encode($res);
      }
    }elseif(!empty($_POST['newComent'])){
      //seccion para insertar un comentario en los trabajos
      $idTrabajo = $_POST['comentDataId'];
      $comentario = $_POST['newComent'];
      $fecha = date('Y-m-d');
      $hora = date('H:i:s');

      //verificamos si tiene todos los datos
      if(!empty($idTrabajo) && !empty($comentario)){
        $sql = "INSERT INTO COMENTARIOSTRABAJOS (fechaComentario,usuarioComentario,
        empresaID,comentario,horaComentario,trabajoID) VALUES ('$fecha','$usuario',
        '$idEmpresaSesion','$comentario','$hora','$idTrabajo')";
        try {
          $query = mysqli_query($conexion, $sql);
          //si se inserto consultamos los comentario para mostrarlos
          $sql2 = "SELECT * FROM COMENTARIOSTRABAJOS WHERE trabajoID = '$idTrabajo' 
          ORDER BY idComentario DESC";
          try {
            $query2 = mysqli_query($conexion, $sql2);
            $data = [];
            $x = 0;
            while($fetch2 = mysqli_fetch_assoc($query2)){
              $data[$x] = $fetch2;
              $x++;
            }//fin del while
            $res = ['status'=>'ok','data'=>$data,'mensaje'=>'operationComplete'];
            echo json_encode($res);
          } catch (\Throwable $th) {
            $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar los comentario.'];
            echo json_encode($res);
          }
        } catch (\Throwable $th) {
          $res = ['status'=>'error','mensaje'=>'Ocurrio un error al insertar el comentario.'];
          echo json_encode($res);
        }
      }else{
        //sin datos
        $res = ['status'=>'error','mensaje'=>'No se detectaron los datos.'];
        echo json_encode($res);
      }
    }
  }
?>