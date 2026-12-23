<?php 

function getTotalVenta($usuario,$sucursal){
  require('conexion.php');
  $res = [];
  if(!$conexion){
    require('../conexion.php');
    if(!$conexion){
      require('../includes/conexion.php');
    }
  }

  $sql = "SELECT SUM(subtotalVenta) AS totalVenta FROM DETALLEVENTA WHERE usuarioVenta = '$usuario' 
  AND sucursalID = '$sucursal' AND ventaID IS NULL";
  try {
    $query = mysqli_query($conexion, $sql);
    $fetch = mysqli_fetch_assoc($query);
    $totalVenta = $fetch['totalVenta'];
    $res = ["status"=>"ok","data"=>$totalVenta];
    return json_encode($res);
  } catch (Throwable $th) {
    //error al consultar el total
    $res = ["status"=>"error","mensaje"=>"Ocurrio un error al consultar el total: ".$th];
    return json_encode($res);
  }

}//fin getTotalVenta

function contenidoCarrito($usuario){
  //arma el contenido del carrito, se usa en la pagina de caja y en todas sus operaciones
  require('conexion.php');
  $contenido = "";
  $total = 0;
  $totalArti = 0;

  $sql = "SELECT a.*, b.nombreArticulo FROM DETALLEVENTA a LEFT JOIN ARTICULOS b ON a.articuloID = b.idArticulo 
  WHERE a.usuarioVenta = ? AND a.ventaID IS NULL ORDER BY a.idDetalleVenta";
  $query = mysqli_prepare($conexion, $sql);
  mysqli_stmt_bind_param($query,"s",$usuario);
  mysqli_stmt_execute($query);
  $result = mysqli_stmt_get_result($query);
  while($fetchVen = mysqli_fetch_assoc($result)){
    $nombreProdVenta = $fetchVen['nombreArticulo'] ?? "Cobro de Servicio";
    $cantidadVenta = $fetchVen['cantidadVenta'];
    $subTotal = $fetchVen['subtotalVenta'];
    $idProdVenta = $fetchVen['idDetalleVenta'];
    $total = $total + $subTotal;
    $totalArti = $totalArti + $cantidadVenta;

    //algunos nombres tienen sus acentos guardados como entidades html
    $nombreProdVenta = html_entity_decode($nombreProdVenta,ENT_QUOTES,'UTF-8');
    if(mb_strlen($nombreProdVenta) > 20){
      $cadenaTruncada = mb_substr($nombreProdVenta, 0, 20)."...";
    }else{
      $cadenaTruncada = $nombreProdVenta;
    }
    $cadenaTruncada = htmlspecialchars($cadenaTruncada,ENT_QUOTES,'UTF-8');

    if($fetchVen['chipID'] > 0 || $fetchVen['trabajoID'] > 0){
      //se trata de un chip o servicio, no ponemos los metodos
      $metodoMenos = "";
      $metodoMas = "";
      $readOnly = "readonly";
    }else{
      //si ponemos los metodos
      $metodoMenos = "onclick='delOneProd($idProdVenta)'";
      $metodoMas = "onclick='addMoreProd($idProdVenta)'";
      $readOnly = "";
    }

    $contenido .= "
    <tr class='p-1' style='height: 58px;'>
      <td style='font-size:11px;height: 58px !important;'>$cadenaTruncada</td>
      <td class='d-flex ' style='height: 58px;'>
        <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' $metodoMenos class='bi bi-cart-dash-fill m-2' viewBox='0 0 16 16'><path d='M.5 1a.5.5 0 0 0 0 1h1.11l.401 1.607 1.498 7.985A.5.5 0 0 0 4 12h1a2 2 0 1 0 0 4 2 2 0 0 0 0-4h7a2 2 0 1 0 0 4 2 2 0 0 0 0-4h1a.5.5 0 0 0 .491-.408l1.5-8A.5.5 0 0 0 14.5 3H2.89l-.405-1.621A.5.5 0 0 0 2 1zM6 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0m7 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0M6.5 7h4a.5.5 0 0 1 0 1h-4a.5.5 0 0 1 0-1'/></svg>
        <input type='text' value='$cantidadVenta' pattern='[0-9]+' id='cantVent$idProdVenta' class='form-control' style='width:60px;' onchange='updateCantProd(this.id)' $readOnly>
        <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' $metodoMas class='bi bi-cart-plus-fill m-2' viewBox='0 0 16 16'><path d='M.5 1a.5.5 0 0 0 0 1h1.11l.401 1.607 1.498 7.985A.5.5 0 0 0 4 12h1a2 2 0 1 0 0 4 2 2 0 0 0 0-4h7a2 2 0 1 0 0 4 2 2 0 0 0 0-4h1a.5.5 0 0 0 .491-.408l1.5-8A.5.5 0 0 0 14.5 3H2.89l-.405-1.621A.5.5 0 0 0 2 1zM6 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0m7 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0M9 5.5V7h1.5a.5.5 0 0 1 0 1H9v1.5a.5.5 0 0 1-1 0V8H6.5a.5.5 0 0 1 0-1H8V5.5a.5.5 0 0 1 1 0'/></svg>
      </td>
      <td style='height: 58px;' id='subTotVenta$idProdVenta' onclick='modPreUnit(this.id)'>$$subTotal</td>
      <td class='text-center' style='height: 58px;'>
        <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' onclick='delProd($idProdVenta)' class='bi bi-trash-fill text-danger' viewBox='0 0 16 16'><path d='M2.5 1a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1H3v9a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V4h.5a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H10a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1zm3 4a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 .5-.5M8 5a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7A.5.5 0 0 1 8 5m3 .5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 1 0'/></svg>
      </td>
    </tr>";
  }//fin del while

  $total = number_format($total,2,'.','');
  return ["contenido"=>$contenido,"total"=>$total,"totalArti"=>$totalArti];
}//fin contenidoCarrito

function getTotalArti($usuario,$sucursal){
  require('conexion.php');
  $res = [];
  if(!$conexion){
    require('../conexion.php');
    if(!$conexion){
      require('../includes/conexion.php');
    }
  }
  $sql = "SELECT SUM(cantidadVenta) AS nArticulos FROM DETALLEVENTA WHERE usuarioVenta = '$usuario'
  AND sucursalID = '$sucursal' AND ventaID IS NULL";
  try {
    $query = mysqli_query($conexion, $sql);
    $fetch = mysqli_fetch_assoc($query);
    $totalArti = $fetch['nArticulos'];

    $res = ["status"=>"ok","data"=>$totalArti];
    return json_encode($res);
  } catch (\Throwable $th) {
    //error de consulta
    $res = ["status"=>"error","mensaje"=>"Ocurrio un error al consultar los articulos"];
    return json_encode($res);
  }
}

function verTicket($ticket,$idUsuario){ 
  require('conexion.php');
  $res = [];
  if(!$conexion){
    require('../conexion.php');
    if(!$conexion){
      require('../includes/conexion.php');
    }
  }

  $sql = "SELECT * FROM VENTAS WHERE idVenta = '$ticket' AND empresaID = '$idUsuario'";
  try {
    $query = mysqli_query($conexion, $sql);
    $fetch = mysqli_fetch_assoc($query);
    if(mysqli_num_rows($query) > 0){
      $idVenta = $fetch['idVenta'];
      // $sql2 = "SELECT * FROM DETALLEVENTA a INNER JOIN ARTICULOS b ON a.articuloID = b.idArticulo  WHERE ventaID = '$idVenta'";
      $sql2 = "SELECT * FROM DETALLEVENTA WHERE ventaID = '$idVenta'";
      try {
        $query2 = mysqli_query($conexion, $sql2);
        $data2 = [];
        $x = 0;
        $idSucursal = "";
        while($fetch2 = mysqli_fetch_assoc($query2)){
          //verificamos si el registro es articulo o servicio
          if($fetch2['articuloID'] != NULL || $fetch2['articuloID'] > 0){
            //es articulo
            $idDetalle = $fetch2['idDetalleVenta'];
            $sqlExt2 = "SELECT * FROM DETALLEVENTA a INNER JOIN ARTICULOS b 
            ON a.articuloID = b.idArticulo  WHERE ventaID = '$idVenta' AND idDetalleVenta = '$idDetalle'";
            $queryExt2 = mysqli_query($conexion, $sqlExt2);
            $fetchExt2 = mysqli_fetch_assoc($queryExt2);
            $data2[$x] = $fetchExt2;

            //verificamos si el articulo es un CHIP
            if($fetchExt2['esChip'] == 1){
              //consultamos el codigo del chip
              $idPro = $fetchExt2['chipID'];
              $sqlExt3 = "SELECT * FROM DETALLECHIP WHERE idChip = '$idPro'";
              $queryExt3 = mysqli_query($conexion, $sqlExt3);
              $fetchExt3 = mysqli_fetch_assoc($queryExt3);
              $codigoChip = $fetchExt3['codigoChip'];
              $data2[$x] += ['codigoChip'=>$codigoChip];

            }
          }else{
            $idTrabajo = $fetch2['trabajoID'];
            //es trabajo/servicio, consultamos el nombre del servicio para agregarlo al ticket
            $sqlExt3 = "SELECT a.*,c.nombreServicio,b.tipoDispositivo,b.marca,b.modelo FROM DETALLEVENTA a INNER JOIN TRABAJOS b ON a.trabajoID = b.idTrabajo 
            INNER JOIN SERVICIOS c ON b.servicioID = c.idServicio 
            WHERE a.ventaID = '$ticket' AND b.idTrabajo = $idTrabajo";
            $queryExt3 = mysqli_query($conexion, $sqlExt3);
            $fetchExt3 = mysqli_fetch_assoc($queryExt3);
            $data2[$x] = $fetchExt3;
            // print_r($fetchExt3);
            // $auxX = $x;
            // if(mysqli_num_rows($queryExt3) > 1){
            //   while($fetchExt3 = mysqli_fetch_assoc($queryExt3)){
            //     print_r($fetchExt3);
            //     $data2[$x] = $fetchExt3;
            //     $x++;
            //   }//fin del while tickets

            // }else{
            //   $fetchExt3 = mysqli_fetch_assoc($queryExt3);
            //   $data2[$x] = $fetchExt3;
            // }

          }
          // $data2[$x] = $fetch2;
          $idSucursal = $fetch2['sucursalID'];
          $x++;
        }//fin del while
        $sql3 = "SELECT * FROM SUCURSALES WHERE idSucursal = '$idSucursal'";
        try {
          $query3 = mysqli_query($conexion,$sql3);
          $fetch3 = mysqli_fetch_assoc($query3);

          $data3 = $fetch3;
          $res = ["status"=>"ok","venta"=>$fetch,"detalleVenta"=>$data2,"sucursalVenta"=>$data3];
          return json_encode($res);
        } catch (\Throwable $th){
          $res = ["status"=>"error","mensaje"=>"Error al consultar la sucursal de venta: ".$th];
          return json_encode($res);
        }

      } catch (\Throwable $th) {
        //throw $th;
        $res = ["status"=>"error","mensaje"=>"Error al consultar el detalle venta: ".$th];
        return json_encode($res);
      }
    }else{
      $res = ["status"=>"error","mensaje"=>"noData"];
      return json_encode($res);
    }
    
    
  } catch (\Throwable $th) {
    $res = ["status"=>"error","mensaje"=>"Error al consultar el ticket: ".$th];
    return json_encode($res);
  }

}

function verTicketByCliente($cliente){
  require('conexion.php');
  $res = [];
  if(!$conexion){
    require('../conexion.php');
    if(!$conexion){
      require('../includes/conexion.php');
    }
  }

  $sql = "SELECT *,(SELECT SUM(b.cantidadVenta) FROM DETALLEVENTA b 
  WHERE b.ventaID = a.idVenta) AS numArti,(SELECT c.nombreUsuario FROM 
  USUARIOS c WHERE c.idUsuario = a.usuarioID) AS nombreUsuario FROM VENTAS a WHERE a.clienteID = '$cliente'";

  try {
    $query = mysqli_query($conexion, $sql);
    $data = [];
    $i = 0;
    while($fetch = mysqli_fetch_assoc($query)){
      $data[$i] = $fetch;
      $i++;
    }//fin del while
    $res = ["status"=>"ok","data"=>$data];
    return json_encode($res);
  } catch (\Throwable $th) {
    $res = ["status"=>"error","mensaje"=>"Ha ocurrido un error al consultas las ventas: ".$th];
    return json_encode($res);
  }
}

function ticketTrabajo($idTrabajo,$idEmpresa){
  require('conexion.php');
  $res = [];
  if(!$conexion){
    require('../conexion.php');
    if(!$conexion){
      require('../includes/conexion.php');
    }
  }

  $sql = "SELECT * FROM TRABAJOS a INNER JOIN CLIENTES b ON a.clienteID = b.idClientes 
  INNER JOIN USUARIOS c ON a.usuarioID = c.idUsuario INNER JOIN SUCURSALES d 
  ON a.sucursalID = d.idSucursal INNER JOIN EMPRESAS e ON e.idEmpresa = a.empresaID 
  INNER JOIN SERVICIOS f ON f.idServicio = a.servicioID
  WHERE a.idTrabajo = '$idTrabajo' AND a.empresaID = '$idEmpresa'";
  try {
    $query = mysqli_query($conexion, $sql);
    if(mysqli_num_rows($query) == 1){
      $fetch = mysqli_fetch_assoc($query);

      $res = ['status'=>'ok','data'=>$fetch];
      return json_encode($res);
    }else{
      //trabajo no lozalizado
      $res = ['status'=>'error','mensaje'=>'No fue posible localizar el trabajo'];
      return json_encode($res);
    }
  } catch (\Throwable $th) {
    //throw $th;
    $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar el trabajo: '.$th];
    return json_encode($res);
  }
}

function verGastos($idUsuario,$idEmpresa,$fecha){
  require('conexion.php');
  $res = [];
  if(!$conexion){
    require('../conexion.php');
    if(!$conexion){
      require('../includes/conexion.php');
    }
  }

  $sql = "SELECT * FROM MOVCAJAS WHERE fechaMovimiento = '$fecha' AND usuarioMov = '$idUsuario' 
  AND empresaMovID = '$idEmpresa' AND conceptoMov = '15'";
  try {
    $query = mysqli_query($conexion, $sql);
    $gasto = 0;
    while($fetch = mysqli_fetch_assoc($query)){
      $montoG = $fetch['montoMov'];
      $gasto = $gasto + $montoG;
    }//fin del while

    $res = ['status'=>'ok','data'=>$gasto,'mensaje'=>'operationSuccess'];
    return json_encode($res);
  } catch (\Throwable $th) {
    //no se pudo consultar la informacion
    $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar los gastos'];
    return json_encode($res);
  }
}

function verIngresos($idUsuario,$idEmpresa,$fecha){
  require('conexion.php');
  $res = [];
  if(!$conexion){
    require('../conexion.php');
    if(!$conexion){
      require('../includes/conexion.php');
    }
  }

  $sql = "SELECT * FROM MOVCAJAS WHERE fechaMovimiento = '$fecha' AND usuarioMov = '$idUsuario' 
  AND empresaMovID = '$idEmpresa' AND conceptoMov = '2'";
  try {
    $query = mysqli_query($conexion, $sql);
    $ingreso = 0;
    while($fetch = mysqli_fetch_assoc($query)){
      $montoIn = $fetch['montoMov'];
      $ingreso = $ingreso + $montoIn;
    }//fin del while

    $res = ['status'=>'ok','data'=>$ingreso,'mensaje'=>'operationSuccess'];
    return json_encode($res);
  } catch (\Throwable $th) {
    //no se pudo consultar la informacion
    $res = ['status'=>'error','mensaje'=>'Ocurrio un error al consultar los gastos'];
    return json_encode($res);
  }
}

?>