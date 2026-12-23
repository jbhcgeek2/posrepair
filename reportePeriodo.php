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

    //reportes disponibles, su informacion se genera en includes/reportesPeriodo.php
    $reportes = [
      "ingresos"=>["Comprobante de Ingresos","Genera un comprobante en PDF con los ingresos del periodo indicado."],
      "resumen"=>["Resumen de Ventas","Ventas del periodo por forma de pago, sucursal, vendedor, dia, hora y categoria."],
      "articulos"=>["Articulos Vendidos","Piezas vendidas e importe cobrado de cada articulo."],
      "porCobrar"=>["Reparaciones por Cobrar","Reparaciones terminadas que aun no se cobran."],
      "canceladas"=>["Ventas Canceladas","Ventas canceladas, quien las cancelo y el motivo."]
    ];
    $tipo = $_GET['tipo'] ?? "resumen";
    if(!isset($reportes[$tipo]) || ($tipo == "ingresos" && $rolUsuario != "Administrador")){
      $tipo = "resumen";
    }
    $esAdmin = $rolUsuario == "Administrador";

    //las reparaciones por cobrar se muestran desde el inicio del año, los demas desde el inicio del mes
    $fechaIni = $tipo == "porCobrar" ? date('Y-01-01') : date('Y-m-01');
    $fechaFin = date('Y-m-d');
  ?>
    
  <div class="app-wrapper">
    <div class="app-content pt-3 p-md-3 p-lg-4">
      <div class="container-xl">
        <h1 class="app-page-title"><?php echo $reportes[$tipo][0]; ?></h1>

        <div class="col-12 col-lg-12">
          <div class="app-card app-card-chart h-100 shadow-sm">
            <div class="app-card-header p-3">
              <div class="row justify-content-between align-items-center">
                <div class="col-auto">
                  <p class="mb-0"><?php echo $reportes[$tipo][1]; ?></p>
                </div><!--//col-->
                <div class="col-auto">
                  <div class="card-header-action">
                    <a href="reportesCaja.php">Ver Reportes</a>
                  </div><!--//card-header-actions-->
                </div><!--//col-->
              </div><!--//row-->
            </div><!--//app-card-header-->

            <div class="app-card-body p-3 p-lg-4">
              <form class="row" id="filtrosReporte" method="POST" action="pdfReporte.php" target="_blank">
                <input type="hidden" name="tipoReporte" id="tipoReporte" value="<?php echo $tipo; ?>">
                <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                  <label for="periodo" class="form-label">Periodo</label>
                  <select id="periodo" class="form-select">
                    <option value="">Personalizado</option>
                    <option value="hoy">Hoy</option>
                    <option value="ayer">Ayer</option>
                    <option value="mes">Este mes</option>
                    <option value="mesAnterior">Mes anterior</option>
                    <option value="tresMeses">Ultimos 3 meses completos</option>
                    <option value="anio">Este año</option>
                    <option value="anioAnterior">Año anterior</option>
                  </select>
                </div>
                <div class="col-6 col-md-4 col-lg-3 mb-3">
                  <label for="fechaIni" class="form-label">Desde</label>
                  <input type="date" id="fechaIni" name="fechaIni" class="form-control" value="<?php echo $fechaIni; ?>" required>
                </div>
                <div class="col-6 col-md-4 col-lg-3 mb-3">
                  <label for="fechaFin" class="form-label">Hasta</label>
                  <input type="date" id="fechaFin" name="fechaFin" class="form-control" value="<?php echo $fechaFin; ?>" required>
                </div>

                <?php if($esAdmin && $tipo != "canceladas"){ ?>
                <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                  <label for="sucursal" class="form-label">Sucursal</label>
                  <select name="sucursal" id="sucursal" class="form-select">
                    <option value="">Todas</option>
                    <?php 
                      $sqlSuc = "SELECT idSucursal,nombreSuc FROM SUCURSALES WHERE empresaSucID = ? ORDER BY nombreSuc ASC";
                      $querySuc = mysqli_prepare($conexion, $sqlSuc);
                      mysqli_stmt_bind_param($querySuc,"i",$idEmpresaSesion);
                      mysqli_stmt_execute($querySuc);
                      $resultSuc = mysqli_stmt_get_result($querySuc);
                      while($fetchSuc = mysqli_fetch_assoc($resultSuc)){
                        echo "<option value='".$fetchSuc['idSucursal']."'>".$fetchSuc['nombreSuc']."</option>";
                      }//fin del while
                    ?>
                  </select>
                </div>
                <?php } ?>

                <?php if($rolUsuario == "Administrador" || $rolUsuario == "Encargado"){ 
                  if($tipo == "resumen" || $tipo == "articulos" || $tipo == "canceladas"){ ?>
                <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                  <label for="usuario" class="form-label">Usuario</label>
                  <select name="usuario" id="usuario" class="form-select">
                    <option value="">Todos</option>
                    <?php 
                      $sqlU = "SELECT idUsuario,userName FROM USUARIOS WHERE empresaID = ? ORDER BY userName ASC";
                      $queryU = mysqli_prepare($conexion, $sqlU);
                      mysqli_stmt_bind_param($queryU,"i",$idEmpresaSesion);
                      mysqli_stmt_execute($queryU);
                      $resultU = mysqli_stmt_get_result($queryU);
                      while($fetchU = mysqli_fetch_assoc($resultU)){
                        echo "<option value='".$fetchU['idUsuario']."'>".$fetchU['userName']."</option>";
                      }//fin del while
                    ?>
                  </select>
                </div>
                <?php } } ?>

                <?php if($tipo != "porCobrar" && $tipo != "canceladas"){ ?>
                <div class="col-sm-12 col-md-4 col-lg-3 mb-3">
                  <label for="tipoPago" class="form-label">Forma de pago</label>
                  <select name="tipoPago" id="tipoPago" class="form-select">
                    <option value="">Todas</option>
                    <option value="Efectivo">Efectivo</option>
                    <option value="Tarjeta">Tarjeta</option>
                    <option value="Transferencia">Transferencia</option>
                  </select>
                </div>
                <?php } ?>

                <?php if($tipo == "ingresos"){ ?>
                <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                  <label for="titular" class="form-label">Nombre del titular (opcional)</label>
                  <input type="text" id="titular" name="titular" maxlength="100" class="form-control" autocomplete="off" 
                  placeholder="Persona o razon social que comprueba los ingresos">
                </div>
                <div class="col-sm-12 col-md-6 col-lg-3 mb-3">
                  <label for="rfcTitular" class="form-label">RFC (opcional)</label>
                  <input type="text" id="rfcTitular" name="rfcTitular" maxlength="13" class="form-control" autocomplete="off">
                </div>
                <div class="col-sm-12 col-md-6 col-lg-6 mb-3">
                  <label for="dirigido" class="form-label">Dirigido a (opcional)</label>
                  <input type="text" id="dirigido" name="dirigido" maxlength="100" class="form-control" autocomplete="off" 
                  placeholder="A quien corresponda">
                </div>
                <?php } ?>

                <div class="col-sm-12 mb-3">
                  <button type="button" class="btn btn-primary" id="btnBuscarReporte">Buscar</button>
                  <button type="submit" class="btn btn-danger" id="btnPdf">Generar PDF</button>
                  <button type="button" class="btn btn-success" id="btnCsv">Exportar a Excel</button>
                </div>
              </form>

              <hr class="my-4">
              <div id="contenidoReporte"></div>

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
    <script src="assets/js/reportePeriodo.js"></script>
    <script src="assets/js/validaDispositivo.js"></script>
</body>
</html> 
