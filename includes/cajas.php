<?php
session_start();
// error_reporting(1);
if(!empty($_SESSION['usuarioPOS'])){
  include("usuarios.php");
  include("conexion.php");
  include("articulos.php");
  include("ventas.php");
  include("operacionesCaja.php");

  //veriricamos la peticion
  if(!empty($_POST['busqueda'])){
    //seccion para realizar la busqueda de un producto
    $valor = $_POST['busqueda'];
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    // echo "Empresa es: ".$idEmprersa;
  
    // echo $datosUsuario;V150101199109


    //solo se piden los campos que se muestran y maximo 60 resultados, primero los que coinciden con el codigo
    $valor = trim($valor);
    $valorLike = "%".$valor."%";
    //algunos nombres tienen sus acentos guardados como entidades html (&ntilde;)
    $valorLike2 = "%".htmlentities($valor)."%";
    $sqlExt = "SELECT a.idArticulo,a.nombreArticulo,a.codigoProducto,a.precioUnitario,a.precioMayoreo,
    b.existenciaSucursal FROM ARTICULOS a INNER JOIN ARTICULOSUCURSAL b 
    ON a.idArticulo = b.articuloID WHERE (a.nombreArticulo LIKE ? 
    OR a.nombreArticulo LIKE ? OR a.codigoProducto = ?) AND (a.empresaID = ? AND b.sucursalID = ?) 
    ORDER BY (a.codigoProducto = ?) DESC, a.nombreArticulo ASC LIMIT 60";
    try {
      $stmtExt = mysqli_prepare($conexion, $sqlExt);
      mysqli_stmt_bind_param($stmtExt,"sssiis",$valorLike,$valorLike2,$valor,$idEmprersa,$idSucursal,$valor);
      mysqli_stmt_execute($stmtExt);
      $queryExt = mysqli_stmt_get_result($stmtExt);
      $datos = [];
      $x = 0;
      //si el resultado es exacatemento 1 automaticamente agregaremos el articulo
      //siempre y cuando lo escrito sea lo mismo que el codigo del producto
      if(mysqli_num_rows($queryExt) == 1){
        //aqui se encuentra un resultado
        $fetchExt1 = mysqli_fetch_assoc($queryExt);
        if($fetchExt1['codigoProducto'] == $valor){
          //el producto y el escaneo es el mismo, lo agregamos a la venta
          //obteneemos el id del producto para agregarlo al carrito
          $articulo = $fetchExt1['idArticulo'];
          $existen = getArtiSucursal($idSucursal,$articulo);
          $datExit = json_decode($existen);
          if($datExit->status == "ok"){
            if(!empty($datExit->data) && $datExit->data > 0){
              //registramos el movimiento de la venta y lo ingresamos directamente 
              //a la tabla detalleventa
              $infoArti = getInfoproducto($idEmprersa,$articulo);
              $infoArti = json_decode($infoArti);
              $precio = $infoArti->data->precioUnitario;
              //antes de insertar el producto, verificamos si ya existe
              $sqlExt = "SELECT * FROM DETALLEVENTA WHERE articuloID = '$articulo' AND usuarioVenta = '$usuario' AND 
              ventaID IS NULL";
              $queryExt = mysqli_query($conexion, $sqlExt);
              if(mysqli_num_rows($queryExt) > 0){
                //ya esta agregado el producto, por lo que agregamos uno mas
                $fetchExt = mysqli_fetch_assoc($queryExt);
                $cantidad = $fetchExt['cantidadVenta'];
                $monto = $fetchExt['precioUnitario'];

                $nuevaCantidad = $cantidad+1;
                $subTotal = $nuevaCantidad * $monto;
                $sql = "UPDATE DETALLEVENTA SET cantidadVenta = '$nuevaCantidad', subtotalVenta = '$subTotal' 
                WHERE articuloID = '$articulo' AND usuarioVenta = '$usuario' AND ventaID IS NULL";
                
              }else{
                //no existe el articulo
                $sql = "INSERT INTO DETALLEVENTA (cantidadVenta,precioUnitario,subtotalVenta,descuento,usuarioVenta,
                sucursalID,articuloID) VALUES ('1','$precio','$precio','0','$usuario','$idSucursal','$articulo')";
                
              }
              // $sql = "INSERT INTO DETALLEVENTA (cantidadVenta,precioUnitario,subtotalVenta,descuento,usuarioVenta,
              // sucursalID,articuloID) VALUES ('1','$precio','$precio','0','$usuario','$idSucursal','$articulo')";
              try {
                $query = mysqli_query($conexion, $sql);
                //si se inserto respondemos exitoso, junto con el carrito para no recargar la pagina
                $carrito = contenidoCarrito($usuario);
                $res = ["status"=>"ok","data"=>"operationSuccess","carrito"=>$carrito];
                echo json_encode($res);
                // $res = ["status"=>"ok","mensaje"=>"operationSuccess"];
                // echo json_encode($res);
              } catch (Throwable $th) {
                //throw $th;
                // $res = ["status"=>"error","mensaje"=>"Ocurrio un error al registrar la venta."];
                // echo json_encode($res);
                // $respuesta = "DataError+-_-+Ocurrio un error al registrar la venta";
                // echo $respuesta;
                $res = ["status"=>"error","mensaje"=>"Ocurrio un error al registrar la venta."];
                echo json_encode($res);
              }

            }else{
              // $respuesta = "DataError+-_-+Articulo Sin Inventario en Sucursal";
              // echo $respuesta;
              $res = ["status"=>"error","mensaje"=>"Articulo sin inventario en sucursal."];
                echo json_encode($res);
            }
          }else{
            //error al cosnultar los datos del articulo
            // $respuesta = "DataError+-_-+Ocurrio un error al consultar la informacion";
            // echo $respuesta;
            $res = ["status"=>"error","mensaje"=>"Ocurrio un error al consultar la informacion."];
            echo json_encode($res);
          }
        }else{
          //se trata de una coincidencia
          $datos[0] = $fetchExt1;
          $res = ["status"=>"ok","data"=>$datos];
          echo json_encode($res);
        }
      }else{
        //no se detecto en la primer consulta, verificamos si es un chip
        $sqlExt2 = "SELECT * FROM DETALLECHIP a INNER JOIN ARTICULOS b 
        ON a.productoID = b.idArticulo WHERE a.empresaID = ? AND 
        a.sucursalID = ? AND a.codigoChip = ? AND a.estatusChip = 'Activo'";
        try {
          $stmtExt2 = mysqli_prepare($conexion, $sqlExt2);
          mysqli_stmt_bind_param($stmtExt2,"iis",$idEmprersa,$idSucursal,$valor);
          mysqli_stmt_execute($stmtExt2);
          $queryExt2 = mysqli_stmt_get_result($stmtExt2);
          if(mysqli_num_rows($queryExt2) == 1){
            //se trata de un chip, 
            //verificamos que no este ingresado de nuevo en detalle venta
            $fetchExt2 = mysqli_fetch_assoc($queryExt2);
            $precioUnitario = $fetchExt2['precioUnitario'];
            $idArti = $fetchExt2['idArticulo'];
            $idChip = $fetchExt2['idChip'];

            $sqlExt4 = "SELECT * FROM DETALLEVENTA WHERE chipID = '$idChip' AND sucursalID = '$idSucursal'";
            try {
              $queryExt4 = mysqli_query($conexion, $sqlExt4);
              if(mysqli_num_rows($queryExt4) == 0){
                //no existe el chip en el carrito, podemos continuar
                //insertamos el detalle venta
                //como son codigos diferentes no los agruparemos en un solo registro
                //y cada chip generara un registro nuevo
                

                $sqlExt3 = "INSERT INTO DETALLEVENTA (cantidadVenta,precioUnitario,subtotalVenta,usuarioVenta,
                sucursalID,articuloID,chipID) VALUES ('1','$precioUnitario','$precioUnitario','$usuario','$idSucursal',
                '$idArti','$idChip')";
                try {
                  $queryExt3 = mysqli_query($conexion, $sqlExt3);
                  $carrito = contenidoCarrito($usuario);
                  $res = ["status"=>"ok","data"=>"operationSuccess","carrito"=>$carrito];
                  echo json_encode($res);
                } catch (\Throwable $th) {
                  $res = ["status"=>"error","mensaje"=>"Ocurrio un error al insertar el chip en la venta"];
                  echo json_encode($res);
                }
              }else{
                //ya existe el chip en el carrito
                $res = ["status"=>"error","mensaje"=>"El chip ya se encuentra en el carrito."];
                echo json_encode($res);
              }
            } catch (\Throwable $th) {
              //ocurrio un error al consultar la existencia del chip en el carrito
              $res = ["status"=>"error","mensaje"=>"Ocurrio un error al consultar la existencia del chip."];
              echo json_encode($res);
            }
          }else{
            //es mas de uno o ninguno, hacemos el while
            while($fetchExt = mysqli_fetch_assoc($queryExt)){
              $datos[$x] = $fetchExt;
              $x++;
            }//fin del while
            $res = ["status"=>"ok","data"=>$datos];
            echo json_encode($res);
          }
        } catch (\Throwable $th) {
          $res = ["status"=>"error","mensaje"=>"Ocurrio un error al insertar consultar datos de inventario: ".$th];
          echo json_encode($res);
        }

      }
      

      // $res = ["status"=>"ok","data"=>$datos];
      // echo json_encode($res);
    } catch (\Throwable $th) {
      //error en la consulta de datos
      $res = ["status"=>"error","mensaje"=>"Error al consultar la informacion. ".$th];
      echo json_encode($res);
    }

    unset($data,$res);

  }elseif(!empty($_POST['addArti'])){
    $articulo = $_POST['addArti'];
    //antes de ingresar el articulo consultamos la sucursale de operacion
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;

    //vverificamos que el articulo exista en la sucursal de operacion
    $existen = getArtiSucursal($idSucursal,$articulo);
    $datExit = json_decode($existen);
    if($datExit->status == "ok"){
      if(!empty($datExit->data) && $datExit->data > 0){
        //registramos el movimiento de la venta y lo ingresamos directamente 
        //a la tabla detalleventa
        $infoArti = getInfoproducto($idEmprersa,$articulo);
        $infoArti = json_decode($infoArti);
        $precio = $infoArti->data->precioUnitario;
        //antes de insertar el producto, verificamos si ya existe
        $sqlExt = "SELECT * FROM DETALLEVENTA WHERE articuloID = '$articulo' AND usuarioVenta = '$usuario' AND 
        ventaID IS NULL";
        $queryExt = mysqli_query($conexion, $sqlExt);
        if(mysqli_num_rows($queryExt) > 0){
          //ya esta agregado el producto, por lo que agregamos uno mas
          $fetchExt = mysqli_fetch_assoc($queryExt);
          $cantidad = $fetchExt['cantidadVenta'];
          $monto = $fetchExt['precioUnitario'];

          $nuevaCantidad = $cantidad+1;
          $subTotal = $nuevaCantidad * $monto;
          $sql = "UPDATE DETALLEVENTA SET cantidadVenta = '$nuevaCantidad', subtotalVenta = '$subTotal' 
          WHERE articuloID = '$articulo' AND usuarioVenta = '$usuario' AND ventaID IS NULL";
          
        }else{
          //no existe el articulo
          $sql = "INSERT INTO DETALLEVENTA (cantidadVenta,precioUnitario,subtotalVenta,descuento,usuarioVenta,
          sucursalID,articuloID) VALUES ('1','$precio','$precio','0','$usuario','$idSucursal','$articulo')";
          
        }
        // $sql = "INSERT INTO DETALLEVENTA (cantidadVenta,precioUnitario,subtotalVenta,descuento,usuarioVenta,
        // sucursalID,articuloID) VALUES ('1','$precio','$precio','0','$usuario','$idSucursal','$articulo')";
        try {
          $query = mysqli_query($conexion, $sql);
          //si se inserto respondemos exitoso, con el carrito actualizado
          $carrito = contenidoCarrito($usuario);
          $respuesta = "operationSuccess+-_-+".$carrito['contenido']."+-_-+".$carrito['total']."+-_-+".$carrito['totalArti'];
          echo $respuesta;
          // $res = ["status"=>"ok","mensaje"=>"operationSuccess"];
          // echo json_encode($res);
        } catch (Throwable $th) {
          //throw $th;
          // $res = ["status"=>"error","mensaje"=>"Ocurrio un error al registrar la venta."];
          // echo json_encode($res);
          $respuesta = "DataError+-_-+Ocurrio un error al registrar la venta";
          echo $respuesta;
        }

      }else{
        $respuesta = "DataError+-_-+Articulo Sin Inventario en Sucursal";
        echo $respuesta;
      }
    }else{
      //error al cosnultar los datos del articulo
      $respuesta = "DataError+-_-+Ocurrio un error al consultar la informacion";
      echo $respuesta;
    }
    


    
  }elseif(!empty($_POST['buscarClienteCaja'])){
    //busca clientes por nombre o telefono, asi la caja no carga a todos los clientes de la empresa
    $clienteBus = "%".trim($_POST['buscarClienteCaja'])."%";
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;

    $sql = "SELECT idClientes,nombreCliente,telefonoCliente FROM CLIENTES WHERE clienteEmpresaID = ? 
    AND (nombreCliente LIKE ? OR telefonoCliente LIKE ?) ORDER BY nombreCliente ASC LIMIT 20";
    try {
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,"iss",$idEmprersa,$clienteBus,$clienteBus);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      $data = [];
      while($fetch = mysqli_fetch_assoc($result)){
        $data[] = $fetch;
      }//fin del while
      $res = ["status"=>"ok","data"=>$data];
      echo json_encode($res);
    } catch (\Throwable $th) {
      $res = ["status"=>"error","mensaje"=>"Ocurrio un error al consultar los clientes."];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['addOneProd'])){
    $idProdVenta = $_POST['addOneProd'];
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    
    //solo se modifican productos que siguen en el carrito, nunca los de una venta ya cobrada
    $sql = "SELECT * FROM DETALLEVENTA WHERE idDetalleVenta = ? AND usuarioVenta = ? AND ventaID IS NULL";
    try {
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,"is",$idProdVenta,$usuario);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      if(mysqli_num_rows($result) == 0){
        $res = ["status"=>"error","mensaje"=>"El producto ya no esta en el carrito, se actualizara la caja.","recargar"=>"si"];
        echo json_encode($res);
        exit;
      }
      $fetch = mysqli_fetch_assoc($result);
      $cantActual = $fetch['cantidadVenta'];
      $precioUni = $fetch['precioUnitario'];
      
      if(!empty($_POST['cambioCantidad'])){
        $cantNueva = $_POST['cambioCantidad'];
      }elseif(!empty($_POST['delOneProd'])){
        $cantNueva = $cantActual-1;
      }else{
        //no se detecto una cantidad fija, asi que siumamos 1
        $cantNueva = $cantActual+1;
      }
      
      $subtotal = $cantNueva*$precioUni;

      $sql2 = "UPDATE DETALLEVENTA SET cantidadVenta = ?, subtotalVenta = ? 
      WHERE idDetalleVenta = ? AND usuarioVenta = ? AND ventaID IS NULL";
      try {
        $query2 = mysqli_prepare($conexion, $sql2);
        mysqli_stmt_bind_param($query2,"idis",$cantNueva,$subtotal,$idProdVenta,$usuario);
        mysqli_stmt_execute($query2);
        //se actualizo la venta, regresaremos los datos necesario
        //subtotal del produto  y el total de la venta
        $totVenta = getTotalVenta($usuario,$idSucursal);
        $totVenta = json_decode($totVenta);
        if($totVenta->status == 'ok'){
          $totalVenta = $totVenta->data;
          $totalArti = getTotalArti($usuario,$idSucursal);
          $totalArticulos = json_decode($totalArti)->data;

          $datos = ["subtotal"=>$subtotal,"totalVenta"=>$totalVenta,"cantidadVenta"=>$cantNueva,"totalArti"=>$totalArticulos];
          $res = ["status"=>"ok","data"=>$datos];
  
          echo json_encode($res);
        }else{
          //error al consultar el total de venta
          $res = ["status"=>"error","mensaje"=>$totVenta->mensaje];
          echo json_encode($res);
        }
        

      } catch (Throwable $th) {
        $res = ["status"=>"error","mensaje"=>"Ocurrio un error al actualizar la cantidad: ".$th];
        echo json_encode($res);
      }
    } catch (Throwable $th) {
      $res = ["status"=>"error","mensaje"=>"Ocurrio un error al consultar informacion del pedido: ".$th];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['delAllProd'])){
    //seccion para eliminar el producto del carrito
    $idProdVenta = $_POST['delAllProd'];
    $usuario = $_SESSION['usuarioPOS'];

    //solo se eliminan productos que siguen en el carrito, nunca los de una venta ya cobrada
    $sql = "DELETE FROM DETALLEVENTA WHERE idDetalleVenta = ? AND usuarioVenta = ? AND ventaID IS NULL";
    try {
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,"is",$idProdVenta,$usuario);
      mysqli_stmt_execute($query);
      //se elimina por completo, y regresamos los productos que siguen en el carrito
      $carrito = contenidoCarrito($usuario);
      $respuesta = "operationSuccess+-_-+".$carrito['contenido']."+-_-+".$carrito['total']."+-_-+".$carrito['totalArti'];
      echo $respuesta;
    } catch (\Throwable $th) {
      echo "DataError+-_-+Ocurrio un error al eliminar el producto";
    }
  }elseif(!empty($_POST['sendToTras'])){
    //eliminaremos todos los produyctos del usuario
    $usuario = $_SESSION['usuarioPOS'];
    $sql = "DELETE FROM DETALLEVENTA WHERE usuarioVenta = '$usuario' AND ventaID IS NULL";
    try {
      $query = mysqli_query($conexion, $sql);
      //se elimino corrcatmente los productos
      $res = ["status"=>"ok","mensaje"=>"operationSuccess"];
      echo json_encode($res);
    } catch (\Throwable $th) {
      //ocurrio un error al eliminar los productos
      $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al vaciar el carrito"];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['porceDesc'])){
    //seccion para hacer el calculo del porcentaje
    $porcentaje = $_POST['porceDesc'];
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    $idUsuario = json_decode($datosUsuario)->idUsuario;

    $total = getTotalVenta($usuario,$idSucursal);
    $totalVenta = json_decode($total);

    if($totalVenta->status == "ok"){
      // $porcentaje = 10; // Porcentaje de descuento (ejemplo: 10%)
      $cantidad = $totalVenta->data; // Cantidad original

      $descuento = ($porcentaje / 100) * $cantidad;
      $total = $cantidad - $descuento;
      //sin separador de miles, este valor se usa para cobrar
      $total = number_format($total,2,'.','');
      $res = ["status"=>"ok","data"=>$total];
      echo json_encode($res);
    }else{
      $res = ["status"=> "ok","mensaje"=>"Ha ocurrido un error: ".$totalVenta->mensaje];
    }
    
    
  }elseif(isset($_POST['totalPago'])){
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    $idUsuario = json_decode($datosUsuario)->idUsuario;
    $usuarioVenta = "";

    //seccion para realizar el cobro de la venta
    $cliente = $_POST['clienteVenta'];
    $totalCobro = str_replace(',','',$_POST['totalPago']);
    $descuento = $_POST['descuentoPago'];
    //verificamos si se indico un usuario de venta, si no seleccionamos al usuario actual
    if(!empty($_POST['usuarioVenta'])){
      $usuarioVenta = $_POST['usuarioVenta'];
    }else{
      $usuarioVenta = $idUsuario;
    }
    $montoPagoTotal = "";

    //solo se puede definir un tipo de pago
    $tiposPago = ["montoPagoEfe","montoPagoTarjeta","montoPagoTransferencia","montoPagoCredito"];
    $tipoPagoName = ["Efectivo","Tarjeta","Transferencia","Credito"];
    $tipoPago = "";
    $pasa = 1;
    for($x = 0; $x < count($tiposPago); $x++){
      $campopago = $tiposPago[$x];
      $montoCampo = str_replace([',','$',' '],'',$_POST[$campopago]);
      if(is_numeric($montoCampo) && floatval($montoCampo) >= floatval($totalCobro)){
        $tipoPago = $tipoPagoName[$x];
        $montoPagoTotal = $montoCampo;
        $pasa = 0;
      }
    }//fin del for

    //antes de continuar, verificamos si las cantidades indicadas existen en la empresa
    

    //se bloquea el carrito mientras se cobra, para que otra pestaña o equipo no lo modifique
    mysqli_begin_transaction($conexion);
    $totalCarrito = 0;
    $numCarrito = 0;
    try {
      $sqlAux = "SELECT * FROM DETALLEVENTA a WHERE a.ventaID IS NULL AND a.usuarioVenta = ? FOR UPDATE";
      $queryAux = mysqli_prepare($conexion, $sqlAux);
      mysqli_stmt_bind_param($queryAux,"s",$usuario);
      mysqli_stmt_execute($queryAux);
      $resultAux = mysqli_stmt_get_result($queryAux);
      while($fetchCarrito = mysqli_fetch_assoc($resultAux)){
        $totalCarrito += $fetchCarrito['subtotalVenta'];
        $numCarrito++;
      }//fin del while
    } catch (\Throwable $th) {
      mysqli_rollback($conexion);
      $res = ["status"=>"error","mensaje"=>"El carrito esta en uso, intenta cobrar de nuevo."];
      echo json_encode($res);
      exit;
    }

    //el total de la pantalla debe ser el del carrito, completo o con el descuento aplicado
    $totalConDescuento = $totalCarrito - ((floatval($descuento) / 100) * $totalCarrito);
    $totalPantalla = floatval($totalCobro);
    if($numCarrito > 0 && abs($totalPantalla - $totalCarrito) > 0.011 && abs($totalPantalla - $totalConDescuento) > 0.011){
      mysqli_rollback($conexion);
      $res = ["status"=>"error","mensaje"=>"El carrito cambio desde otra pestaña o equipo. Total en pantalla: $".
      number_format($totalPantalla,2).", total del carrito: $".number_format($totalCarrito,2).". No se cobro nada, 
      revisa los productos y vuelve a cobrar.","recargar"=>"si"];
      echo json_encode($res);
      exit;
    }

    $cantidadSuperada = 0;

    if($numCarrito > 0){
      $sqlAux2 = "SELECT * FROM DETALLEVENTA a INNER JOIN ARTICULOSUCURSAL b ON 
      a.articuloID = b.articuloID WHERE b.sucursalID = '$idSucursal' AND a.ventaID IS NULL AND a.usuarioVenta = '$usuario'";
      $queryAux2 = mysqli_query($conexion, $sqlAux2);
      while($fetchAux = mysqli_fetch_assoc($queryAux2)){
        //buscaremos en los productos, si soporta la cantidad indicada
        // $articulo = $fetchAux['articulo'];
        $cantidadVenta = $fetchAux['cantidadVenta'];
        $cantidadExiste = $fetchAux['existenciaSucursal'];
        if($cantidadVenta > $cantidadExiste){
          //la cantidad supera y no se puede vender
          // $pasa = 1;
          // $cantidadSuperada = 1;
          //se desactiva la verificacion de las cantidades para alertar
          //y verificar manualmente
        }else{
          //la cantidad deseada es igual o menor a la deseada
          //de momento no hacemos nada, pero en la siguiente operacion 
          //actualizaremos la cantidad
          
        }
      }//fin del while
  
      if($pasa == 0){
        //consultamos el consecutivo del ticket el cual estara compuesto por
        $sql = "SELECT COUNT(*) AS numVentasByUser FROM VENTAS WHERE usuarioID = '$idUsuario' AND empresaID = '$idEmprersa'";
        try {
          $query = mysqli_query($conexion, $sql);
          $fetch = mysqli_fetch_assoc($query);
          $numVenta = $fetch['numVentasByUser']+1;
          $fecha = date('Y-m-d');
          $hora = date('H:i:s');
          $feria = $montoPagoTotal - $totalCobro;
  
          $sql2 = "INSERT INTO VENTAS (num_comprobante,fechaVenta,horaVenta,totalVenta,estatusVenta,descuentoVenta,
          montoPago,cambioPago,tipoPago,clienteID,empresaID,usuarioID,usuarioVenta) VALUES ('$numVenta','$fecha','$hora',
          '$totalCobro','Finalizada','$descuento','$montoPagoTotal','$feria','$tipoPago','$cliente','$idEmprersa',
          '$idUsuario','$usuarioVenta')";
          try {
            $query2 = mysqli_query($conexion, $sql2);
            //se inserto correctamente la venta, mostramos el id de la venta
            $idVenta = mysqli_insert_id($conexion);
            //una vez obtenido el id de la venta, actualizaremos el
            $sql3 = "UPDATE DETALLEVENTA SET ventaID = '$idVenta' WHERE usuarioVenta = '$usuario' AND ventaID IS NULL";
            try {
              $query3 = mysqli_query($conexion, $sql3);
              //una vez proc4esado el ticket, se actualizaran las cantidades en el inventario
              //para ello realizaremos la consulta anterior
              $sqlAux2 = "SELECT * FROM DETALLEVENTA a INNER JOIN ARTICULOSUCURSAL b ON 
              a.articuloID = b.articuloID WHERE a.ventaID = '$idVenta' AND a.usuarioVenta = '$usuario' AND b.sucursalID = '$idSucursal'";
              $queryAux2 = mysqli_query($conexion, $sqlAux2);
              $tieneChip = 0;
              $vanChip = 0;
              $canChipExisten = 0;
              while($fetchAux2 = mysqli_fetch_assoc($queryAux2)){
                //obtendremos los datos de los articulos
                $cantidadVenta = $fetchAux2['cantidadVenta'];
                $cantidadExiste = $fetchAux2['existenciaSucursal'];
                $nuevaCantidad = $cantidadExiste-$cantidadVenta;
                $idArticulo = $fetchAux2['articuloID'];
                if($fetchAux2['chipID'] > 0){
                  //se trata de un chip
                  $idChip = $fetchAux2['chipID'];
                  $sqlChip = "UPDATE DETALLECHIP SET estatusChip = 'Vendido', fechaVenta = '$fecha', 
                  ventaID = '$idVenta' WHERE idChip = '$idChip'";
                  $queryChip = mysqli_query($conexion, $sqlChip);
                  
                  $sqlUpChip = "SELECT COUNT(*) AS existenciaChip FROM DETALLECHIP WHERE productoID = '$idArticulo' 
                  AND estatusChip = 'Activo' AND sucursalID = '$idSucursal'";
                  $queryUpChip = mysqli_query($conexion, $sqlUpChip);
                  $fetchUpChip = mysqli_fetch_assoc($queryUpChip);
                  $existeChip = $fetchUpChip['existenciaChip'];
  
                  $sqlCantAux = "UPDATE ARTICULOSUCURSAL SET existenciaSucursal = '$existeChip' 
                  WHERE articuloID = '$idArticulo' AND sucursalID = '$idSucursal'";
                  $queryCantAux = mysqli_query($conexion, $sqlCantAux);
                }else{
                  //es un producto cualquiera
                  //hacemos el update a la sucursal
                  $sqlCant = "UPDATE ARTICULOSUCURSAL SET existenciaSucursal = '$nuevaCantidad' 
                  WHERE articuloID = '$idArticulo' AND sucursalID = '$idSucursal'";
                  $queryCant = mysqli_query($conexion, $sqlCant);
                }
                
              }//fin del whileAux2
  
              //antes de finalizar el proceso, consultamos si se cuenta con servicios
              $sqlTra = "SELECT * FROM DETALLEVENTA WHERE ventaID = '$idVenta' AND trabajoID IS NOT NULL";
              $queryTra = mysqli_query($conexion, $sqlTra);
              if(mysqli_num_rows($queryTra) > 0){
                //si se detectaron trabajos, los actualizamos la fecha de cobro
                while($fetchTra = mysqli_fetch_assoc($queryTra)){
                  $idTrabajo = $fetchTra['trabajoID'];
                  $fechaTra = date('Y-m-d');
                  $horaTra = date('H:i:s');
  
                  $sqlUpdateTra = "UPDATE TRABAJOS SET fechaCobro = '$fechaTra', horaCobro = '$horaTra', 
                  usuarioCobro = '$usuario' WHERE idTrabajo = '$idTrabajo'";
                  $queryUpdateTra = mysqli_query($conexion, $sqlUpdateTra);
                }//fin del while
                //ahora si se completo el proceso de guardar la ficha
                mysqli_commit($conexion);
                $res = ["status"=>"ok","mensaje"=>"operationSuccess","data"=>$idVenta];
                echo json_encode($res);
              }else{
                //no se localizaron trabajos en esta venta, podemos dar por terminado el proceso
                mysqli_commit($conexion);
                $res = ["status"=>"ok","mensaje"=>"operationSuccess","data"=>$idVenta];
                echo json_encode($res);
              }
              //ahora si se completo el proceso de guardar la ficha
              // $res = ["status"=>"ok","mensaje"=>"operationSuccess","data"=>$idVenta];
              // echo json_encode($res);
            } catch (\Throwable $th) {
              //error al actuaslizar el detalle de ficha
              mysqli_rollback($conexion);
              $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al procesar el detalle de venta: ".$th];
              echo json_encode($res);
            }
            
          } catch (\Throwable $th) {
            //error al inserta la venta
            mysqli_rollback($conexion);
            $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al guardar la venta: ".$th];
            echo json_encode($res);
          }
          
        } catch (\Throwable $th) {
          //error al consultar el numero de ticket
          mysqli_rollback($conexion);
          $res = ["status"=>"error","mensaje"=>"Ocurrio un error al consultar el numero de ticket."];
          echo json_encode($res);
        }
  
      }else{
        mysqli_rollback($conexion);
        if($cantidadSuperada == 1){
          //la cantidad del inventario no coincide
          $res = ["status"=>"error","mensaje"=>"Las cantidades indicadas superan el inventario actual."];
          echo json_encode($res);
        }else{
          //no se indico un monto correcto
          $res = ["status"=>"error","mensaje"=>"No se indico un monto valido para cubrir el pago."];
          echo json_encode($res);
        }
      }
    }else{
      mysqli_rollback($conexion);
      $res = ["status"=>"error","mensaje"=>"Sin articulos que procesar.","recargar"=>"si"];
      echo json_encode($res);
    }

    
    
  }elseif(!empty($_POST['usuarioMov'])){
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    $idUsuario = json_decode($datosUsuario)->idUsuario;

    $usuarioMov = $_POST['usuarioMov'];
    $fechaMov = $_POST['fechaMov'];
    $tipoMov = $_POST['tipoMov'];
    $montoMov = $_POST['montoMov'];
    $observ = $_POST['observMov'];
    //empezamos con las validaciones
    if($usuarioMov == $usuario){

      $apertura = setApertura($fechaMov,$montoMov,$idUsuario,$idSucursal,$idEmprersa,$tipoMov,$observ);
      // $apert = json_decode($apertura);
      echo $apertura;

    }else{
      //incongruencia en el usuario, no se debe aperturar
      //un usuario ageno
      $res = ["status"=>"error","mensaje"=>"Incongruencia en el usuario"];
      echo json_encode($res);
    }
  }elseif(!empty($_POST['observCierre'])){
    //seccion para realizar el cierre de un cajero
    
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    $idUsuario = json_decode($datosUsuario)->idUsuario;

    if(!empty($_POST['fechaChanged'])){
      $fecha = $_POST['fechaChanged'];
    }else{
      $fecha = date('Y-m-d');
    }

    
    $hora = date('H:i:s');
    

    $gastoCajero = verGastos($idUsuario,$idEmprersa,$fecha);
    $gastoCajero = json_decode($gastoCajero)->data;
    

    $ingresoCajero = verIngresos($idUsuario,$idEmprersa,$fecha);
    $ingresoCajero = json_decode($ingresoCajero)->data;

    //consultamos si tiene precortes
    $sqlPre = "SELECT SUM(montoMov) AS montoPrecorte FROM MOVCAJAS WHERE fechaMovimiento = '$fecha' AND 
    conceptoMov = '16' AND usuarioMov = '$idUsuario' AND empresaMovID = '$idEmprersa'";
    $queryPre = mysqli_query($conexion, $sqlPre);
    $fetchPre = mysqli_fetch_assoc($queryPre);
    if($fetchPre['montoPrecorte'] > 0){
      $montoPrecorte = $fetchPre['montoPrecorte'];
    }else{
      $montoPrecorte = 0;
    }

    
    



    $efecTivoTot = $_POST['efectivoTotCaja'];
    $montoRetira = $_POST['montoRetiraEfe'];
    $obserCierre = $_POST['observCierre'];
    if($obserCierre == ""){
      $obserCierre = "Cierre del dia default";
    }
    if(!empty($_POST['totalVenta'])){
      $totalVenta = $_POST['totalVenta'];
    }else{
      $totalVenta = "0";
    }
    
    $montoDig = $_POST['montoDigital'];
    
    
    //copnsultamos la apertura del dia
    $sqlAper = "SELECT * FROM MOVCAJAS WHERE usuarioMov = '$idUsuario' AND conceptoMov = '1' AND 
    sucursalMovID = '$idSucursal' AND fechaMovimiento = '$fecha'";
    try {
      $queryAper = mysqli_query($conexion, $sqlAper);
      if(mysqli_num_rows($queryAper) == 1){
        $fetchAper = mysqli_fetch_assoc($queryAper);
        $montoApertura = $fetchAper['montoMov'];
        //comenzamos con las validaciones para aplicar el cierre
        //comenzamos consultando las ventas del dia
        $sqlExt1 = "SELECT SUM(totalVenta) AS montoVenta FROM VENTAS 
        WHERE fechaVenta = '$fecha' AND empresaID = '$idEmprersa' AND 
        usuarioID = '$idUsuario' AND tipoPago = 'Efectivo'";
        $queryExt1 = mysqli_query($conexion, $sqlExt1);
        $fetchExt1 = mysqli_fetch_assoc($queryExt1);
        $montoVentaEfectivo = $fetchExt1['montoVenta'];
        $montoTotalCajeroReal = $montoVentaEfectivo + $montoApertura;

        $paso1 = 0;

        $error = "";
        if($montoRetira > 0){
          $montoQuedaCaja = $efecTivoTot - $montoRetira;
          $concep1 = "Concentracion excedente final";
          $mov1 = guardaMovCaja($montoRetira,$fecha,$hora,$idUsuario,'6',$concep1,$idSucursal,'S',$idEmprersa);
          $mov1 = json_decode($mov1);
          if($mov1->status == "ok"){
            //insertamos el final del cajero
            $mov2 = guardaMovCaja($montoQuedaCaja,$fecha,$hora,$idUsuario,'4',$obserCierre,$idSucursal,'S',$idEmprersa);
            $mov2 = json_decode($mov2);
            if($mov2->status == "ok"){
              $paso1 = 1;
            }else{
              //ocurrio un erro en el procesop del cierre de cajero
              $error = "Error en el proceso del cierre de cajero";
            }
          }else{
            //ocurrio un error en el proceso del excedente
            $error = "Error en el proceso de excedente de caja";
          }

        }else{
          $montoQuedaCaja = $efecTivoTot;
          // $concep1 = "Concentracion excedente final";
          $mov1 = guardaMovCaja($montoQuedaCaja,$fecha,$hora,$idUsuario,'4',$obserCierre,$idSucursal,'S',$idEmprersa);
          $mov1 = json_decode($mov1);
          if($mov1->status == "ok"){
            $paso1 = 1;
          }else{
            //error al insertar el cierre del cajero
            $error = "Error en el proceso del cierre de cajero 2";
          }
        }

        //comenzamos con el paso2 (mandar el saldo a las cuentas concentradoras)
        $paso2 = 0;
        if($montoDig > 0){
          //registro de pago con medios digitales
          $concep3 = "Cierre de pagos digitales";
          $mov3 = guardaMovCaja($montoDig,$fecha,$hora,$idUsuario,'5',$concep3,$idSucursal,'S',$idEmprersa);
          $mov3 = json_decode($mov3);
          if($mov3->status == "ok"){
            //ahora registramos la entrada de esos medios digitales
            $concep4 = "Deposito de pago con medios digitales";
            $mov4 = guardaMovCaja($montoDig,$fecha,$hora,$idUsuario,'8',$concep4,$idSucursal,'E',$idEmprersa);
            $mov4 = json_decode($mov4);
            if($mov4->status == "ok"){
              //ahora depositamos el saldo en efectivo
              $concep5 = "Deposito de pago en efectivo";
              $mov5 = guardaMovCaja($montoRetira,$fecha,$hora,$idUsuario,'7',$concep5,$idSucursal,'E',$idEmprersa);
              $mov5 = json_decode($mov5);
              if($mov5->status == "ok"){
                //depositamos los dineros
                $saldoTrans = datoEmpresaSesion($usuario,"saldoTransferencia");
                $saldoTrans = json_decode($saldoTrans)->dato;

                $nuevoSalDigital = $saldoTrans + $montoDig;
                
                $updateSalDig = sumaSaldo($nuevoSalDigital,$saldoTrans,$idEmprersa,"saldoTransferencia");
                $updateSalDig = json_decode($updateSalDig);
                if($updateSalDig->status == "ok"){
                  if($montoRetira > 0){
                    //tambien sumamos el efectivo retirado al saldo de la empresa
                    $saldoEfe = datoEmpresaSesion($usuario,"saldoEfectivo");
                    $saldoEfe = json_decode($saldoEfe)->dato;

                    $nuevoSaldo = $saldoEfe+$montoRetira;
                    $updateSaldo = sumaSaldo($nuevoSaldo,$saldoEfe,$idEmprersa,"saldoEfectivo");
                    $updateSaldo = json_decode($updateSaldo);
                    if($updateSaldo->status == "ok"){
                      $paso2 = 1;
                    }else{
                      $error = "No se actualizo el saldo de la empresa, reportar a soporte.";
                    }
                  }else{
                    //no se retiro efectivo, terminamos el proceso
                    $paso2 = 1;
                  }
                }else{
                  $error = "No fue posible actualizar el saldo digital de la empresa";
                }
              }else{
                //error en el deposito de excedente por pago en efectivo
                $error = "Error en el proceso de deposito de excedente";
              }
            }else{
              //error en el deposito de pagos por medios digitlaes 
              $error = "Error en el proceso de deposito de pagos digitales";
            }
          }else{
            //ocurrio un error al registrar la salida digital
            $error = "Error en el proceso del salida digital";
          }
        }else{
          if($montoRetira > 0){
            //no registro medios digitales, asi que solo registramos la venta en efectivo
            $concep6 = "Deposito de pago en efectivo";
            $mov6 = guardaMovCaja($montoRetira,$fecha,$hora,$idUsuario,'7',$concep6,$idSucursal,'E',$idEmprersa);
            $mov6 = json_decode($mov6);
            if($mov6->status == "ok"){
              
              $saldoEfe = datoEmpresaSesion($usuario,"saldoEfectivo");
              $saldoEfe = json_decode($saldoEfe)->dato;

              $nuevoSaldo = $saldoEfe+$montoRetira;
              $updateSaldo = sumaSaldo($nuevoSaldo,$saldoEfe,$idEmprersa,"saldoEfectivo");
              $updateSaldo = json_decode($updateSaldo);
              if($updateSaldo->status == "ok"){
                $paso2 = 1;  
              }else{
                $error = "No se actualizo el saldo de la empresa, reportar a soporte.";
              }
            }else{
              //error al registrar el deposito en efectivo
              $error = "Error en el proceso de deposito en efectivo 2";
            }
          }else{
            //no registro salida para la empresa, terminaoms el proceso
            $paso2 = 1;
          }
          
        }

        // se agrega un paso extra por si se detecta una diferencia en los cierres
        $paso3 = 0;

        if($ingresoCajero > 0){
          //el cajero tiene ingresos extras
          $montoTotalCajeroReal = $montoTotalCajeroReal + $ingresoCajero;
        }

        if($gastoCajero > 0){
          //el cajero tiene gastos
          $montoTotalCajeroReal = $montoTotalCajeroReal - $gastoCajero;
        }
        
        //ahora consultamos si tiene precortes
        if($montoPrecorte > 0){
          $montoTotalCajeroReal = $montoTotalCajeroReal - $montoPrecorte;
        }


        
        

        if($efecTivoTot < $montoTotalCajeroReal){
          //el cajero tiene faltante
          $diferencia = $montoTotalCajeroReal - $efecTivoTot;
          $concep6 = "Faltante de caja ".$usuario;
          $mov6 = guardaMovCaja($diferencia,$fecha,$hora,$idUsuario,'14',$concep6,$idSucursal,'S',$idEmprersa);
          $mov6 = json_decode($mov6);
          if($mov6->status == "ok"){
            //descontamos esa diferencia del global de cajas
            $saldoEfe6 = datoEmpresaSesion($usuario,"saldoEfectivo");
            $saldoEfe6 = json_decode($saldoEfe6)->dato;
            $nuevoSaldo6 = $saldoEfe6 - $diferencia;
            $updateSaldo6 = sumaSaldo($nuevoSaldo6,$saldoEfe6,$idEmprersa,"saldoEfectivo");
            $updateSaldo6 = json_decode($updateSaldo6);
            if($updateSaldo6->status == "ok"){
              $paso3 = 1;
            }else{
              $error = "Error al cuadrar la diferencia 6";
            }
          }
        }elseif($efecTivoTot > $montoTotalCajeroReal){
          //el cajero tiene de mas
          $diferencia = $efecTivoTot - $montoTotalCajeroReal;
          $concep7 = "Sobrante de Caja ".$usuario;
          $mov7 = guardaMovCaja($diferencia,$fecha,$hora,$idUsuario,'3',$concep7,$idSucursal,'E',$idEmprersa);
          $mov7 = json_decode($mov7);
          if($mov7->status == "ok"){
            $saldoEfe7 = datoEmpresaSesion($usuario,"saldoEfectivo");
            $saldoEfe7 = json_decode($saldoEfe7)->dato;
            $nuevoSaldo7 = $saldoEfe7 + $diferencia;
            $updateSaldo7 = sumaSaldo($nuevoSaldo7,$saldoEfe7,$idEmprersa,"saldoEfectivo");
            $updateSaldo7 = json_decode($updateSaldo7);
            if($updateSaldo7->status == "ok"){
              $paso3 = 1;
            }else{
              $error = "Error al cuadrar la diferencia 7";
            }
          }
        }else{
          //el cierre de caja si cuadra, por lo que damos pase libre
          $paso3 = 1;
        }

        
        if($paso1 == 1 && $paso2 == 1 && $paso3 == 1){
          $res = ["status"=>"ok","mensaje"=>"operationSuccess"];
          echo json_encode($res);
        }else{
          //ocurrio un error durante el proceso de registro
          $res = ["status"=>"error","mensaje"=>"Ocurrio un error durante el proceso de registro de ventas."];
          echo json_encode($res);
        }


      }else{
        //no cuenta con apertura
        $res = ["status"=>"error","mensaje"=>"El cajero no cuenta con una apertura del dia. Movimiento no procesado"];
        echo json_encode($res);
      }
    } catch (\Throwable $th) {
      //throw $th;
      $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al consultar los movimientos de caja. ".$th];
      echo json_encode($res);
    }

  }elseif(!empty($_POST['addTrabajoCobro'])){
    // seccion para registar el cobro de un trabajo / servicio
    $usuario = $_SESSION['usuarioPOS'];
    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    $idTrabajo = $_POST['addTrabajoCobro'];
    //verificamos que exista el trabajo
    //consulta obsoleta
    // $sql = "SELECT * FROM TRABAJOS WHERE idTrabajo = '$idTrabajo' AND empresaID = '$idEmprersa' AND 
    // sucursalID = '$idSucursal'";
    // Se modifica consulta para poder cobrar los servicios de todas las sucursales
    $sql = "SELECT * FROM TRABAJOS WHERE idTrabajo = ? AND empresaID = ?";
    try {
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,"ii",$idTrabajo,$idEmprersa);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      if(mysqli_num_rows($result) == 1){
        //antes de agregarlo a DETALLEVENTA verificamos que no este ya agregado al carrito
        //un trabajo puede tener un cobro previo por su anticipo, por eso solo se revisan los carritos abiertos
        $sql2 = "SELECT * FROM DETALLEVENTA WHERE trabajoID = ? AND ventaID IS NULL";
        try {
          $query2 = mysqli_prepare($conexion, $sql2);
          mysqli_stmt_bind_param($query2,"i",$idTrabajo);
          mysqli_stmt_execute($query2);
          $result2 = mysqli_stmt_get_result($query2);
          $fetchTrabajo = mysqli_fetch_assoc($result);
          if(!empty($fetchTrabajo['fechaCobro'])){
            //otro usuario ya lo cobro
            $respuesta = "DataError+-_-+El servicio ya fue cobrado, actualiza la pagina.";
            echo $respuesta;
          }elseif(mysqli_num_rows($result2) == 0){
            //no se encuentra agregado ahora lo agregamos a DETALLEVENTA
            $precioFinal = $fetchTrabajo['costoFinal'];
            $anticipo = $fetchTrabajo['anticipo'];

            $costoFinal = $precioFinal-$anticipo;

            $sql3 = "INSERT INTO DETALLEVENTA (cantidadVenta,precioUnitario,subtotalVenta,usuarioVenta,
            sucursalID,trabajoID) VALUES ('1','$costoFinal','$costoFinal','$usuario','$idSucursal','$idTrabajo')";
            try {
              $query3 = mysqli_query($conexion, $sql3);
              //se inserto correctamente, regresamos el carrito actualizado
              $carrito = contenidoCarrito($usuario);
              $respuesta = "operationSuccess+-_-+".$carrito['contenido']."+-_-+".$carrito['total']."+-_-+".$carrito['totalArti'];
              echo $respuesta;
            } catch (\Throwable $th) {
              //error al insertar el traajo en DETALLEVENTA
              $respuesta = "DataError+-_-+Ocurrio un error al registrar la venta ".$th;
              echo $respuesta;
            }
          }else{
            //ya se encuentra agregado, 
            $respuesta = "DataError+-_-+El servicio ya se encuentra en un carrito de cobro.";
            echo $respuesta;
          }
        } catch (\Throwable $th) {
          //error 
          $respuesta = "DataError+-_-+Ocurrio un error al consultar la venta ".$th;
          echo $respuesta;
        }
      }else{
        //trabajo nho localizado
        echo "DataError+-_-+Trabajo no localizado en sucursal.";
      }
    } catch (\Throwable $th) {
      //throw $th;
      echo "DataError+-_-+Ocurrio un error al consultar el trabajo, reporta a soporte. ".$th;
    }
  }elseif(!empty($_POST['detalleUpdateCaja'])){
    // seccion para actualizart el precio unitario del articulo
    $auxDetalle = $_POST['detalleUpdateCaja'];
    $montoNuevo = floatval($_POST['montoUpdateDetalle']);
    $usuario = $_SESSION['usuarioPOS'];

    $detalle = explode("subTotVenta",$auxDetalle);
    $idDetalle = $detalle[1];

    $sql = "SELECT * FROM DETALLEVENTA WHERE idDetalleVenta = ? AND 
    usuarioVenta = ? AND ventaID IS NULL";
    try {
      $query = mysqli_prepare($conexion, $sql);
      mysqli_stmt_bind_param($query,"is",$idDetalle,$usuario);
      mysqli_stmt_execute($query);
      $result = mysqli_stmt_get_result($query);
      if(mysqli_num_rows($result) == 1){
        $fetch = mysqli_fetch_assoc($result);
        $cantidadActual = $fetch['cantidadVenta'];
        $montoActual = $fetch['precioUnitario'];

        $nuevoSubtotal = $cantidadActual * $montoNuevo;
        $porceDesc = "0.00";

        if($montoNuevo < $montoActual){
          //tiene descuento
          $porce = (($montoActual - $montoNuevo) / $montoActual) * 100;
          $porceDesc = floatval($porce);
        }

        $sql2 = "UPDATE DETALLEVENTA SET precioUnitario = ?, 
        subtotalVenta = ?, descuento = ? WHERE 
        idDetalleVenta = ? AND usuarioVenta = ? AND ventaID IS NULL";
        try {
          $query2 = mysqli_prepare($conexion, $sql2);
          mysqli_stmt_bind_param($query2,"dddis",$montoNuevo,$nuevoSubtotal,$porceDesc,$idDetalle,$usuario);
          mysqli_stmt_execute($query2);
          //si llega aqui se completo
          $res = ['status'=>'ok','mensaje'=>'operationComplete'];
          echo json_encode($res);
        } catch (\Throwable $th) {
          //throw $th;
          $res = ['status'=>'error','mensaje'=>'Ocurrio un error al actualizar el precio unitario'];
          echo json_encode($res);
        }
      }else{
        //venta no localizada
        $res = ['status'=>'error','mensaje'=>'No fue posible localizar la venta'];
        echo json_encode($res);
      }
    } catch (\Throwable $th) {
      //throw $th;
      $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar la venta'];
      echo json_encode($res);
    }
  }else{
    $res = ['status'=>'error','mensaje'=>'Metodo no detectado, asegurate de capturar los datos correctamente.'];
    echo json_encode($res);
  }
}

?>