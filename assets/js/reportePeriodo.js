let filtrosReporte = document.getElementById('filtrosReporte');
let reporteActual = null;
let numReporte = 0;

function limpiaTexto(texto){
  let aux = document.createElement('div');
  aux.textContent = texto == null ? "" : texto;
  return aux.innerHTML;
}

function formatoCampo(valor,tipo){
  if(valor === null || valor === ""){
    return "";
  }
  if(tipo == "dinero"){
    return "$"+parseFloat(valor).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  }
  if(tipo == "porcentaje"){
    return parseFloat(valor).toFixed(2)+"%";
  }
  if(tipo == "numero"){
    return parseFloat(valor).toLocaleString('en-US');
  }
  return limpiaTexto(valor);
}

function fechasValidas(){
  let fechaIni = document.getElementById('fechaIni').value;
  let fechaFin = document.getElementById('fechaFin').value;
  if(fechaIni == "" || fechaFin == "" || fechaFin < fechaIni){
    Swal.fire(
      'Fechas Invalidas',
      'Asegurate de capturar la fecha inicial y final',
      'warning'
    )
    return false;
  }
  return true;
}

function buscaReporte(){
  if(!fechasValidas()){
    return;
  }
  let contenedor = document.getElementById('contenidoReporte');
  contenedor.innerHTML = "<p class='text-center'>Consultando...</p>";
  reporteActual = null;
  numReporte++;
  let busquedaActual = numReporte;

  fetch('../includes/reportesCaja.php',{
    method: 'POST',
    body: new FormData(filtrosReporte)
  }).then(function(envio){
    return envio.json();
  }).then(function(res){
    if(busquedaActual != numReporte){
      //ya se realizo otra busqueda
      return;
    }
    if(res.status == "ok"){
      reporteActual = res.data;
      pintaReporte(res.data);
    }else{
      contenedor.innerHTML = "";
      Swal.fire(
        'Ha ocurrido un error',
        'Verificar: '+res.mensaje,
        'error'
      )
    }
  }).catch(function(){
    contenedor.innerHTML = "";
    Swal.fire(
      'Servidor Inalcansable',
      'Verifica tu conexion a internet',
      'error'
    )
  });
}

function pintaReporte(reporte){
  let contenido = "<div class='row'>";
  reporte.indicadores.forEach(function(indicador){
    contenido += `<div class='col-6 col-lg-3 mb-3'>
      <div class='border rounded p-3 h-100'>
        <small class='text-muted'>${limpiaTexto(indicador[0])}</small>
        <div class='fs-5 fw-bold'>${limpiaTexto(indicador[1])}</div>
      </div>
    </div>`;
  });
  contenido += "</div>";
  if(reporte.nota){
    contenido += `<div class='alert alert-info'>${limpiaTexto(reporte.nota)}</div>`;
  }

  reporte.tablas.forEach(function(tabla){
    let alinea = function(x){
      return tabla.columnas[x][1] == "texto" ? "" : "text-end";
    };
    contenido += `<h5 class='mt-4'>${limpiaTexto(tabla.titulo)}</h5>
    <div class='table-responsive'><table class='table table-striped table-sm'><thead><tr>`;
    tabla.columnas.forEach(function(columna,x){
      contenido += `<th class='${alinea(x)}'>${limpiaTexto(columna[0])}</th>`;
    });
    contenido += "</tr></thead><tbody>";
    tabla.filas.forEach(function(fila){
      contenido += "<tr>"+fila.map(function(valor,x){
        return `<td class='${alinea(x)}'>${formatoCampo(valor,tabla.columnas[x][1])}</td>`;
      }).join("")+"</tr>";
    });
    if(tabla.filas.length == 0){
      contenido += `<tr><td colspan='${tabla.columnas.length}' class='text-center'>Sin Resultados</td></tr>`;
    }else{
      contenido += "<tr class='fw-bold'>"+tabla.totales.map(function(valor,x){
        return `<td class='${alinea(x)}'>${formatoCampo(valor,tabla.columnas[x][1])}</td>`;
      }).join("")+"</tr>";
    }
    contenido += "</tbody></table></div>";
  });
  document.getElementById('contenidoReporte').innerHTML = contenido;
}

function campoCsv(valor,tipo){
  if(valor === null){
    return "";
  }
  if(tipo == "dinero" || tipo == "porcentaje"){
    return valor === "" ? "" : parseFloat(valor).toFixed(2);
  }
  valor = String(valor);
  if(tipo == "texto" && /^[=+\-@]/.test(valor)){
    //evita que excel interprete el texto como formula
    valor = "'"+valor;
  }
  return '"'+valor.replace(/"/g,'""')+'"';
}

document.getElementById('btnCsv').addEventListener('click', function(){
  if(!reporteActual){
    Swal.fire(
      'Sin informacion',
      'Primero realiza la busqueda del reporte',
      'warning'
    )
    return;
  }
  let fechaIni = document.getElementById('fechaIni').value;
  let fechaFin = document.getElementById('fechaFin').value;
  let lineas = [campoCsv(reporteActual.titulo,"texto"),campoCsv("Periodo: "+fechaIni+" al "+fechaFin,"texto"),""];
  reporteActual.tablas.forEach(function(tabla){
    lineas.push(campoCsv(tabla.titulo,"texto"));
    lineas.push(tabla.columnas.map(columna => campoCsv(columna[0],"")).join(","));
    tabla.filas.concat([tabla.totales]).forEach(function(fila){
      lineas.push(fila.map((valor,x) => campoCsv(valor,tabla.columnas[x][1])).join(","));
    });
    lineas.push("");
  });

  //el primer caracter indica a excel que el archivo tiene acentos
  let archivo = new Blob(["\ufeff"+lineas.join("\r\n")],{type:'text/csv;charset=utf-8'});
  let liga = document.createElement('a');
  liga.href = URL.createObjectURL(archivo);
  liga.download = document.getElementById('tipoReporte').value+"_"+fechaIni+"_"+fechaFin+".csv";
  document.body.appendChild(liga);
  liga.click();
  liga.remove();
  setTimeout(() => URL.revokeObjectURL(liga.href),1000);
});

document.getElementById('btnBuscarReporte').addEventListener('click', buscaReporte);

filtrosReporte.addEventListener('submit', function(evento){
  //el formulario abre el pdf en otra ventana
  if(!fechasValidas()){
    evento.preventDefault();
  }
});

document.getElementById('periodo').addEventListener('change', function(){
  let hoy = new Date();
  let anio = hoy.getFullYear();
  let mes = hoy.getMonth();
  let dia = hoy.getDate();
  let periodos = {
    hoy: [new Date(anio,mes,dia),new Date(anio,mes,dia)],
    ayer: [new Date(anio,mes,dia-1),new Date(anio,mes,dia-1)],
    mes: [new Date(anio,mes,1),new Date(anio,mes,dia)],
    mesAnterior: [new Date(anio,mes-1,1),new Date(anio,mes,0)],
    tresMeses: [new Date(anio,mes-3,1),new Date(anio,mes,0)],
    anio: [new Date(anio,0,1),new Date(anio,mes,dia)],
    anioAnterior: [new Date(anio-1,0,1),new Date(anio-1,11,31)]
  };
  if(periodos[this.value]){
    let formato = function(fecha){
      return fecha.getFullYear()+"-"+String(fecha.getMonth()+1).padStart(2,'0')+"-"+String(fecha.getDate()).padStart(2,'0');
    };
    document.getElementById('fechaIni').value = formato(periodos[this.value][0]);
    document.getElementById('fechaFin').value = formato(periodos[this.value][1]);
    buscaReporte();
  }
});

['fechaIni','fechaFin'].forEach(function(campo){
  document.getElementById(campo).addEventListener('change', function(){
    document.getElementById('periodo').value = "";
  });
});

buscaReporte();
