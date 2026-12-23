<!DOCTYPE html>
<html lang="en">
<?php
//session_start();

error_reporting(E_ALL);
 	include("includes/head.php");
?>

<body class="app">   	
  <?php
    include("includes/header.php");
    include("includes/empresas.php");
    include("includes/conexion.php");
    include("includes/articulos.php");
    include("includes/cliente.php");
    include("includes/operacionesCaja.php");
    include("includes/ventas.php");

    $empresa = datoEmpresaSesion($usuario,"id");
    $idEmprersa = json_decode($empresa)->dato;
    $datosUsuario = getDataUser($usuario,$idEmprersa);
    $idSucursal = json_decode($datosUsuario)->sucursalID;
    $idUsuario = json_decode($datosUsuario)->idUsuario;
    $idEmpresaSesion = $idEmprersa;

    //antes de proceder, verificamos si existe el cierre y apertura del dia
    $apertura = existeApertura($idUsuario,$idSucursal,$idEmprersa);
    $datoApertura = json_decode($apertura);
    // print_r($datoApertura);
    if($datoApertura->status == "ok"){
      if($datoApertura->mensaje == "noData"){
        //no existe la apertura del dia, por lo que mostraremos un modal
        //para que pueda realizar su apertura del dia
        $sqlCi = "SELECT * FROM MOVCAJAS WHERE empresaMovID = '$idEmprersa' AND sucursalMovID = '$idSucursal' 
        AND conceptoMov = '4'ORDER BY fechaMovimiento DESC LIMIT 1";
        $queryCi = mysqli_query($conexion, $sqlCi);
        $saldoCierre = 0;
        if(mysqli_num_rows($queryCi) == 1){
          $fetchCi = mysqli_fetch_assoc($queryCi);
          $saldoCierre = $fetchCi['montoMov'];
        }
        ?>
          <div class="modal fade" tabindex="-1" id="modalAperturaDia" data-bs-backdrop="static">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Apertura del dia</h5>
                </div>
                <div class="modal-body">
                  <div class="row">
                    <form id="datosApertura" class="row">
                      <div class="col-sm-12 col-md-4 mb-3">
                        <label for="fechaMov" class="form-label">Fecha</label>
                        <input type="date" name="fechaMov" id="fechaMov" value="<?php echo date('Y-m-d'); ?>" 
                        readonly class="form-control">
                      </div>
                      <div class="col-sm-12 col-md-4 mb-3">
                        <label for="usuarioMov" class="form-label">Usuario</label>
                        <input type="text" id="usuarioMov" name="usuarioMov" 
                        value="<?php echo $usuario; ?>" readonly class="form-control">
                      </div>
                      <div class="col-sm-12 col-md-4 mb-3">
                        <label for="tipoMov" class="form-label">Concepto</label>
                        <select name="tipoMov" id="tipoMov" class="form-select">
                          <option value="" disabled>Seleccione</option>
                          <?php 
                            $sqlConcep = "SELECT * FROM CONCEPTOSMOV WHERE estatusConcepto = '1'";
                            $queryConcep = mysqli_query($conexion, $sqlConcep);
                            while($fetchConcep = mysqli_fetch_assoc($queryConcep)){
                              $nombreCon = $fetchConcep['nombreConcepto'];
                              $idConce = $fetchConcep['idConcepto'];
                              if($idConce == 1){
                                echo "<option value='$idConce' selected>$nombreCon</option>";
                              }else{
                                echo "<option value='$idConce' disabled>$nombreCon</option>";
                              }
                            }//fin del while

                          ?>
                        </select>
                      </div>

                      <div class="col-sm-12 col-md-12 mb-3">
                        <label for="observMov" class="form-label">Observacion</label>
                        <input type="text" maxlength="180" id="observMov" name="observMov" 
                        placeholder="Ej: Dotacion Inicial cajero Pedro Calderon" class="form-control">
                      </div>

                        <!-- <div class="col-sm-12 col-md-4 offset-md-2">
                          <label for="montoMovAnterior" class="form-label">Cierre del dia anterior</label>
                          <input type="number" pattern="^\d*\.?\d*$" title="Ingresa un numero valido" id="montoMovAnterior" name="montoMovAnterior" class="form-control" readonly>
                        </div> -->

                        <div class="col-sm-12 col-md-4 offset-md-2 mb-3">
                          <label for="montoCierreEnt" class="form-label">Monto Cierre Anterior</label>
                          <input type="number" id="montoCierreEnt" name="montoCierreEnt" value="<?php echo $saldoCierre; ?>" 
                          class="form-control" readonly>
                        </div>

                        <div class="col-sm-12 col-md-4">
                          <label for="montoMov" class="form-label">Monto Inicio</label>
                          <input type="number" pattern="^\d*\.?\d*$" title="Ingresa un numero valido" id="montoMov" name="montoMov" class="form-control">
                        </div>
                      

                      


                    </form>
                  </div>
                </div>
                <div class="modal-footer">
                  <a href="../" class="btn btn-danger">Salir</a>
                  <button type="button" class="btn btn-primary" id="enviaApertura">Registrar</button>
                </div>
              </div>
            </div>
          </div>
        <?php 
      }else{
        //si existe por lo que no hacemos nada
      }
    }else{
      //ocurrio un error al consultar el dato
      //para este caso mostraremos un Swal, y lo redireccionaremos a las funciones de caja
      ?> 
      <script src="assets/js/swetAlert.js"></script>
        <script>
          Swal.fire({
            title: 'Ha ocurrido un error',
            text: 'Ocurrio un error al consultar la apertura del dia, reportar a soporte',
            icon: 'error'
          }).then(function(){
            //lo redireccionamos al apartado de cajas
            // window.location = '';
          })
        </script>
      <?php
      
    }

    //verificamos si ya existe el cierre del dia
    if(empty($_GET['fecha'])){
      $fecha = date('Y-m-d');
    }else{
      $fecha = $_GET['fecha'];
    }

    $existeCierre = existeCierre($fecha,$idUsuario,$idSucursal);
    $existeCierre = json_decode($existeCierre);
    if($existeCierre->status == "ok"){
      if($existeCierre->mensaje == "cierreExiste"){
        //ya existe el cierre
        $cierreClase = "display:none;";
        ?>
          <script src="assets/js/swetAlert.js"></script>
          <script>
            Swal.fire({
              title: 'Cierre de caja registrado',
              text: 'Si crees que es un error, consulta con el administrador',
              icon: 'warning',
            }).then(function(){
              window.location = "reportesCaja.php";
            })
          </script>
        <?php
      }else{
        //no existe el cierre
        $cierreClase = "";
      }
    }else{
      //error en la consulta del cierrew
    }

    
  ?>
    
    <div class="app-wrapper">
	    
	    <div class="app-content pt-3 p-md-3 p-lg-4" style="<?php echo $cierreClase; ?>">
		    <div class="container-xl">
          <div class="row">
            
            <div class="col-lg-7 col-md-7 col-sm-12">
              <div class="app-card app-card-chart h-100 shadow-sm">
                <div class="app-card-header p-3">
                  <div class="row justify-content-between align-items-center">

                    <div class="col-auto">
                      <h4 class="app-card-title"><?php echo $nombrEmpresa." - Sucursal ".$nombreSucursal; ?></h4>
                    </div><!--//col-->

                    <div class="col-auto">
                      <div class="card-header-action">
                        <!-- <a href="altaProducto.php">Registrar Producto</a> -->
                      </div><!--//card-header-actions-->
                    </div><!--//col-->

                  </div><!--//row-->
                </div><!--//app-card-header-->

                <div class="input-group col-sm-12 mb-3 mt-3 p-1">
                  <span class="input-group-text">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16">
                      <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/>
                    </svg>
                  </span>
                  <input type="text" name="buscarProducto" id="buscarProducto" class="form-control" placeholder="Buscar Producto">
                  
                </div>

                <hr class="my-4">

                <!-- Seccion para cobrar trabajos -->
                <h4 class="app-card-title">Servicios listo para cobro <span class="badge text-bg-secondary" id="numTrabCobro"></span></h4>
                <input type="text" id="filtroTrabajo" class="form-control form-control-sm mb-2" autocomplete="off" 
                placeholder="Buscar por folio, cliente, telefono o equipo">
                <div style="max-height:250px;overflow-y: scroll;">

                <table class="table table-striped">
                  <thead>
                    <tr>
                      <th scope="col" id="ordenaFolio" style="cursor:pointer;" title="Cambiar el orden">Folios <span id="flechaFolio">&#9650;</span></th>
                      <th scope="col">Cliente</th>
                      <th scope="col">Telefono</th>
                      <th scope="col">Dispositivo</th>
                      <th scope="col">Monto</th>
                    </tr>
                  </thead>
                  <tbody id="listaTrabCobro">
                    <?php 
                      //consultaremos los trabajos que estan listos para su cobro
                      //ordenados segun su folio
                      $sqlTrab = "SELECT a.idTrabajo,a.numTrabajo,a.tipoDispositivo,a.marca,a.modelo,a.costoFinal,a.anticipo,
                      b.nombreCliente,b.telefonoCliente FROM TRABAJOS a INNER JOIN CLIENTES b 
                      ON a.clienteID = b.idClientes WHERE a.empresaID = ? 
                      AND a.fechaTermino IS NOT NULL AND a.fechaCobro IS NULL AND a.estatusTrabajo = 'Finalizado' 
                      ORDER BY CAST(a.numTrabajo AS UNSIGNED) ASC";
                      try {
                        $stmtTrab = mysqli_prepare($conexion, $sqlTrab);
                        mysqli_stmt_bind_param($stmtTrab,"i",$idEmpresaSesion);
                        mysqli_stmt_execute($stmtTrab);
                        $queryTrab = mysqli_stmt_get_result($stmtTrab);
                        if(mysqli_num_rows($queryTrab) > 0){
                          while($fetchTrab = mysqli_fetch_assoc($queryTrab)){

                            $nombreCliente = $fetchTrab['nombreCliente'];
                            $folioTrabajo = $fetchTrab['numTrabajo'];
                            $folioTrabajo = str_pad($folioTrabajo, 3, '0', STR_PAD_LEFT);
                            $dispositivo = $fetchTrab['tipoDispositivo']." ".$fetchTrab['marca']." ".$fetchTrab['modelo'];
                            $monto = $fetchTrab['costoFinal'];
                            $anticipo = $fetchTrab['anticipo'];
                            $telCliente = $fetchTrab['telefonoCliente'];

                            $costoFinal = $monto - $anticipo;
                            $idTrabajo = $fetchTrab['idTrabajo'];

                            echo "<tr onclick='addTrabajo($idTrabajo)'>
                            <td>$folioTrabajo</td>
                            <td>$nombreCliente</td>
                            <td>$telCliente</td>
                            <td>$dispositivo</td>
                            <td>$$costoFinal</td>
                            </tr>";
                          }//fin del while
                        }else{
                          //sin trabajos disponibles de cobro
                          echo "<tr><td colspan='5' style='text-align:center'>Sin Trabajos Disponibles</td></tr>";
                        }
                      } catch (\Throwable $th) {
                        //error en la consulta de trabajos
                        echo "<tr><td colspan='4'>Error en la consulta a la BD</td></tr>";
                      }
                    ?>
                  </tbody>
                </table>
                </div>

                <hr class="my-4">

                <div class="d-none d-lg-block">
                <div class="row m-1" id="resultBusqueda" style="height: 500px; overflow-y:scroll;">

                  <!-- los productos se muestran al buscarlos -->

                  </div>
                </div><!--FIN CARD BLOCK-->
                

                
              </div><!--//app-card-->
            </div><!--//col 7-->

            <div class="col-lg-5 col-md-5 col-sm-12">
              <div class="app-card  h-100 shadow-sm">
                <div class="app-card-header p-3">
                  <div class="row justify-content-between align-items-center">

                    <div class="col-sm-12 text-center">
                      <h4 class="app-card-title"><?php echo $nombrEmpresa; ?></h4>
                    </div><!--//col-->

                  </div><!--//row-->
                </div><!--//app-card-header-->

                <div class="row">

                  <div class="col-sm-12 mb-2">
                    <div class="form-floating">
                      <select name="clienteVenta" id="clienteVenta" class="form-select">
                        <option value="" disabled>Seleccione...</option>
                        <option value="1" selected>Publico en General</option>
                      </select>
                      <label for="clienteVenta">Cliente</label>
                    </div>
                    <div class="position-relative mt-2">
                      <input type="text" id="buscarClienteCaja" class="form-control form-control-sm" autocomplete="off" 
                      placeholder="Buscar cliente por nombre o telefono">
                      <div class="list-group position-absolute w-100 shadow" id="resClienteCaja" 
                      style="z-index:20;max-height:250px;overflow-y:auto;"></div>
                    </div>
                  </div>
                  <input type="hidden" id="datotEmpresaCaja" value="<?php echo $idEmpresaSesion; ?>">

                </div><!--row-->
                  
                <?php 
                  //buscamos articulos y servicios agregados
                  $contenido = "";
                  $total = 0;
                  $nArti = 0;
                  try {
                    $carrito = contenidoCarrito($usuario);
                    $contenido = $carrito['contenido'];
                    $total = $carrito['total'];
                    $nArti = $carrito['totalArti'];
                  } catch (Throwable $th) {
                    //ocurrio un error en la base de datos
                    echo "Error ".$th;
                  }
                ?>
                <div class="row m-0">
                  <div class="col-sm-6">
                    <p>
                      <strong style="font-size:23px;">Carrito</strong>  
                      <span style="font-size:12px;" id="numArtiVenta">(<?php echo $nArti; ?> Articulos)</span>
                    </p>
                  </div>

                  <div class="col-sm-6 text-end align-middle mt-2">
                    <span class="badge text-bg-danger" onclick="sendToTras()">Vaciar Carrito</span>
                  </div>
                  
                </div>
                
                <div style="height:auto; max-height: 350px; min-height:350px; overflow-y:scroll;">
                  <div class="row m-0 p-1">
                    <table class="table table-striped">
                      <thead>
                        <tr>
                          <th scooe="col">Nombre</th>
                          <th scooe="col" class="text-center">Cantidad</th>
                          <th scooe="col">Total</th>
                          <th scooe="col" class="text-center">Borrar</th>
                        </tr>
                      </thead>
                      <tbody id="cantenidoProds">
                        <?php echo $contenido; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
                
                <div class="row">
                  <div class="d-flex align-middle">
                    <div class="p-2 flex-grow-1"></div>
                      <div class="p-2">
                        Descuento 
                        <span class="badge text-bg-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-percent text-light" viewBox="0 0 16 16">
                          <path d="M13.442 2.558a.625.625 0 0 1 0 .884l-10 10a.625.625 0 1 1-.884-.884l10-10a.625.625 0 0 1 .884 0M4.5 6a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3m0 1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5m7 6a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3m0 1a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5"/>
                        </svg>
                        </span>
                      </div>
                    <div class="p-2">
                      <input type="text" class="form-control" style="width:95px;" id="descuentoVenta" onchange="calculaDescuento()">
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="d-flex align-middle">
                    <div class="p-2 flex-grow-1"></div>
                    <div class="p-2">
                      Iva
                      <span class="badge text-bg-info">
                        16%
                      </span>
                    </div>
                    <div class="p-2">
                      <input type="text" class="form-control" style="width:80px;" id="ivaVenta">  
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="container">
                    
                    <div class="col-md-12 bg-success align-middle text-center pt-3" style="height:70px;" data-bs-toggle="modal" data-bs-target="#cobroCaja">
                      <span class="text-white fs-5 fw-bold" id="totalVentaProds" >Pagar $<?php echo number_format($total,2); ?></span>
                    </div>
                    
                  </div>
                </div>

                

                

                

                
              </div><!--//app-card-->
            </div><!--//col 5-->

          </div><!--row-->

          <input type="hidden" id="totalCobroVenta" value="<?php echo $total; ?>">
          <!-- Modal -->
          <div class="modal fade" id="cobroCaja" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
              <div class="modal-content">
                <div class="modal-header">
                  <h1 class="modal-title fs-5" id="staticBackdropLabel">Cobro</h1>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="row">
                    <h5 class="text-center">Total a pagar</h5>
                    <h3 class="text-center" id="totalVentanaCobro"><strong>$<?php echo number_format($total,2); ?></strong></h3>
                    <span class="text-center">Indique el medoto de pago y la cantidad recibida</span> <br>
                  </div>

                  <div class="row">
                    <div class="col-md-6 offset-md-3 mb-5">
                      <label for="vendedor" class="form-label">Seleccione Vendedor</label>
                      <select name="vendedor" id="vendedor" class="form-select" style="background-color:#c8e6c9;">
                        <option value="" selected>Vendedor...</option>
                        <?php 
                          $sqlUsVenta = "SELECT * FROM USUARIOS WHERE empresaID = '$idEmpresaSesion'
                          AND statusUsuario = '1' ORDER BY nombreUsuario ASC";
                          try {
                            $queryUsVen = mysqli_query($conexion, $sqlUsVenta);
                            
                            if(mysqli_num_rows($queryUsVen) == 1){
                              //solo cuenta con un usuario, lo marcamos por default
                              while($fetchUsVen = mysqli_fetch_assoc($queryUsVen)){
                                $nombreVen = $fetchUsVen['nombreUsuario']." ".$fetchUsVen['apPaternoUsuario']." ".$fetchUsVen['apMaternoUsuario'];
                                $idVen = $fetchUsVen['idUsuario'];

                                echo "<option value='$idVen' selected>$nombreVen</option>";
                              }//fin del while
                            }else{
                              //mostramos todos los usuarios, no importa si son vendedores
                              while($fetchUsVen = mysqli_fetch_assoc($queryUsVen)){
                                $nombreVen = $fetchUsVen['nombreUsuario']." ".$fetchUsVen['apPaternoUsuario']." ".$fetchUsVen['apMaternoUsuario'];
                                $idVen = $fetchUsVen['idUsuario'];

                                echo "<option value='$idVen'>$nombreVen</option>";
                              }//fin del while
                            }
                            
                          } catch (\Throwable $th) {
                            echo "<option value='nan' selected>Error</option>";
                          }
                        ?>
                      </select>
                    </div>
                  </div>

                  <div class="row text-center">
                    <div class="col-md-3">
                      <img src="../assets/images/dinero.png" alt="Pago en Efectivo" width="90" id="imgpagoEfectivo"><br>
                      <br>
                      Efectivo
                      <input type="text" class="form-control p-1 text-center" placeholder="$" id="pagoEfectivo" onfocus="metodoPago(this.id)" onkeyup="calculaCambio()">
                    </div>
                    <div class="col-md-3">
                      <img src="../assets/images/tarjeta-de-credito.png" alt="Pago Con Tarjeta" width="90" id="imgpagoTarjeta"><br>
                      <br>
                      Tarjeta
                      <input type="text" class="form-control text-center" placeholder="$" id="pagoTarjeta" onfocus="metodoPago(this.id)">
                    </div>
                    <div class="col-md-3">
                      <img src="../assets/images/pago-movil.png" alt="pago En Transferencia" width="90" id="imgpagoTransferencia"><br>
                      <br>
                      Transferencia
                      <input type="text" class="form-control text-center" placeholder="$" id="pagoTransferencia" onfocus="metodoPago(this.id)">
                    </div>
                    <div class="col-md-3">
                      <img src="../assets/images/credito.png" alt="Pago Con Credito" width="90" id="imgpagoCredito"><br>
                      <br>
                      Credito
                      <input type="text" class="form-control text-center" placeholder="$" id="pagoCredito" onfocus="metodoPago(this.id)" disabled>
                    </div>
                  </div>

                  <div class="row mt-3">
                    <h5 class="text-center text-success fw-bold mt-3" id="cambioLabel">Cambio $0.00</h5>
                  </div>
                  
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                  <button type="button" class="btn btn-primary" id="btnCobroVenta">Cobrar</button>
                </div>
              </div>
            </div>
          </div>


        </div><!--container-xl-->
      </div><!--app-content-->

      <hr class="my-4">
	    <?php 
        include("includes/footer.php");
      ?>
    </div><!--//app-wrapper-->    					

 
    <!-- Javascript -->          
    <script src="assets/plugins/popper.min.js"></script>
    <script src="assets/plugins/bootstrap/js/bootstrap.min.js"></script>


    
    <!-- Page Specific JS -->
    <script src="assets/js/app.js"></script> 
    <script src="assets/js/swetAlert.js"></script>
    <script src="assets/js/caja.js?v=3"></script>
    <script src="assets/js/validaDispositivo.js"></script>

</body>
</html> 

