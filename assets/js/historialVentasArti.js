//historial de ventas de un articulo (verInfoProducto.php)
let btnHistVentas = document.getElementById('btnHistVentas');
let btnHistMas = document.getElementById('btnHistMas');
let histInicio = 0;

function consultaHistorial(){
  let datos = new FormData();
  datos.append('histVentaArti',document.getElementById('dataProd').value);
  datos.append('histFechaIni',document.getElementById('histFechaIni').value);
  datos.append('histFechaFin',document.getElementById('histFechaFin').value);
  datos.append('histInicio',histInicio);

  fetch("../includes/operacionesArti.php",{
    method: 'POST',
    body: datos
  }).then(function(res){
    return res.json();
  }).then(function(result){
    if(result.status == "ok"){
      let campo = document.getElementById('histVentasBody');
      let contenido = "";
      let dinero = { minimumFractionDigits: 2, maximumFractionDigits: 2 };

      for(let x = 0; x < result.data.length; x++){
        let venta = result.data[x];
        let vendedor = `${venta.nombreUsuario || ''} ${venta.apPaternoUsuario || ''}`;
        let chip = "";
        if(venta.codigoChip){
          chip = `<br><small class="text-muted">Chip: ${venta.codigoChip}</small>`;
        }
        contenido += `<tr>
          <td>${venta.fechaVenta}<br><small class="text-muted">${venta.horaVenta}</small></td>
          <td>${venta.num_comprobante}${chip}</td>
          <td>${venta.nombreSuc || ''}</td>
          <td>${vendedor}</td>
          <td>${venta.tipoPago}</td>
          <td>${venta.cantidadVenta}</td>
          <td>$${Number(venta.precioUnitario).toLocaleString('en-US',dinero)}</td>
          <td>$${Number(venta.subtotalVenta).toLocaleString('en-US',dinero)}</td>
          <td><a href="../print.php?t=${venta.idVenta}" target="_blank" class="btn btn-success btn-sm">Ver Ticket</a></td>
        </tr>`;
      }//fin del for

      if(histInicio == 0){
        campo.innerHTML = "";
        if(result.data.length == 0){
          contenido = "<tr><td colspan='9' class='text-center'>Sin ventas registradas</td></tr>";
        }
      }
      campo.insertAdjacentHTML('beforeend',contenido);
      histInicio = histInicio + result.data.length;

      let numRegistros = Number(result.totales.numRegistros);
      let unidades = Number(result.totales.totUnidades);
      let monto = Number(result.totales.totMonto).toLocaleString('en-US',dinero);
      document.getElementById('histTotales').textContent = 
      `Unidades vendidas: ${unidades} | Total vendido: $${monto} | Mostrando ${histInicio} de ${numRegistros} registros`;

      //si aun quedan ventas por mostrar, habilitamos el boton
      if(histInicio < numRegistros){
        btnHistMas.classList.remove('d-none');
      }else{
        btnHistMas.classList.add('d-none');
      }
    }else{
      Swal.fire({
        title: 'Ocurrio un error',
        text: result.mensaje,
        icon: 'error'
      })
    }
  }).catch(function(){
    Swal.fire({
      title: 'Servidor inalcansable',
      text: 'No fue posible consultar el historial de ventas',
      icon: 'error'
    })
  })
}

btnHistVentas.addEventListener('click', function(){
  histInicio = 0;
  consultaHistorial();
});

btnHistMas.addEventListener('click', function(){
  consultaHistorial();
});

consultaHistorial();
