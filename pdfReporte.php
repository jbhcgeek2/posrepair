<?php 
//genera en PDF los reportes por periodo y el comprobante de ingresos, usa la libreria TCPDF
session_start();

if(empty($_SESSION['usuarioPOS'])){
  header('location:login.php');
  exit();
}

require_once("includes/usuarios.php");
require("includes/conexion.php");
require_once("includes/reportesPeriodo.php");

$usuario = $_SESSION['usuarioPOS'];
$idEmpresaSesion = json_decode(datoEmpresaSesion($usuario,"id"))->dato;
$nombreEmpresa = json_decode(datoEmpresaSesion($usuario,"nombre"))->dato;
$logoEmp = json_decode(datoEmpresaSesion($usuario,"logo"))->dato ?? "";
$dataUSer = json_decode(getDataUser($usuario,$idEmpresaSesion));
$rolUsuario = json_decode(verTipoUsuario($usuario))->data ?? "";

$tipo = $_POST['tipoReporte'] ?? "";
$filtros = filtrosReporte($_POST,$idEmpresaSesion,$rolUsuario,$dataUSer->sucursalID,$dataUSer->idUsuario);
if($filtros === false){
  echo "Asegurate de indicar fechas validas.";
  exit();
}
if($tipo == "ingresos" && $rolUsuario != "Administrador"){
  echo "Solo el administrador puede generar el comprobante de ingresos.";
  exit();
}

try {
  $reporte = generaReporte($conexion,$tipo,$filtros);
} catch (\Throwable $th) {
  echo "Ocurrio un error al generar el reporte.";
  exit();
}
if($reporte === false){
  echo "Reporte no disponible.";
  exit();
}

//datos de los filtros para mostrarlos en el documento
$nombreSucursal = "Todas las sucursales";
$domSucursal = "";
if(!empty($filtros['sucursal'])){
  $sucursales = ejecutaReporte($conexion,"SELECT nombreSuc,calleSuc,telefonoSuc FROM SUCURSALES WHERE idSucursal = ? AND empresaSucID = ?",
  "ii",[$filtros['sucursal'],$idEmpresaSesion]);
  $nombreSucursal = $sucursales[0]['nombreSuc'] ?? "Sin sucursal";
  $domSucursal = trim(($sucursales[0]['calleSuc'] ?? "")."  ".(!empty($sucursales[0]['telefonoSuc']) ? "Tel. ".$sucursales[0]['telefonoSuc'] : ""));
}
$nombreUsuarioFiltro = "";
if(!empty($filtros['usuario'])){
  $usuarios = ejecutaReporte($conexion,"SELECT userName FROM USUARIOS WHERE idUsuario = ? AND empresaID = ?","ii",
  [$filtros['usuario'],$idEmpresaSesion]);
  $nombreUsuarioFiltro = $usuarios[0]['userName'] ?? "";
}

require_once("tcpdf/tcpdf.php");

class ReportePDF extends TCPDF{
  public $empresaPDF = "";
  public $logoPDF = "";
  public $subtituloPDF = "";

  public function Header(){
    $x = 15;
    if($this->logoPDF != ""){
      $this->Image($this->logoPDF,15,8,22,18,'','','',true,150,'',false,false,0,'LM');
      $x = 41;
    }
    $this->SetXY($x,10);
    $this->SetFont('helvetica','B',14);
    $this->Cell(0,7,$this->empresaPDF,0,1,'L',false,'',1);
    $this->SetX($x);
    $this->SetFont('helvetica','',9);
    $this->Cell(0,5,$this->subtituloPDF,0,1,'L',false,'',1);
    $this->SetDrawColor(21,163,98);
    $this->SetLineWidth(0.5);
    $this->Line(15,28,$this->getPageWidth()-15,28);
    $this->SetLineWidth(0.2);
  }

  public function Footer(){
    $this->SetY(-13);
    $this->SetFont('helvetica','',7);
    $this->SetTextColor(110,110,110);
    $this->Cell(130,5,'Generado el '.date('d/m/Y H:i').' - Documento informativo, sin validez fiscal.',0,0,'L');
    $this->Cell(0,5,'Pagina '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(),0,0,'R');
    $this->SetTextColor(0,0,0);
  }

  public function encabezadoTabla($columnas,$anchos){
    $this->SetFont('helvetica','B',8);
    $this->SetFillColor(21,163,98);
    $this->SetTextColor(255,255,255);
    foreach($columnas as $x => $columna){
      $this->Cell($anchos[$x],6,$columna[0],0,0,$columna[1] == "texto" ? 'L' : 'R',true,'',1);
    }
    $this->Ln();
    $this->SetTextColor(0,0,0);
    $this->SetFont('helvetica','',8);
  }

  public function tablaReporte($tabla){
    $columnas = $tabla['columnas'];
    //el espacio se reparte segun el tipo de dato, los textos ocupan mas
    $pesos = [];
    foreach($columnas as $columna){
      $pesosCampo = ['Articulo'=>5,'Categoria'=>2.2,'Folio'=>0.8,'Cliente'=>3,'Telefono'=>1.5,'Equipo'=>2.5,'Sucursal'=>2.2,
      'Termino'=>1.3,'Dias'=>0.8,'Saldo'=>1.4,'Venta'=>1,'Fecha venta'=>1.4,'Cancelacion'=>1.4,'Cajero'=>1.5,'Cancelo'=>1.5,'Motivo'=>4];
      $pesos[] = count($columnas) > 4 ? ($pesosCampo[$columna[0]] ?? 1.5) : ($columna[1] == "texto" ? 3 : 1.3);
    }
    $ancho = $this->getPageWidth() - 30;
    $anchos = [];
    foreach($pesos as $peso){
      $anchos[] = $ancho * $peso / array_sum($pesos);
    }

    //el titulo no debe quedar solo al final de la hoja
    $limite = $this->getPageHeight() - 18;
    if($this->GetY() + 24 > $limite){
      $this->AddPage();
    }
    $this->SetFont('helvetica','B',10);
    $this->Cell(0,7,$tabla['titulo'],0,1);
    $this->encabezadoTabla($columnas,$anchos);
    if(count($tabla['filas']) == 0){
      $this->Cell(0,6,'Sin resultados',0,1,'C');
      $this->Ln(3);
      return;
    }

    foreach($tabla['filas'] as $num => $fila){
      if($this->GetY() + 5.5 > $limite){
        $this->AddPage();
        $this->encabezadoTabla($columnas,$anchos);
      }
      $this->SetFillColor(243,247,245);
      foreach($fila as $x => $valor){
        $this->Cell($anchos[$x],5.5,$this->recorta(formatoPDF($valor,$columnas[$x][1]),$anchos[$x]),0,0,
        $columnas[$x][1] == "texto" ? 'L' : 'R',$num % 2 == 1);
      }
      $this->Ln();
    }//fin del foreach

    if($this->GetY() + 6 > $limite){
      $this->AddPage();
      $this->encabezadoTabla($columnas,$anchos);
    }
    $this->SetFont('helvetica','B',8);
    foreach($tabla['totales'] as $x => $valor){
      $this->Cell($anchos[$x],6,formatoPDF($valor,$columnas[$x][1]),'T',0,$columnas[$x][1] == "texto" ? 'L' : 'R',false,'',1);
    }
    $this->Ln(10);
  }

  public function recorta($texto,$ancho){
    //evita que un texto largo invada la siguiente columna
    if($this->GetStringWidth($texto) <= $ancho - 2.5){
      return $texto;
    }
    while(mb_strlen($texto) > 1 && $this->GetStringWidth($texto."...") > $ancho - 2.5){
      $texto = mb_substr($texto,0,-1);
    }
    return $texto."...";
  }
}

function formatoPDF($valor,$tipo){
  if($valor === null || $valor === ""){
    return "";
  }
  if($tipo == "dinero"){
    return ($valor < 0 ? "-" : "")."$".number_format(abs($valor),2);
  }
  if($tipo == "porcentaje"){
    return number_format($valor,2)."%";
  }
  if($tipo == "numero"){
    return number_format($valor);
  }
  return trim(preg_replace('/\s+/u',' ',$valor));
}

function numeroLetras($numero){
  //convierte un entero a letras
  $unidades = ['','UN','DOS','TRES','CUATRO','CINCO','SEIS','SIETE','OCHO','NUEVE','DIEZ','ONCE','DOCE','TRECE','CATORCE','QUINCE',
  'DIECISEIS','DIECISIETE','DIECIOCHO','DIECINUEVE','VEINTE','VEINTIUN','VEINTIDOS','VEINTITRES','VEINTICUATRO','VEINTICINCO',
  'VEINTISEIS','VEINTISIETE','VEINTIOCHO','VEINTINUEVE'];
  $decenas = ['','','','TREINTA','CUARENTA','CINCUENTA','SESENTA','SETENTA','OCHENTA','NOVENTA'];
  $centenas = ['','CIENTO','DOSCIENTOS','TRESCIENTOS','CUATROCIENTOS','QUINIENTOS','SEISCIENTOS','SETECIENTOS','OCHOCIENTOS','NOVECIENTOS'];
  $numero = intval($numero);
  if($numero == 0){
    return "";
  }elseif($numero < 30){
    return $unidades[$numero];
  }elseif($numero < 100){
    return $decenas[intdiv($numero,10)].($numero % 10 > 0 ? " Y ".$unidades[$numero % 10] : "");
  }elseif($numero == 100){
    return "CIEN";
  }elseif($numero < 1000){
    return trim($centenas[intdiv($numero,100)]." ".numeroLetras($numero % 100));
  }elseif($numero < 1000000){
    $miles = intdiv($numero,1000);
    return trim(($miles == 1 ? "" : numeroLetras($miles)." ")."MIL ".numeroLetras($numero % 1000));
  }
  $millones = intdiv($numero,1000000);
  return trim(($millones == 1 ? "UN MILLON" : numeroLetras($millones)." MILLONES")." ".numeroLetras($numero % 1000000));
}

function importeLetras($importe){
  $centavos = intval(round($importe * 100));
  $pesos = intdiv($centavos,100);
  $letras = $pesos == 0 ? "CERO" : numeroLetras($pesos);
  $de = ($pesos >= 1000000 && $pesos % 1000000 == 0) ? " DE" : "";
  return $letras.$de.($pesos == 1 ? " PESO " : " PESOS ").str_pad($centavos % 100,2,'0',STR_PAD_LEFT)."/100 M.N.";
}

$esComprobante = $tipo == "ingresos";
$columnasMax = max(array_map(function($tabla){ return count($tabla['columnas']); },$reporte['tablas']));
$orientacion = $columnasMax > 6 ? 'L' : 'P';

$pdf = new ReportePDF($orientacion,'mm','LETTER',true,'UTF-8',false);
$pdf->SetCreator('POSTRepair');
$pdf->SetAuthor($nombreEmpresa);
$pdf->SetTitle($reporte['titulo']);
$pdf->empresaPDF = html_entity_decode($nombreEmpresa,ENT_QUOTES,'UTF-8');
$pdf->subtituloPDF = trim($nombreSucursal."   ".$domSucursal);

//el logo se guarda como ../imgEmpr/..., solo se usan imagenes de esa carpeta
$rutaLogo = realpath(__DIR__."/".preg_replace('/^(\.\.\/)+/','',$logoEmp));
$carpetaLogos = realpath(__DIR__."/imgEmpr");
if($logoEmp != "" && $rutaLogo && $carpetaLogos && strpos($rutaLogo,$carpetaLogos) === 0 && @getimagesize($rutaLogo)){
  $pdf->logoPDF = $rutaLogo;
}

$pdf->SetMargins(15,33,15);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

$pdf->SetFont('helvetica','B',15);
$pdf->Cell(0,8,mb_strtoupper($reporte['titulo']),0,1,'C');
$pdf->SetFont('helvetica','',10);
$pdf->Cell(0,6,'Periodo del '.fechaTexto($filtros['fechaIni']).' al '.fechaTexto($filtros['fechaFin']),0,1,'C');

$detalleFiltros = [];
if($filtros['tipoPago'] != "" && $tipo != "porCobrar" && $tipo != "canceladas"){
  $detalleFiltros[] = "Forma de pago: ".$filtros['tipoPago'];
}
if($nombreUsuarioFiltro != "" && $tipo != "porCobrar" && $tipo != "ingresos"){
  $detalleFiltros[] = "Usuario: ".$nombreUsuarioFiltro;
}
if(count($detalleFiltros) > 0){
  $pdf->SetFont('helvetica','',9);
  $pdf->Cell(0,5,implode("   |   ",$detalleFiltros),0,1,'C');
}
$pdf->Ln(4);

if($esComprobante){
  $titular = mb_substr(trim($_POST['titular'] ?? ""),0,100);
  $rfcTitular = mb_strtoupper(mb_substr(trim($_POST['rfcTitular'] ?? ""),0,13));
  $dirigido = mb_substr(trim($_POST['dirigido'] ?? ""),0,100);
  $dirigido = $dirigido != "" ? $dirigido : "A quien corresponda";

  $texto = "Por medio del presente se hace constar que, de acuerdo con las ventas registradas en el sistema de punto de venta de ".
  $pdf->empresaPDF;
  if($titular != ""){
    $texto .= ", a nombre de ".$titular.($rfcTitular != "" ? " con RFC ".$rfcTitular : "");
  }elseif($rfcTitular != ""){
    $texto .= " con RFC ".$rfcTitular;
  }
  $texto .= ", durante el periodo del ".fechaTexto($filtros['fechaIni'])." al ".fechaTexto($filtros['fechaFin']).
  (empty($filtros['sucursal']) ? "" : " en la sucursal ".trim($nombreSucursal)).
  ($filtros['tipoPago'] != "" ? " y considerando unicamente los cobros con ".mb_strtolower($filtros['tipoPago']) : "").
  " se obtuvieron ingresos por la cantidad de:";

  $pdf->SetFont('helvetica','B',10);
  $pdf->MultiCell(0,6,$dirigido.":",0,'L');
  $pdf->Ln(1);
  $pdf->SetFont('helvetica','',10);
  $pdf->MultiCell(0,5,$texto,0,'L');
  $pdf->Ln(3);
  $pdf->SetFillColor(232,245,238);
  $pdf->SetFont('helvetica','B',17);
  $pdf->Cell(0,12,"$".number_format($reporte['total'],2)." M.N.",0,1,'C',true);
  $pdf->SetFont('helvetica','',8);
  $pdf->Cell(0,6,"(".importeLetras($reporte['total']).")",0,1,'C',true,'',1);
  $pdf->Ln(5);
  $indicadores = array_slice($reporte['indicadores'],1);
}else{
  $indicadores = $reporte['indicadores'];
}

//indicadores, cuatro por renglon
$anchoInd = ($pdf->getPageWidth() - 30) / min(4,count($indicadores));
foreach(array_chunk($indicadores,4) as $grupo){
  $pdf->SetFont('helvetica','',8);
  $pdf->SetTextColor(100,100,100);
  foreach($grupo as $indicador){
    $pdf->Cell($anchoInd,5,$indicador[0],0,0,'C',false,'',1);
  }
  $pdf->Ln();
  $pdf->SetFont('helvetica','B',11);
  $pdf->SetTextColor(0,0,0);
  foreach($grupo as $indicador){
    $pdf->Cell($anchoInd,6,$indicador[1],0,0,'C',false,'',1);
  }
  $pdf->Ln(9);
}
if(!empty($reporte['nota'])){
  $pdf->SetFont('helvetica','I',8);
  $pdf->MultiCell(0,5,$reporte['nota'],0,'L');
  $pdf->Ln(2);
}

foreach($reporte['tablas'] as $tabla){
  $pdf->tablaReporte($tabla);
}

if($esComprobante){
  //lugar para la firma
  if($pdf->GetY() + 42 > $pdf->getPageHeight() - 18){
    $pdf->AddPage();
  }
  $pdf->SetFont('helvetica','',9);
  $pdf->Cell(0,6,"Se expide el presente a peticion del interesado el ".fechaTexto(date('Y-m-d')).".",0,1,'L');
  $pdf->Ln(20);
  $centro = $pdf->getPageWidth() / 2;
  $pdf->SetDrawColor(0,0,0);
  $pdf->Line($centro-40,$pdf->GetY(),$centro+40,$pdf->GetY());
  $pdf->Cell(0,5,$titular != "" ? $titular : $pdf->empresaPDF,0,1,'C');
  $pdf->Cell(0,5,"Nombre y firma",0,1,'C');
}

//se limpia cualquier salida previa para no dañar el archivo
while(ob_get_level() > 0){
  ob_end_clean();
}
$pdf->Output($tipo."_".$filtros['fechaIni']."_".$filtros['fechaFin'].".pdf",'I');
?>