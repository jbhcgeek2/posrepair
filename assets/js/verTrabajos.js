let filtrosTrabajos = document.getElementById('filtrosTrabajos');
let numBusqueda = 0;

function limpiaTexto(texto){
  //algunos nombres se guardaron con sus acentos como &ntilde; primero se convierten
  let aux = document.createElement('textarea');
  aux.innerHTML = texto == null ? "" : texto;
  let limpio = document.createElement('div');
  limpio.textContent = aux.value;
  return limpio.innerHTML.replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function buscaTrabajos(pagina){
  //consulta los trabajos segun los filtros capturados, 20 por pagina
  let fechaIni = document.getElementById('fechaIniTra').value;
  let fechaFin = document.getElementById('fechaFinTra').value;
  if(fechaIni != "" && fechaFin != "" && fechaFin < fechaIni){
    Swal.fire(
      'Fechas Invalidas',
      'La fecha final debe ser igual o posterior a la inicial',
      'warning'
    )
    return;
  }

  let datos = new FormData(filtrosTrabajos);
  datos.append('paginaTrabajos',pagina);
  numBusqueda++;
  let busquedaActual = numBusqueda;

  //guardamos los filtros en la liga, asi al regresar de un trabajo se conserva la busqueda
  let liga = new URLSearchParams();
  datos.forEach(function(valor,campo){
    if(valor != "" || campo == "estatusTrabajo"){
      liga.append(campo,valor);
    }
  });
  history.replaceState(null,'','?'+liga.toString());

  fetch('../includes/trabajosOperaciones.php',{
    method: 'POST',
    body: datos
  }).then(function(envio){
    return envio.json();
  }).then(function(res){
    if(busquedaActual != numBusqueda){
      //ya se realizo otra busqueda mas reciente
      return;
    }
    if(res.status == "ok"){
      pintaTrabajos(res);
    }else{
      let err = res.mensaje;
      Swal.fire(
        'Ha ocurrido un error',
        'Verificar: '+err,
        'error'
      )
    }
  }).catch(function(){
    //error de comunicacion
    Swal.fire(
      'Servidor Inalcansable',
      'Verifica tu conexion a internet',
      'error'
    )
  });
}

function pintaTrabajos(res){
  let colorStatus = {"Activo":'badge rounded-pill text-bg-success',
  "En Proceso":'badge rounded-pill text-bg-warning',
  "En Espera":'badge rounded-pill text-bg-secondary',
  "Finalizado":'badge rounded-pill text-bg-danger',
  "Cancelado":'badge rounded-pill text-bg-dark'};
  let contenido = '';

  for (let z = 0; z < res.data.length; z++) {
    let trabajo = res.data[z];
    let estatusTra = trabajo.estatusTrabajo;
    let colorEstatus = colorStatus[estatusTra] || 'badge rounded-pill text-bg-light';
    let equipo = trabajo.tipoDispositivo+" "+trabajo.marca+" "+trabajo.modelo;
    let cobro = "";
    if(estatusTra == "Finalizado"){
      cobro = trabajo.fechaCobro ? "<br><small>Cobrado</small>" : "<br><small class='text-danger'>Sin cobrar</small>";
    }

    contenido += `<tr>
      <td><a href='verInfoTrabajo.php?data=${trabajo.idTrabajo}'>${limpiaTexto(trabajo.numTrabajo)}</a></td>
      <td>${limpiaTexto(trabajo.nombreCliente)}</td>
      <td>${limpiaTexto(trabajo.telefonoCliente)}</td>
      <td>${limpiaTexto(equipo)}</td>
      <td>${limpiaTexto(trabajo.nombreServicio)}</td>
      <td>${limpiaTexto(trabajo.nombreSuc)}</td>
      <td class='text-nowrap'>${limpiaTexto(trabajo.fechaTrabajo)}</td>
      <td class='text-nowrap'>${limpiaTexto(trabajo.fechaEntrega)}</td>
      <td><span class='${colorEstatus}'>${limpiaTexto(estatusTra)}</span>${cobro}</td>
      <td>
        <a href='verInfoTrabajo.php?data=${trabajo.idTrabajo}' class='btn btn-primary btn-sm'>Ver</a>
      </td>
    </tr>`;
  }//fin del for

  if(contenido == ''){
    contenido = '<tr><td colspan="10" style="text-align:center;">Sin Resultados</td></tr>';
  }
  document.getElementById('resBusqueda').innerHTML = contenido;

  let resumen = "Sin trabajos con los filtros indicados";
  if(res.total > 0){
    let inicio = ((res.pagina - 1) * 20) + 1;
    let fin = inicio + res.data.length - 1;
    resumen = "Mostrando "+inicio+" a "+fin+" de "+res.total+" trabajos";
  }
  document.getElementById('resumenTrabajos').innerHTML = resumen;
  pintaPaginador(res.pagina,res.paginas);
}

function pintaPaginador(pagina,paginas){
  let contenido = '';
  function boton(num,texto,clase){
    return `<li class="page-item ${clase}"><a class="page-link" href="#!" data-pagina="${num}">${texto}</a></li>`;
  }

  if(paginas > 1){
    contenido += boton(pagina-1,'Anterior',pagina == 1 ? 'disabled' : '');
    let anterior = 0;
    for (let x = 1; x <= paginas; x++) {
      //primera, ultima y las cercanas a la actual
      if(x == 1 || x == paginas || Math.abs(x-pagina) <= 2){
        if(x - anterior > 1){
          contenido += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        contenido += boton(x,x,x == pagina ? 'active' : '');
        anterior = x;
      }
    }//fin del for
    contenido += boton(pagina+1,'Siguiente',pagina == paginas ? 'disabled' : '');
  }
  document.getElementById('paginador').innerHTML = contenido;
}

document.getElementById('paginador').addEventListener('click', function(evento){
  let liga = evento.target.closest('a[data-pagina]');
  if(liga){
    evento.preventDefault();
    if(!liga.parentElement.classList.contains('disabled') && !liga.parentElement.classList.contains('active')){
      buscaTrabajos(liga.dataset.pagina);
      document.getElementById('contenidoSucur').scrollIntoView();
    }
  }
});

filtrosTrabajos.addEventListener('submit', function(evento){
  evento.preventDefault();
  buscaTrabajos(1);
});

//al cambiar un filtro se busca de inmediato, los textos al presionar enter o salir del campo
filtrosTrabajos.addEventListener('change', function(evento){
  if(evento.target.id == 'tipoFecha' && document.getElementById('fechaIniTra').value == "" 
  && document.getElementById('fechaFinTra').value == ""){
    //sin fechas capturadas no cambia el resultado
    return;
  }
  buscaTrabajos(1);
});

document.getElementById('limpiarFiltros').addEventListener('click', function(){
  filtrosTrabajos.reset();
  buscaTrabajos(1);
});

//recuperamos los filtros de la liga
let filtrosLiga = new URLSearchParams(window.location.search);
filtrosLiga.forEach(function(valor,campo){
  let elemento = filtrosTrabajos.elements[campo];
  if(elemento){
    elemento.value = valor;
  }
});
buscaTrabajos(filtrosLiga.get('paginaTrabajos') || 1);
