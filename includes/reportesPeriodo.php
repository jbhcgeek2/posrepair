<?php 
//Funciones de los reportes por periodo, las usan includes/reportesCaja.php (pantalla)
//y pdfReporte.php (PDF), asi ambos muestran siempre la misma informacion.
//Todos los importes se basan en lo realmente cobrado (totalVenta de VENTAS).

function ejecutaReporte($conexion,$sql,$tipos,$valores){
  $query = mysqli_prepare($conexion, $sql);
  if($tipos != ""){
    mysqli_stmt_bind_param($query,$tipos,...$valores);
  }
  mysqli_stmt_execute($query);
  $result = mysqli_stmt_get_result($query);
  $datos = [];
  while($fetch = mysqli_fetch_assoc($result)){
    foreach($fetch as $campo => $valor){
      if(is_string($valor) && strpos($valor,'&') !== false){
        //algunos nombres tienen sus acentos guardados como entidades html
        $fetch[$campo] = html_entity_decode($valor,ENT_QUOTES,'UTF-8');
      }
    }
    $datos[] = $fetch;
  }//fin del while
  return $datos;
}

function fechaValida($fecha){
  $aux = DateTime::createFromFormat('Y-m-d',$fecha);
  return $aux && $aux->format('Y-m-d') == $fecha;
}

function fechaTexto($fecha){
  $nombresMeses = [1=>'enero','febrero','marzo','abril','mayo','junio','julio','agosto',
  'septiembre','octubre','noviembre','diciembre'];
  $aux = strtotime($fecha);
  return date('j',$aux)." de ".$nombresMeses[date('n',$aux)]." de ".date('Y',$aux);
}

function mesTexto($mes){
  //recibe YYYY-MM
  $partes = explode(" ",fechaTexto($mes."-01"));
  return ucfirst($partes[2])." ".$partes[4];
}

//la sucursal de una venta se guarda en su detalle
function campoSucursalVenta(){
  return "(SELECT MIN(z.sucursalID) FROM DETALLEVENTA z WHERE z.ventaID = a.idVenta)";
}

//lo cobrado del ticket se reparte entre sus renglones segun el peso de cada subtotal
function campoMontoCobrado(){
  return "(b.subtotalVenta * a.totalVenta / NULLIF((SELECT SUM(y.subtotalVenta) 
  FROM DETALLEVENTA y WHERE y.ventaID = a.idVenta),0))";
}

function filtroVentas($filtros){
  //$filtros: empresa, fechaIni, fechaFin, sucursal, usuario, tipoPago
  $where = "a.empresaID = ? AND a.fechaVenta BETWEEN ? AND ? AND a.totalVenta > 0";
  $tipos = "iss";
  $valores = [$filtros['empresa'],$filtros['fechaIni'],$filtros['fechaFin']];
  if(!empty($filtros['sucursal'])){
    $where .= " AND ".campoSucursalVenta()." = ?";
    $tipos .= "i";
    $valores[] = $filtros['sucursal'];
  }
  if(!empty($filtros['usuario'])){
    $where .= " AND COALESCE(NULLIF(a.usuarioVenta,0),a.usuarioID) = ?";
    $tipos .= "i";
    $valores[] = $filtros['usuario'];
  }
  if(!empty($filtros['tipoPago'])){
    $where .= " AND a.tipoPago = ?";
    $tipos .= "s";
    $valores[] = $filtros['tipoPago'];
  }
  return ['where'=>$where,'tipos'=>$tipos,'valores'=>$valores];
}

function totalesVentas($conexion,$filtros){
  $filtro = filtroVentas($filtros);
  $sql = "SELECT COUNT(*) AS tickets, COALESCE(SUM(a.totalVenta),0) AS total FROM VENTAS a WHERE ".$filtro['where'];
  $datos = ejecutaReporte($conexion,$sql,$filtro['tipos'],$filtro['valores']);
  return $datos[0];
}

function tablaAgrupada($conexion,$filtros,$titulo,$columna,$campo,$joins,$orden,$total){
  //agrupa las ventas por un campo y calcula su porcentaje
  $filtro = filtroVentas($filtros);
  $sql = "SELECT $campo AS grupo, COUNT(*) AS tickets, SUM(a.totalVenta) AS total 
  FROM VENTAS a $joins WHERE ".$filtro['where']." GROUP BY grupo ORDER BY $orden";
  $datos = ejecutaReporte($conexion,$sql,$filtro['tipos'],$filtro['valores']);
  $filas = [];
  $tickets = 0;
  $suma = 0;
  foreach($datos as $dato){
    $porcentaje = $total > 0 ? ($dato['total'] / $total) * 100 : 0;
    $filas[] = [$dato['grupo'],$dato['tickets'],$dato['total'],$porcentaje];
    $tickets += $dato['tickets'];
    $suma += $dato['total'];
  }//fin del foreach
  return ['titulo'=>$titulo,
  'columnas'=>[[$columna,'texto'],['Ventas','numero'],['Importe','dinero'],['%','porcentaje']],
  'filas'=>$filas,'totales'=>['Total',$tickets,$suma,$suma > 0 ? 100 : 0]];
}

function tablaPorFecha($conexion,$filtros,$total){
  //periodos largos se agrupan por mes
  $dias = (strtotime($filtros['fechaFin']) - strtotime($filtros['fechaIni'])) / 86400;
  if($dias > 62){
    $tabla = tablaAgrupada($conexion,$filtros,'Ingresos por mes','Mes',"DATE_FORMAT(a.fechaVenta,'%Y-%m')",'','grupo ASC',$total);
    foreach($tabla['filas'] as &$fila){
      $fila[0] = mesTexto($fila[0]);
    }
    unset($fila);
  }else{
    $tabla = tablaAgrupada($conexion,$filtros,'Ingresos por dia','Fecha','a.fechaVenta','','grupo ASC',$total);
    foreach($tabla['filas'] as &$fila){
      $fila[0] = date('d/m/Y',strtotime($fila[0]));
    }
    unset($fila);
  }
  return $tabla;
}

function tablaPorPago($conexion,$filtros,$total){
  return tablaAgrupada($conexion,$filtros,'Por forma de pago','Forma de pago',"COALESCE(NULLIF(a.tipoPago,''),'Sin especificar')",'','total DESC',$total);
}

function reporteResumen($conexion,$filtros){
  $totales = totalesVentas($conexion,$filtros);
  $total = floatval($totales['total']);
  $tickets = intval($totales['tickets']);

  //periodo anterior con la misma cantidad de dias
  $dias = round((strtotime($filtros['fechaFin']) - strtotime($filtros['fechaIni'])) / 86400) + 1;
  $filtrosAnt = $filtros;
  $filtrosAnt['fechaFin'] = date('Y-m-d',strtotime($filtros['fechaIni']." -1 day"));
  $filtrosAnt['fechaIni'] = date('Y-m-d',strtotime($filtros['fechaIni']." -$dias day"));
  $totalAnterior = floatval(totalesVentas($conexion,$filtrosAnt)['total']);
  $variacion = "Sin ventas en el periodo anterior";
  if($totalAnterior > 0){
    $variacion = number_format((($total - $totalAnterior) / $totalAnterior) * 100,2)."%";
  }

  //articulos y servicios
  $filtro = filtroVentas($filtros);
  $sql = "SELECT IF(b.trabajoID > 0,'Servicios de taller','Articulos') AS grupo, SUM(b.cantidadVenta) AS cantidad, 
  SUM(".campoMontoCobrado().") AS total FROM VENTAS a INNER JOIN DETALLEVENTA b ON b.ventaID = a.idVenta 
  WHERE ".$filtro['where']." GROUP BY grupo ORDER BY total DESC";
  $datos = ejecutaReporte($conexion,$sql,$filtro['tipos'],$filtro['valores']);
  $filasTipo = [];
  $sumaTipo = 0;
  $cantidadTipo = 0;
  foreach($datos as $dato){
    $filasTipo[] = [$dato['grupo'],$dato['cantidad'],$dato['total'],$total > 0 ? ($dato['total'] / $total) * 100 : 0];
    $sumaTipo += $dato['total'];
    $cantidadTipo += $dato['cantidad'];
  }
  if($total - $sumaTipo >= 0.05){
    $filasTipo[] = ['Ventas sin detalle',0,$total - $sumaTipo,(($total - $sumaTipo) / $total) * 100];
  }
  $tablaTipo = ['titulo'=>'Articulos y servicios',
  'columnas'=>[['Tipo','texto'],['Cantidad','numero'],['Importe','dinero'],['%','porcentaje']],
  'filas'=>$filasTipo,'totales'=>['Total',$cantidadTipo,$total,$total > 0 ? 100 : 0]];

  //categorias con mas venta
  $sql = "SELECT d.nombreCategoria AS grupo, SUM(b.cantidadVenta) AS cantidad, SUM(".campoMontoCobrado().") AS total 
  FROM VENTAS a INNER JOIN DETALLEVENTA b ON b.ventaID = a.idVenta INNER JOIN ARTICULOS c ON b.articuloID = c.idArticulo 
  INNER JOIN CATEGORIA d ON c.categoriaID = d.idCategoria WHERE ".$filtro['where']." GROUP BY d.idCategoria,d.nombreCategoria 
  ORDER BY total DESC";
  $datos = ejecutaReporte($conexion,$sql,$filtro['tipos'],$filtro['valores']);
  $filasCat = [];
  $sumaCat = 0;
  $cantidadCat = 0;
  foreach($datos as $dato){
    $filasCat[] = [$dato['grupo'],$dato['cantidad'],$dato['total'],$total > 0 ? ($dato['total'] / $total) * 100 : 0];
    $sumaCat += $dato['total'];
    $cantidadCat += $dato['cantidad'];
  }
  $tablaCat = ['titulo'=>'Articulos por categoria',
  'columnas'=>[['Categoria','texto'],['Cantidad','numero'],['Importe','dinero'],['%','porcentaje']],
  'filas'=>$filasCat,'totales'=>['Total articulos',$cantidadCat,$sumaCat,$total > 0 ? ($sumaCat / $total) * 100 : 0]];

  //gastos pagados desde la caja
  $sqlGasto = "SELECT COALESCE(SUM(montoMov),0) AS gastos FROM MOVCAJAS WHERE empresaMovID = ? 
  AND fechaMovimiento BETWEEN ? AND ? AND tipoMov = 'S' AND conceptoMov IN (11,12,13,15)";
  $tiposGasto = "iss";
  $valoresGasto = [$filtros['empresa'],$filtros['fechaIni'],$filtros['fechaFin']];
  if(!empty($filtros['sucursal'])){
    $sqlGasto .= " AND sucursalMovID = ?";
    $tiposGasto .= "i";
    $valoresGasto[] = $filtros['sucursal'];
  }
  if(!empty($filtros['usuario'])){
    $sqlGasto .= " AND usuarioMov = ?";
    $tiposGasto .= "i";
    $valoresGasto[] = $filtros['usuario'];
  }
  $gastos = floatval(ejecutaReporte($conexion,$sqlGasto,$tiposGasto,$valoresGasto)[0]['gastos']);

  $sucursalJoin = "LEFT JOIN SUCURSALES s ON s.idSucursal = ".campoSucursalVenta();
  $usuarioJoin = "LEFT JOIN USUARIOS u ON u.idUsuario = COALESCE(NULLIF(a.usuarioVenta,0),a.usuarioID)";

  $tablas = [
    tablaPorPago($conexion,$filtros,$total),
    $tablaTipo,
    tablaAgrupada($conexion,$filtros,'Por sucursal','Sucursal',"COALESCE(s.nombreSuc,'Ventas sin detalle')",$sucursalJoin,'total DESC',$total),
    tablaAgrupada($conexion,$filtros,'Por vendedor','Vendedor',"COALESCE(CONCAT(u.nombreUsuario,' ',COALESCE(u.apPaternoUsuario,''),' (',u.userName,')'),'Sin vendedor')",$usuarioJoin,'total DESC',$total),
    tablaPorFecha($conexion,$filtros,$total),
    tablaAgrupada($conexion,$filtros,'Por hora del dia','Hora',"DATE_FORMAT(a.horaVenta,'%H:00')",'','grupo ASC',$total),
    $tablaCat
  ];

  return ['titulo'=>'Resumen de ventas',
  'indicadores'=>[
    ['Total cobrado','$'.number_format($total,2)],
    ['Ventas realizadas',number_format($tickets)],
    ['Venta promedio','$'.number_format($tickets > 0 ? $total / $tickets : 0,2)],
    ['Promedio diario','$'.number_format($total / $dias,2)],
    ['Gastos de caja','$'.number_format($gastos,2)],
    ['Cobrado menos gastos','$'.number_format($total - $gastos,2)],
    ['Periodo anterior','$'.number_format($totalAnterior,2)],
    ['Variacion',$variacion]
  ],'tablas'=>$tablas];
}

function reporteArticulos($conexion,$filtros){
  //articulos vendidos con su utilidad, solo cuando tienen precio de compra
  $filtro = filtroVentas($filtros);
  $sql = "SELECT c.nombreArticulo,d.nombreCategoria,c.precioCompra,SUM(b.cantidadVenta) AS cantidad,
  SUM(".campoMontoCobrado().") AS total FROM VENTAS a INNER JOIN DETALLEVENTA b ON b.ventaID = a.idVenta 
  INNER JOIN ARTICULOS c ON b.articuloID = c.idArticulo LEFT JOIN CATEGORIA d ON c.categoriaID = d.idCategoria 
  WHERE ".$filtro['where']." GROUP BY c.idArticulo,c.nombreArticulo,d.nombreCategoria,c.precioCompra ORDER BY total DESC";
  $datos = ejecutaReporte($conexion,$sql,$filtro['tipos'],$filtro['valores']);
  $filas = [];
  $cantidad = 0;
  $suma = 0;
  $sumaCosto = 0;
  $sumaUtilidad = 0;
  $sinCosto = 0;
  foreach($datos as $dato){
    $costo = null;
    $utilidad = null;
    if($dato['precioCompra'] > 0){
      $costo = $dato['precioCompra'] * $dato['cantidad'];
      $utilidad = $dato['total'] - $costo;
      $sumaCosto += $costo;
      $sumaUtilidad += $utilidad;
    }else{
      $sinCosto++;
    }
    $filas[] = [$dato['nombreArticulo'],$dato['nombreCategoria'],$dato['cantidad'],$dato['total'],$costo,$utilidad];
    $cantidad += $dato['cantidad'];
    $suma += $dato['total'];
  }
  if(empty($filtros['verCosto'])){
    //el costo y la utilidad solo son visibles para el administrador
    $filas = array_map(function($fila){ return array_slice($fila,0,4); },$filas);
    return ['titulo'=>'Articulos vendidos',
    'indicadores'=>[['Total de articulos','$'.number_format($suma,2)],['Piezas vendidas',number_format($cantidad)]],
    'tablas'=>[['titulo'=>'Detalle de articulos',
    'columnas'=>[['Articulo','texto'],['Categoria','texto'],['Cantidad','numero'],['Importe','dinero']],
    'filas'=>$filas,'totales'=>['Total','',$cantidad,$suma]]]];
  }
  $nota = "";
  if($sinCosto > 0){
    $nota = "$sinCosto de ".count($filas)." articulos no tienen precio de compra capturado, por lo que no se incluyen en el costo ni en la utilidad.";
  }
  return ['titulo'=>'Articulos vendidos y utilidad','nota'=>$nota,
  'indicadores'=>[
    ['Total de articulos','$'.number_format($suma,2)],
    ['Piezas vendidas',number_format($cantidad)],
    ['Utilidad conocida','$'.number_format($sumaUtilidad,2)],
    ['Articulos sin precio de compra',number_format($sinCosto)]
  ],'tablas'=>[['titulo'=>'Detalle de articulos',
  'columnas'=>[['Articulo','texto'],['Categoria','texto'],['Cantidad','numero'],['Importe','dinero'],['Costo','dinero'],['Utilidad','dinero']],
  'filas'=>$filas,'totales'=>['Total','',$cantidad,$suma,$sumaCosto,$sumaUtilidad]]]];
}

function reportePorCobrar($conexion,$filtros){
  //trabajos terminados que aun no se cobran, segun su fecha de termino
  $sql = "SELECT a.numTrabajo,b.nombreCliente,b.telefonoCliente,CONCAT(a.marca,' ',a.modelo) AS equipo,s.nombreSuc,
  a.fechaTermino,DATEDIFF(CURDATE(),a.fechaTermino) AS dias,(COALESCE(a.costoFinal,0) - a.anticipo) AS saldo 
  FROM TRABAJOS a LEFT JOIN CLIENTES b ON a.clienteID = b.idClientes LEFT JOIN SUCURSALES s ON a.sucursalID = s.idSucursal 
  WHERE a.empresaID = ? AND a.estatusTrabajo = 'Finalizado' AND a.fechaCobro IS NULL AND a.fechaTermino BETWEEN ? AND ?";
  $tipos = "iss";
  $valores = [$filtros['empresa'],$filtros['fechaIni'],$filtros['fechaFin']];
  if(!empty($filtros['sucursal'])){
    $sql .= " AND a.sucursalID = ?";
    $tipos .= "i";
    $valores[] = $filtros['sucursal'];
  }
  $sql .= " ORDER BY CAST(a.numTrabajo AS UNSIGNED) ASC";
  $datos = ejecutaReporte($conexion,$sql,$tipos,$valores);
  $filas = [];
  $suma = 0;
  $antiguos = 0;
  foreach($datos as $dato){
    $filas[] = [$dato['numTrabajo'],$dato['nombreCliente'],$dato['telefonoCliente'],$dato['equipo'],$dato['nombreSuc'],
    date('d/m/Y',strtotime($dato['fechaTermino'])),$dato['dias'],$dato['saldo']];
    $suma += $dato['saldo'];
    $antiguos += $dato['dias'] > 90 ? 1 : 0;
  }
  return ['titulo'=>'Reparaciones por cobrar','nota'=>'El periodo corresponde a la fecha en que se termino la reparacion.',
  'indicadores'=>[
    ['Reparaciones por cobrar',number_format(count($filas))],
    ['Saldo por cobrar','$'.number_format($suma,2)],
    ['Con mas de 90 dias',number_format($antiguos)]
  ],'tablas'=>[['titulo'=>'Detalle de reparaciones',
  'columnas'=>[['Folio','texto'],['Cliente','texto'],['Telefono','texto'],['Equipo','texto'],['Sucursal','texto'],['Termino','texto'],['Dias','numero'],['Saldo','dinero']],
  'filas'=>$filas,'totales'=>['Total','','','','','','',$suma]]]];
}

function reporteCanceladas($conexion,$filtros){
  $sql = "SELECT a.idVentaOriginal,a.fechaVenta,a.fechaCancelacion,u.userName,a.usuarioCancela,a.motivoCancelacion,a.totalVenta 
  FROM VENTASCANCELADAS a LEFT JOIN USUARIOS u ON u.idUsuario = a.usuarioID 
  WHERE a.empresaID = ? AND DATE(a.fechaCancelacion) BETWEEN ? AND ?";
  $tipos = "iss";
  $valores = [$filtros['empresa'],$filtros['fechaIni'],$filtros['fechaFin']];
  if(!empty($filtros['usuario'])){
    $sql .= " AND a.usuarioID = ?";
    $tipos .= "i";
    $valores[] = $filtros['usuario'];
  }
  $sql .= " ORDER BY a.fechaCancelacion DESC";
  $datos = ejecutaReporte($conexion,$sql,$tipos,$valores);
  $filas = [];
  $suma = 0;
  foreach($datos as $dato){
    $filas[] = [$dato['idVentaOriginal'],date('d/m/Y',strtotime($dato['fechaVenta'])),date('d/m/Y',strtotime($dato['fechaCancelacion'])),
    $dato['userName'],$dato['usuarioCancela'],$dato['motivoCancelacion'],$dato['totalVenta']];
    $suma += $dato['totalVenta'];
  }
  return ['titulo'=>'Ventas canceladas','nota'=>'El periodo corresponde a la fecha de cancelacion. Este reporte incluye todas las sucursales.',
  'indicadores'=>[
    ['Ventas canceladas',number_format(count($filas))],
    ['Importe cancelado','$'.number_format($suma,2)]
  ],'tablas'=>[['titulo'=>'Detalle de cancelaciones',
  'columnas'=>[['Venta','texto'],['Fecha venta','texto'],['Cancelacion','texto'],['Cajero','texto'],['Cancelo','texto'],['Motivo','texto'],['Importe','dinero']],
  'filas'=>$filas,'totales'=>['Total','','','','','',$suma]]]];
}

function reporteIngresos($conexion,$filtros){
  //informacion del comprobante de ingresos
  $totales = totalesVentas($conexion,$filtros);
  $total = floatval($totales['total']);
  $dias = round((strtotime($filtros['fechaFin']) - strtotime($filtros['fechaIni'])) / 86400) + 1;
  $indicadores = [
    ['Total de ingresos','$'.number_format($total,2)],
    ['Ventas realizadas',number_format($totales['tickets'])],
    ['Promedio diario','$'.number_format($total / $dias,2)]
  ];
  return ['titulo'=>'Comprobante de ingresos','total'=>$total,'indicadores'=>$indicadores,
  'tablas'=>[tablaPorFecha($conexion,$filtros,$total),tablaPorPago($conexion,$filtros,$total)]];
}

function generaReporte($conexion,$tipo,$filtros){
  switch ($tipo) {
    case 'resumen':
      return reporteResumen($conexion,$filtros);
    case 'articulos':
      return reporteArticulos($conexion,$filtros);
    case 'porCobrar':
      return reportePorCobrar($conexion,$filtros);
    case 'canceladas':
      return reporteCanceladas($conexion,$filtros);
    case 'ingresos':
      return reporteIngresos($conexion,$filtros);
    default:
      return false;
  }
}

function filtrosReporte($datos,$idEmpresa,$rolUsuario,$idSucursal,$idUsuario){
  //valida los filtros y limita la informacion segun el rol del usuario
  $fechaIni = $datos['fechaIni'] ?? "";
  $fechaFin = $datos['fechaFin'] ?? "";
  if(!fechaValida($fechaIni) || !fechaValida($fechaFin) || $fechaFin < $fechaIni){
    return false;
  }
  $filtros = ['empresa'=>$idEmpresa,'fechaIni'=>$fechaIni,'fechaFin'=>$fechaFin,
  'sucursal'=>intval($datos['sucursal'] ?? 0),'usuario'=>intval($datos['usuario'] ?? 0),
  'tipoPago'=>$datos['tipoPago'] ?? "",'verCosto'=>$rolUsuario == "Administrador"];
  if($rolUsuario == "Encargado"){
    //solo puede ver su sucursal
    $filtros['sucursal'] = $idSucursal;
  }elseif($rolUsuario != "Administrador"){
    //solo puede ver sus propias ventas
    $filtros['sucursal'] = $idSucursal;
    $filtros['usuario'] = $idUsuario;
  }
  return $filtros;
}
?>