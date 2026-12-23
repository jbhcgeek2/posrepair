let btnBuscar = document.getElementById('btnBuscarVendidos');
btnBuscar.addEventListener('click', function(){
  //verificamos que tengamos fechas

  let fechaIni = document.getElementById('fechaIni').value;
  let fechaFin = document.getElementById('fechaFin').value;
  let sucVentas = document.getElementById('sucVenta').value;

  if(fechaIni != "" && fechaFin != ""){
    let datos = new FormData();
    datos.append('fechaIniVen',fechaIni);
    datos.append('fechaFinVen',fechaFin);
    datos.append('sucVentas',sucVentas);

    let envio = new XMLHttpRequest();
    envio.open('POST','../includes/reportesCaja.php',false);
    envio.send(datos);

    if(envio.status == 200){
      let res = JSON.parse(envio.responseText);

      let texto = "Se muestran los articulos vendidos del "+fechaIni+" al "+fechaFin;
      document.getElementById('tituloFiltro').innerHTML = texto;
      if(res.status == "ok"){
        if(res.data.length > 0){
          let conTabla = "";
          let totalVendidos = 0;
          let totalImporte = 0;
          let formato = {minimumFractionDigits:2,maximumFractionDigits:2};
          for (let i = 0; i < res.data.length; i++) {
            let nombre = res.data[i].nombreArticulo;
            let cantidadProd = res.data[i].vendidos;
            let importe = parseFloat(res.data[i].importe || 0);
            totalVendidos += parseInt(cantidadProd);
            totalImporte += importe;
            conTabla += `<tr>
              <td>${nombre}</td>
              <td>${cantidadProd}</td>
              <td>$${importe.toLocaleString('en-US',formato)}</td>
            </tr>`;
          }//fin del for
          conTabla += `<tr class='fw-bold'>
            <td style='text-align:right'>Total</td>
            <td>${totalVendidos}</td>
            <td>$${totalImporte.toLocaleString('en-US',formato)}</td>
          </tr>`;

          document.getElementById('bodyTableReport').innerHTML = conTabla;
        }else{
          //sin resultados
          let tabla = `<tr><td colspan="3">SIN RESULTADOS</td></tr>`;
          document.getElementById('bodyTableReport').innerHTML = tabla;
        }
      }else{
        //error desconocido
        Swal.fire(
          'Ha ocurrido un error',
          res.mensaje,
          'error'
        )
      }
    }else{
      //error de servidor
      Swal.fire(
        'Servidor Inalcansable',
        'Verifica tu conexion a internet',
        'error'
      )
    }
  }else{
    Swal.fire(
      'Campos Incompletos',
      'Asegurate de indicar fechas validas',
      'error'
    )
  }
})

//al entrar se muestra la informacion de la fecha inicial
document.getElementById('btnBuscarVendidos').click();
