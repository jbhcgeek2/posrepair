<!DOCTYPE html>
<html lang="en"> 
<?php


 	include("includes/head.php");
?>

<body class="app">   	
  <?php
    include("includes/header.php");
    include("includes/empresas.php");
    include("includes/conexion.php");
    include("includes/ventas.php");
    include("includes/cliente.php");
   
    
  ?>
    
    <div class="app-wrapper">
	    
	    <div class="app-content pt-3 p-md-3 p-lg-4">
		    <div class="container-xl">
			    
			    <h1 class="app-page-title">Listado de trabajos</h1>
			    
			    
			        <div class="col-12 col-lg-12">
				        <div class="app-card app-card-chart h-100 shadow-sm">
					        <div class="app-card-header p-3">
						        <div class="row justify-content-between align-items-center">

							        <div class="col-auto">
						            <h4 class="app-card-title"></h4>
							        </div><!--//col-->

							        <div class="col-auto">
								        <div class="card-header-action">
									        <a href="altaTrabajo.php">Registrar Trabajo</a>
								        </div><!--//card-header-actions-->
							        </div><!--//col-->

						        </div><!--//row-->
					        </div><!--//app-card-header-->


                  <div class="px-4 mt-3">
                    <form class="row" id="filtrosTrabajos">
                      <div class="col-6 col-md-2 mb-3">
                        <label for="folioTrabajo" class="form-label">Folio</label>
                        <input type="text" inputmode="numeric" id="folioTrabajo" name="folioTrabajo" class="form-control" autocomplete="off">
                      </div>
                      <div class="col-6 col-md-3 mb-3">
                        <label for="buscarEstatus" class="form-label">Estatus</label>
                        <select name="estatusTrabajo" id="buscarEstatus" class="form-select">
                          <option value="pendientes" selected>En Proceso y En Espera</option>
                          <option value="">Todos</option>
                          <option value="Activo">Activo</option>
                          <option value="En Proceso">En Proceso</option>
                          <option value="En Espera">En Espera</option>
                          <option value="Finalizado">Finalizado</option>
                          <option value="porCobrar">Finalizado sin cobrar</option>
                          <option value="Cancelado">Cancelado</option>
                        </select>
                      </div>
                      <div class="col-sm-12 col-md-4 mb-3">
                        <label for="clienteNombre" class="form-label">Cliente, telefono o equipo</label>
                        <input type="text" id="clienteNombre" name="clienteTrabajoBus" class="form-control" autocomplete="off">
                      </div>
                      <div class="col-sm-12 col-md-3 mb-3">
                        <label for="sucursalTrabajo" class="form-label">Sucursal</label>
                        <select name="sucursalTrabajo" id="sucursalTrabajo" class="form-select">
                          <option value="" selected>Todas</option>
                          <?php 
                            $sqlSuc = "SELECT idSucursal,nombreSuc FROM SUCURSALES WHERE empresaSucID = ? ORDER BY nombreSuc ASC";
                            $querySuc = mysqli_prepare($conexion, $sqlSuc);
                            mysqli_stmt_bind_param($querySuc,"i",$idEmpresaSesion);
                            mysqli_stmt_execute($querySuc);
                            $resultSuc = mysqli_stmt_get_result($querySuc);
                            while($fetchSuc = mysqli_fetch_assoc($resultSuc)){
                              $idSuc = $fetchSuc['idSucursal'];
                              $nombreSuc = $fetchSuc['nombreSuc'];
                              echo "<option value='$idSuc'>$nombreSuc</option>";
                            }//fin del while
                          ?>
                        </select>
                      </div>
                      <div class="col-sm-12 col-md-3 mb-3">
                        <label for="tipoFecha" class="form-label">Buscar por fecha de</label>
                        <select name="tipoFecha" id="tipoFecha" class="form-select">
                          <option value="registro" selected>Registro</option>
                          <option value="entrega">Entrega</option>
                          <option value="termino">Termino</option>
                          <option value="cobro">Cobro</option>
                        </select>
                      </div>
                      <div class="col-6 col-md-3 mb-3">
                        <label for="fechaIniTra" class="form-label">Desde</label>
                        <input type="date" id="fechaIniTra" name="fechaIniTra" class="form-control">
                      </div>
                      <div class="col-6 col-md-3 mb-3">
                        <label for="fechaFinTra" class="form-label">Hasta</label>
                        <input type="date" id="fechaFinTra" name="fechaFinTra" class="form-control">
                      </div>
                      <div class="col-sm-12 col-md-3 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">Buscar</button>
                        <button type="button" class="btn btn-secondary" id="limpiarFiltros">Limpiar</button>
                      </div>
                    </form>
                  </div>

					        <div class="app-card-body p-3 p-lg-4" id="contenidoSucur">
                    <p class="text-muted mb-2" id="resumenTrabajos"></p>
                    <div class="table-responsive">
                    <table class="table table-striped">
                      <thead>
                        <tr>
                          <th>Folio</th>
                          <th>Cliente</th>
                          <th>Telefono</th>
                          <th>Equipo</th>
                          <th>Tipo de Trabajo</th>
                          <th>Sucursal</th>
                          <th>Registro</th>
                          <th>Entrega</th>
                          <th>Estatus</th>
                          <th>Ver</th>
                        </tr>
                      </thead>
                      <tbody id="resBusqueda">
                        <tr><td colspan="10" class="text-center">Cargando...</td></tr>
                      </tbody>
                    </table>
                    </div>
                    <nav aria-label="Paginas de trabajos">
                      <ul class="pagination justify-content-center flex-wrap" id="paginador"></ul>
                    </nav>
					        </div><!--//app-card-body-->
				        </div><!--//app-card-->
			        </div><!--//col-->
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
    <script src="assets/js/verTrabajos.js?v=2"></script>
    <script src="assets/js/validaDispositivo.js"></script>
    
</body>
</html> 

