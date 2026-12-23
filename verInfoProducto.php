<!DOCTYPE html>
<html lang="en"> 
<?php
session_start();


 	include("includes/head.php");
?>

<body class="app">   	
  <?php
    include("includes/header.php");
    include("includes/empresas.php");
    include("includes/articulos.php");
    include("includes/conexion.php");

    //validamos la existencia del productoId
    if(!empty($_GET['infoProd'])){
      $idProd = $_GET['infoProd'];
      //tenemos que corroborar que el producto sea de la empresa
      $datosProd = json_decode(getInfoproducto($idEmpresaSesion,$idProd));
      // if($datosProd->status == "ok")
      // print_r($datosProd);

      // $codigoBarras = genCodigo($idEmpresaSesion);
      // $codigoBarras = json_decode($codigoBarras);

      // if($codigoBarras->status == "ok"){
      //   $codigoBar = $codigoBarras->data;
      // }else{
      //   $codigoBar = $codigoBarras->mensaje;
      // }

      // $rutaBarcode = php-barcode-master/barcode.php?text='.$codigoBar.'&codetype=codebar&orientation=horizontal
      $sqlVal1 = "SELECT * FROM ARTICULOS WHERE empresaID = '$idEmpresaSesion' AND idArticulo = '$idProd'";
      $queryVal1 = mysqli_query($conexion, $sqlVal1);
      while($fetchVal1 = mysqli_fetch_assoc($queryVal1)){
        //verificamos las sucursales para ver que existan
        $sqlVal3 = "SELECT * FROM SUCURSALES WHERE empresaSucID = '$idEmpresaSesion' AND
        estatusSuc = '1'";
        $queryVal3 = mysqli_query($conexion, $sqlVal3);
        while($fetchVal3 = mysqli_fetch_assoc($queryVal3)){
          $idSuc = $fetchVal3['idSucursal'];
          $idArticulo = $fetchVal1['idArticulo'];
          $sqlVal2 = "SELECT * FROM ARTICULOSUCURSAL WHERE articuloID = '$idArticulo' and sucursalID = '$idSuc'";
          $queryVal2 = mysqli_query($conexion, $sqlVal2);
          if(mysqli_num_rows($queryVal2) == 0){
            //el articulo no existe, por lo que lo tenemos que insertar
            $sqlInsert = "INSERT INTO ARTICULOSUCURSAL (articuloID,sucursalID,existenciaSucursal) 
            VALUES ('$idArticulo','$idSuc','0')";
            try {
              $queryInsert = mysqli_query($conexion, $sqlInsert);
              // echo "Articulo Insertado";
            } catch (\Throwable $th) {
              // echo "error: ".$th;
            }
          }
        }//fin del while val 3

        
      }//fin del while
      
      
      
      if($datosProd->status == "ok"){
        $error = "no";
        // $datos = json_decode($datosProd->data);
        // echo count($datosProd->data);
        // print_r($datosProd);
        $codigoBar = $datosProd->data->codigoProducto;
        $imagenCodigo = '<img src="../php-barcode-master/barcode.php?text='.$codigoBar.'&codetype=code128a&orientation=horizontal&size=40&print=true">';

      }else{
        //ocurrio un error al consultar la informacion
        $error = "si";
        
        
      }

    }else{
      //si no se detecta nada de valores, lo mandamos a volar
      $error = "si";
    }
    
  ?>
    
    <div class="app-wrapper">
	    
	    <div class="app-content pt-3 p-md-3 p-lg-4">
		    <div class="container-xl">
			    
			    <!-- <h1 class="app-page-title">Productos</h1> -->
			    
			    
			        <div class="col-12 col-lg-12">
				        <div class="app-card app-card-chart h-100 shadow-sm">
					        <div class="app-card-header p-3">
						        <div class="row justify-content-between align-items-center">

							        <div class="col-auto">
						            <h4 class="app-card-title">Informacion del Producto</h4>
							        </div><!--//col-->

                      
							        <div class="col-auto">
								        <div class="card-header-action">
                          <?php 
                            if($datosProd->data->esChip == 1){
                              $sucursalesChip = verSucursales($usuario,'');
                              $sucursalesChip = json_decode($sucursalesChip);
                              $comboSucChip = "";
                              if($sucursalesChip->estatus ==  "ok"){
                                //print_r($sucursales->dato);
                                for($x = 0; $x  < count($sucursalesChip->dato); $x++){
                                  $nombreSucursalChip = $sucursalesChip->dato[$x]->nombreSuc;
                                  $idSucChip = $sucursalesChip->dato[$x]->idSucursal;
                                  $comboSucChip .= "<option value='$idSucChip'>$nombreSucursalChip</option>";
                                }
                              }
                              //si es chip
                              echo '<a href="#!" class="btn btn-success me-3" data-bs-toggle="modal" 
                              data-bs-target="#modalNuevoChip">
                                Registrar Chip
                              </a>
                              
                              <div class="modal fade" id="modalNuevoChip" tabindex="-1" 
                              aria-labelledby="modalNuevoChipLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
                                <div class="modal-dialog modal-lg">
                                  <div class="modal-content">
                                    <div class="modal-header">
                                      <h1 class="modal-title fs-5" id="modalNuevoChipLabel">
                                        Registrar Chips
                                      </h1>
                                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="close"></button>
                                    </div>
                                    <div class="modal-body">

                                      <div class="row">
                                        <div class="col-sm-12 col-md-4 mb-3">
                                          <label for="sucChip" class="form-label">Sucursal Destino</label>
                                          <select id="sucChip" class="form-select">
                                            <option value="" selected>Selecione...</option>
                                            '.$comboSucChip.'
                                          </select>
                                        </div>
                                        <div class="col-sm-12 col-md-8 mb-3">
                                          <label for="codigoChip" class="form-label">Codigo</label>
                                          <input type="text" id="codigoChip" class="form-control" onchange="insertaChip()">
                                        </div>

                                        <div class="col-sm-12 col-md-6 offset-md-3" id="resChips" style="text-align:center;height:200px;overflow-y:scroll;"></div>
                                      </div><!--fin row modal-body-->

                                    </div><!--Fin modal body-->
                                    <div class="modal-footer">
                                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                      <button type="button" class="btn btn-primary" id="btnTerminaChip">Terminar Proceso</button>
                                    </div><!--Fin Modal Footer-->
                                  </div>
                                </div>
                              </div>
                              ';
                            }else{
                              //no mostramos nada
                            }
                          ?>

									        <a href="verProductos.php">Ver Productos</a>
								        </div><!--//card-header-actions-->
							        </div><!--//col-->

						        </div><!--//row-->
					        </div><!--//app-card-header-->

                  
					        <div class="app-card-body p-3 p-lg-4" id="contenidoForm">
      
                    <form id="dataProducto">
                      <div class="row">

                      <div class="col-sm-12 col-md-3 mb-3 text-center">
                        <?php 
                          ///mostramos la imagen del producto, tartaremos que esta imagen 
                          //este en formato cuadrado 1:1 
                          if(empty($datosProd->data->imgArticulo)){
                            echo "<img src='../assets/images/no-image-available.jpeg' class='imagenProducto'>";
                          }else{
                            echo "<img src='".$datosProd->data->imgArticulo."' class='imagenProducto'>";
                          }

                          echo "<br>
                          <div class=' mt-3'>
                            $imagenCodigo
                          </div>";
                          
                          // echo $imagenCodigo;
                        ?>
                      </div>

                      <div class="col-sm-12 col-md-9  mb-3">

                        <input type="hidden" name="dataProd" id="dataProd" value="<?php echo $datosProd->data->idArticulo; ?>">
                        <input type="hidden" name="imgProd" id="imgProd" value ="<?php echo $datosProd->data->imgArticulo; ?>">

                        <div class="row g-4 mb-3">
                          <div class="col-sm-12 mb-3">
                            <label for="nombreArticulo" class="form-label">Nombre Producto</label>
                            <input type="text" class="form-control required" required placeholder="Nombre Articulo" 
                            name="nombreArticulo" id="nombreArticulo" value="<?php echo $datosProd->data->nombreArticulo; ?>">
                            <div class="invalid-feedback">Ingrese un nombre</div>
                          </div>
                          

                          <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                            <label for="precioMenudeo" class="form-label">Precio de Menudeo</label>
                            <input type="number" class="form-control required" name="precioMenudeo" id="precioMenudeo"
                            value="<?php echo $datosProd->data->precioUnitario; ?>">
                          </div>
                          <div class=" col-sm-12 col-md-4 col-lg-3 mb-3">
                            <label for="precioMayoreo" class="form-label">Precio de Mayoreo</label>
                            <input type="number" class="form-control required" name="precioMayoreo" id="precioMayoreo" 
                            value="<?php echo $datosProd->data->precioMayoreo; ?>">
                          </div>
                          <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                            <label for="mayoreoDesde" class="form-label">Mayoreo Desde</label>
                            <input type="number" class="form-control required" name="mayoreoDesde" id="mayoreoDesde" 
                            value="<?php echo $datosProd->data->mayoreoDesde; ?>">
                          </div>
                          <div class="col-sm-12 col-md-6 col-lg-3 mb-3">
                            <label for="estatus" class="form-label">Estatus</label>
                            <select name="estatus" id="estatus" class="form-select required">
                              <option value="" selected disabled>Seleccione...</option>
                              <?php 
                                if($datosProd->data->estatusArticulo == 1){
                                  echo '<option value="1" selected>Activo</option><option value="NA">Inactivo</option>';
                                }else{
                                  echo '<option value="1">Activo</option><option value="NA" selected>Inactivo</option>';
                                  
                                }
                              ?>
                              
                              <!-- <option value="NA">Inactivo</option> -->
                            </select>
                          </div>

                          

                          <div class="col-sm-12 col-md-6 col-lg-4 mb-3">
                            <label for="categoria" class="form-label">Categoria</label>
                            <select name="categoria" id="categoria" class="form-select form-control required">
                              <option value="" selected disabled>Seleccione...</option>
                              <?php 
                                $sqlCat = "SELECT * FROM CATEGORIA WHERE empresaID = '$idEmpresaSesion' AND estatusCategoria = '1'";
                                try {
                                  $queryCat = mysqli_query($conexion, $sqlCat);
                                  $numCats = mysqli_num_rows($queryCat);
                                  while($fetchCat = mysqli_fetch_assoc($queryCat)){
                                    $nombreCat = $fetchCat['nombreCategoria'];
                                    $idCat = $fetchCat['idCategoria'];
                                    $idCatAtual = $datosProd->data->categoriaID;
                                    if($idCat == $idCatAtual){
                                      echo "<option value='$idCatAtual' selected>$nombreCat</option>";
                                    }else{
                                      echo "<option value='$idCat'>$nombreCat</option>";
                                    }
                                  }//fin del while
                                } catch (\Throwable $th) {
                                  echo "<option value='' selected disabled>Error de BD</option>";
                                }
                              ?>
                            </select>
                          </div>
                          <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                            <label for="codigo" class="form-label">Codigo</label>
                            <input type="text" class="form-control" id="codigoProducto" 
                            name="codigoProducto" value="<?php echo $datosProd->data->codigoProducto; ?>">
                          </div>

                          <div class="col-sm-12 col-md-6 mb-3">
                            <label for="proveedor" class="form-label">Proveedor</label>
                            <select name="proveedor" id="proveedor" class="form-select form-control required">
                              <?php 
                                //consultamos los proveedores de la empresa
                                $sqlProv = "SELECT * FROM PROVEEDORES WHERE provEmpresaID = '$idEmpresaSesion' 
                                AND estatusProveedor = '1'";
                                try {
                                  $queryProv = mysqli_query($conexion, $sqlProv);
                                  while($fetchProv = mysqli_fetch_assoc($queryProv)){
                                    $nombreProv = $fetchProv['nombreProveedor'];
                                    $idProv = $fetchProv['idProveedor'];

                                    if($idProv == $datosProd->data->proveedorID){
                                      echo "<option value='$idProv' selected>$nombreProv</option>";
                                    }else{
                                      echo "<option value='$idProv'>$nombreProv</option>";
                                    }

                                    
                                  }//fin del while
                                } catch (\Throwable $th) {
                                  
                                }
                              ?>
                            </select>
                          </div>

                        </div>

                        

                        <div class="col-sm-12 col-md-12 col-lg-4 mb-3">
                          <label for="descripcion" class="form-label">Descripcion</label>
                          <input type="text" class="form-control required" name="descripcion" id="descripcion" 
                          value="<?php echo $datosProd->data->descripcionArticulo; ?>">
                        </div>
                      </div>

                      <div class="input-group mb-3">
                        <input type="file" class="form-control" id="imagenProducto" name="imagenProducto" placeholder="Imagen del articulo">
                        <label class="input-group-text" for="imagenProducto">Actualizar Imagen</label>
                      </div>

                      <?php 
                        if($rolUsuario == "Administrador"){
                          ?>
                          <div class="row">
                            <div class="col-sm-12" style="text-align:center;">
                              <a href="#!" type="button" class="btn btn-primary w-25" id="btnUpdateProd">Actualizar</a>
                            </div>
                          </div>
                          <?php
                        }

                        // validaremos si el producto es chip para ver los chips existentes
                        if($datosProd->data->esChip == 1){
                          //si es chip

                        }else{
                          //no mostramos nada
                        }
                      ?>
                      

                        
                        <hr class="my-4">

                        <p class="text-center">Para modificar las cantidades de productos tendra que indicar una salida o entrada desde el menu lateral</p>

                        <?php 
                          //auxiliar para validar las categorias e indicarle que tiene que
                          //registrar categorias antes de continuar
                          if($numCats == 0){
                            echo "<input type='hidden' id='contentCats' value='noContiene'>";
                          }else{
                            echo "<input type='hidden' id='contentCats' value='siContiene'>";
                          }


                          //consultamos las sucursales
                          
                          $sucursales = verSucursales($usuario,'');
                          $sucursales = json_decode($sucursales);
                          if($sucursales->estatus ==  "ok"){
                            //print_r($sucursales->dato);
                            for($x = 0; $x  < count($sucursales->dato); $x++){
                              $nombreSucursal = $sucursales->dato[$x]->nombreSuc;
                              $idSuc = $sucursales->dato[$x]->idSucursal;
                              $cantidadSuc = getArtiSucursal($idSuc,$idProd);
                              $cantidadSuc = json_decode($cantidadSuc);
                              $cantidad = $cantidadSuc->data; 
                              if($rolUsuario == "Administrador"){
                                $cambioCant = "onchange='updateDirectCant(this.id)'";
                              }else{
                                $cambioCant = "";
                              }
                              echo "<div class='row'>
                                <div class='col-sm-12 col-md-8 col-lg-4 mb-3'>
                                  <label for='nombreSuc$idSuc' class='form-label'>Nombre Sucursal</label>
                                  <input type='text' class='form-control' name='nombreSuc$idSuc' id='nombreSuc$idSuc' value='$nombreSucursal' readonly>
                                </div>
                                <div class='col-sm-12 col-md-4 col-lg-3 mb-3'>
                                  <label for='cantidadSuc$idSuc' class='form-label'>Existencia en Sucursal</label>
                                  <input type='number' class='form-control' name='cantidadSuc$idSuc' id='cantidadSuc$idSuc' value='$cantidad' $cambioCant>
                                </div>
                              </div>";

                            }//fin del for
                          }else{
                            //error al consultar las sucursales
                          }

                          //si el producto es chip generamos una tabla de contenido 
                          if($datosProd->data->esChip == 1){
                            ?>
                            <hr class="my-4">
                            <h1 class="fs-5 text-center">Listado de Chips en Existencia</h1>
                            
                            <div class="row" style="height:250px; overflow-y:scroll;">
                              <table class="table table-stripe ">
                                <thead>
                                  <tr>
                                    <th>Codigo Chip</th>
                                    <th>Sucursal</th>
                                    <th>Fecha Alta</th>
                                    <th>Usuario Registro</th>
                                    <th>Eliminar</th>
                                  </tr>
                                </thead>
                                <tbody>
                                  <?php 
                                    //consultamos los chis en existencia
                                    $sqlChip = "SELECT * FROM DETALLECHIP a INNER JOIN SUCURSALES b ON a.sucursalID = b.idSucursal 
                                    WHERE a.empresaID = '$idEmpresaSesion' AND a.productoID = '$idProd' AND 
                                    a.estatusChip = 'Activo' ORDER BY a.sucursalID ASC";
                                    try {
                                      $queryChip = mysqli_query($conexion, $sqlChip);
                                      while($fetchChip = mysqli_fetch_assoc($queryChip)){
                                        $codChip = $fetchChip['codigoChip'];
                                        $sucChip = $fetchChip['nombreSuc'];
                                        $fechaChip = $fetchChip['fechaEntrada'];
                                        $usuarioChip = $fetchChip['usuarioRegistra'];
                                        $idChip = $fetchChip['idChip'];
                                        $cadena = $fetchChip['productoID']."|".$fetchChip['sucursalID']."|".$idChip;
                                        echo "<tr>
                                          <td>$codChip</td>
                                          <td>$sucChip</td>
                                          <td>$fechaChip</td>
                                          <td>$usuarioChip</td>
                                          <td>
                                            <a href='#!' class='text-danger' id='$cadena' onclick='delChip(this.id)'>
                                              <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-trash-fill' viewBox='0 0 16 16'>
                                                <path d='M2.5 1a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1H3v9a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V4h.5a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H10a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1zm3 4a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 .5-.5M8 5a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7A.5.5 0 0 1 8 5m3 .5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 1 0'/>
                                              </svg>
                                            </a>
                                          </td>
                                        </tr>";
                                      }//fin del while
                                    } catch (\Throwable $th) {
                                      echo "<tr><td colspan='4'>Error de base de datos</td></tr>";
                                    }
                                  ?>
                                </tbody>
                              </table>
                            </div>
                            
                            <?php
                          }
                        ?>

                      </div>
                      
                    </form>

					        </div><!--//app-card-body-->
				        </div><!--//app-card-->
			        </div><!--//col-->
          <hr class="my-4">

          <?php 
            if($error == "no"){
              //seccion del historial de ventas del articulo
              ?>
              <div class="col-12 col-lg-12">
                <div class="app-card app-card-chart shadow-sm">
                  <div class="app-card-header p-3">
                    <h4 class="app-card-title">Historial de Ventas</h4>
                  </div><!--//app-card-header-->

                  <div class="app-card-body p-3 p-lg-4">
                    <div class="row align-items-end">
                      <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                        <label for="histFechaIni" class="form-label">Fecha Inicio</label>
                        <input type="date" id="histFechaIni" class="form-control">
                      </div>
                      <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                        <label for="histFechaFin" class="form-label">Fecha Fin</label>
                        <input type="date" id="histFechaFin" class="form-control">
                      </div>
                      <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                        <a href="#!" class="btn btn-primary" id="btnHistVentas">Buscar</a>
                      </div>
                    </div>

                    <p id="histTotales" class="fw-bold"></p>

                    <div class="table-responsive" style="max-height:450px; overflow-y:auto;">
                      <table class="table table-striped">
                        <thead>
                          <tr>
                            <th>Fecha</th>
                            <th>Ticket</th>
                            <th>Sucursal</th>
                            <th>Vendedor</th>
                            <th>Pago</th>
                            <th>Cantidad</th>
                            <th>Precio</th>
                            <th>Subtotal</th>
                            <th></th>
                          </tr>
                        </thead>
                        <tbody id="histVentasBody"></tbody>
                      </table>
                    </div>

                    <div class="text-center mt-3">
                      <a href="#!" class="btn btn-secondary d-none" id="btnHistMas">Ver mas ventas</a>
                    </div>
                  </div><!--//app-card-body-->
                </div><!--//app-card-->
              </div><!--//col-->
              <hr class="my-4">
              <?php
            }
          ?>
        


			    
	    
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
    <script src="assets/js/updateProducto.js"></script>
    <?php 
      if($error == "no"){
        echo '<script src="assets/js/historialVentasArti.js"></script>';
      }
    ?>
    <script src="assets/js/validaDispositivo.js"></script>

    <?php
    if($error == "si"){
      ?>
      <script>
        Swal.fire(
          'Ha ocurrido un error',
          'No fue posible consultar la informacion del producto.',
          'error'
        ).then(function(){
          window.location = "verProductos.php";
        })
      </script>
      <?php
    }
    ?>

</body>
</html> 

