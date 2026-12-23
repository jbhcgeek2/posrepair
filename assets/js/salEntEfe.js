let btnMovs = document.getElementById('btnBuscarMovs');

btnMovs.addEventListener('click', function(){
  //verificamos que las fechas esten correctas
  let fechaIniMov = document.getElementById('fechaIniMov').value;
  let fechaFinMov = document.getElementById('fechaFinMov').value;

  if(fechaIniMov != "" && fechaFinMov != ""){
    //si estan capturadas mandamos el xml
    let datos = new FormData();
    datos.append("fechaIniMov",fechaIniMov);
    datos.append("fechaFinMov",fechaFinMov);

    let envio = new XMLHttpRequest();
    envio.open('POST','../includes/reportesCaja.php',false);
    envio.send(datos);
    
    if(envio.status == 200){
      let res = JSON.parse(envio.responseText);
      if(res.status == "ok"){
        //se consulto bien, ahora verificamos si tiene datos
        let tabla = '';
        if(res.data != "NoData"){
          //creamos el for de datos
          let sumaEntrada = 0;
          let sumaSalida = 0;
          for (let i = 0; i < res.data.length; i++) {
            // console.log(res.data);
            let auxRes = res.data;
            let fechaMov = auxRes[i].fechaMovimiento;
            let concepName = auxRes[i].concepName;
            let montoMov = auxRes[i].montoMov;
            let tipoMov = auxRes[i].tipoMov;
            let userMov = auxRes[i].usmov;
            let sucMov = auxRes[i].sucNameMov;
            let auxTipoMov = "";
            let classAux = "";
            if(tipoMov == "E"){
              auxTipoMov = "Entrada";
              // classAux = "table-success";
              sumaEntrada = sumaEntrada + parseFloat(montoMov);
            }else{
              auxTipoMov = "Salida";
              // classAux = "table-danger";
              sumaSalida = sumaSalida + parseFloat(montoMov);
            }

            

            tabla = tabla+`
            <tr class='${classAux}'>
              <td>${fechaMov}</td>
              <td>${concepName}</td>
              <td>$${parseFloat(montoMov).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}</td>
              <td>${auxTipoMov}</td>
              <td>${userMov}</td>
              <td>${sucMov}</td>
            </tr>
            `;
          }//fin del for

          let formato = {minimumFractionDigits:2,maximumFractionDigits:2};
          tabla = tabla+`
          <tr class='fw-bold'>
            <td colspan='2' style='text-align:right'>Entradas</td>
            <td colspan='4'>$${sumaEntrada.toLocaleString('en-US',formato)}</td>
          </tr>
          <tr class='fw-bold'>
            <td colspan='2' style='text-align:right'>Salidas</td>
            <td colspan='4'>$${sumaSalida.toLocaleString('en-US',formato)}</td>
          </tr>
          `;
        }else{
          //no se tienen datos
          tabla = `<tr>
            <td colspan='6' style='text-align:center;' class='fw-bold'>Sin resultados</td>
          </tr>
          `;
        }
        document.getElementById('bodyTableReport').innerHTML = tabla;
      }else{
        //ocurrio un error en la consulta de datos
        let err = res.mensaje;
        Swal.fire(
          'Ha ocurrido un error',
          'Verificar: '+err,
          'error'
        )
      }
    }else{
      //error de conexion
      Swal.fire(
        'Servidor Inalcansable',
        'Verifica tu conexion',
        'warning'
      )      
    }
  }else{
    //debe tener las 2 fechas capturadas
    Swal.fire(
      'Fechas Invalidas',
      'Asegurate de capturar la fecha de inicio y la fecha fin',
      'warning'
    )
  }
})

//al entrar se muestra la informacion de la fecha inicial
document.getElementById('btnBuscarMovs').click();
