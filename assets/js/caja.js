var campoInput = document.getElementById("buscarProducto");
campoInput.focus();

//las operaciones se envian en orden y sin congelar la pantalla, si se escanean varios
//productos seguidos cada uno espera su turno
let colaCaja = Promise.resolve();
function enviaCaja(datos){
  let envio = colaCaja.then(function(){
    return fetch('../includes/cajas.php',{
      method: 'POST',
      body: datos
    });
  }).then(function(res){
    if(!res.ok){
      throw new Error('Error '+res.status);
    }
    return res.text();
  });
  //si una operacion falla no detiene a las siguientes
  colaCaja = envio.catch(function(){});
  return envio;
}

function errorServidor(){
  Swal.fire(
    'Servidor Inalcansable',
    'Verifica tu conexion a internet',
    'error'
  )
}

function errorCaja(res){
  let err = res.mensaje;
  Swal.fire(
    'Ha ocurrido un error',
    'Verificar: '+err,
    'error'
  ).then(function(){
    if(res.recargar == "si"){
      location.reload();
    }
  })
}

function limpiaTexto(texto){
  //algunos nombres se guardaron con sus acentos como &ntilde; primero se convierten
  let aux = document.createElement('textarea');
  aux.innerHTML = texto == null ? "" : texto;
  let limpio = document.createElement('div');
  limpio.textContent = aux.value;
  return limpio.innerHTML.replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function pintaTotales(totalVenta,totalArti){
  //el total llega nulo cuando el carrito queda vacio
  totalVenta = parseFloat(totalVenta || 0).toFixed(2);
  document.getElementById('totalVentaProds').innerHTML = "Pagar $"+totalVenta;
  document.getElementById("totalCobroVenta").value = totalVenta;
  document.getElementById("totalVentanaCobro").innerHTML = "<strong>$"+totalVenta+"</strong>";
  if(totalArti !== undefined){
    document.getElementById('numArtiVenta').innerHTML = "("+(totalArti || 0)+" Articulos)";
    //el total cambio, el descuento se debe volver a aplicar
    document.getElementById("descuentoVenta").value = "";
  }
  calculaCambio();
}

function pintaCarrito(contenido,totalVenta,totalArti){
  document.getElementById('cantenidoProds').innerHTML = contenido;
  pintaTotales(totalVenta,totalArti);
}

function respuestaCarrito(respuesta){
  //respuesta de las operaciones que regresan el carrito completo
  let res = respuesta.split("+-_-+");
  if(res[0] == "operationSuccess"){
    pintaCarrito(res[1],res[2],res[3]);
  }else{
    errorCaja({mensaje: res[1]});
  }
}

let campoBusqueda = document.getElementById('buscarProducto');
campoBusqueda.addEventListener('change', function(){
  let valor = campoBusqueda.value.trim();

  if(valor.length > 0){
    let datos = new FormData();
    datos.append("busqueda",valor);

    enviaCaja(datos).then(function(respuesta){
      let res = JSON.parse(respuesta);
      if(res.status == "ok"){
        if(res.data == "operationSuccess"){
          //se escaneo un producto, solo actualizamos el carrito
          pintaCarrito(res.carrito.contenido,res.carrito.total,res.carrito.totalArti);
          if(campoBusqueda.value.trim() == valor){
            campoBusqueda.value = '';
          }
          campoBusqueda.focus();
        }else{
          let numRes = res.data.length;
          let contenido = '';
          for (let x = 0; x < numRes; x++) {
            let nombre = limpiaTexto(res.data[x].nombreArticulo);
            let arti = res.data[x].idArticulo;
            let precio = res.data[x].precioUnitario || "NA";
            let precioMayoreo = res.data[x].precioMayoreo || "NA";
            let existencia = res.data[x].existenciaSucursal || 0;
            let clr = existencia > 0 ? "" : "bg-danger-subtle";

            contenido += `
            <div class='col-sm-12 col-md-6 col-lg-4'>
              <div class='card mb-3 ${clr}' style='min-height:75px;cursor:pointer;' onclick='addCarrito(${arti})'>
                <div class='card-body pl-1 pt-0 pb-0'>
                  <span class='card-title mb-0 d-block' style='font-size:11px;' title='${nombre}'><strong>${nombre}</strong></span>
                  <span class='card-text mb-0'>$${precio}</span><br>
                  <span class='card-text mt-0'><small style='font-size:9px;'>Mayoreo: $${precioMayoreo} | Existencia: ${existencia}</small></span>
                </div>
              </div>
            </div>`;
          }
          if(numRes == 0){
            contenido = "<p class='text-center'>Sin resultados</p>";
          }else if(numRes >= 60){
            contenido += "<p class='text-center text-muted'>Se muestran los primeros 60 resultados, escribe mas del nombre para encontrar el producto.</p>";
          }
          document.getElementById('resultBusqueda').innerHTML = contenido;
        }
      }else{
        //error de status
        let err = res.mensaje;
        Swal.fire(
          'Ha ocurrido un error',
          'Verificar: '+err,
          'error'
        ).then(function(){
          campoBusqueda.value = '';
          campoBusqueda.focus();
        })
      }
    }).catch(errorServidor);
  }
})

function addCarrito(articulo){
  //cuando el usuario de click en el elemento, este se agregara a su orden
  let datos = new FormData();
  datos.append("addArti",articulo);
  enviaCaja(datos).then(respuestaCarrito).catch(errorServidor);
}

function pintaCantidad(prod,respuesta){
  let res = JSON.parse(respuesta);
  if(res.status == "ok"){
    document.getElementById("cantVent"+prod).value = res.data.cantidadVenta;
    document.getElementById("subTotVenta"+prod).innerHTML = "$"+parseFloat(res.data.subtotal).toFixed(2);
    pintaTotales(res.data.totalVenta,res.data.totalArti);
  }else{
    errorCaja(res);
  }
}

function addMoreProd(prodVenta){
  //enviamos que agregue uno mas a la venta
  let datos = new FormData();
  datos.append("addOneProd",prodVenta);
  enviaCaja(datos).then(function(respuesta){
    pintaCantidad(prodVenta,respuesta);
  }).catch(errorServidor);
}

function updateCantProd(campo){
  let valor = document.getElementById(campo).value;

  if(/^[0-9]+$/.test(valor) && valor >= 1){
    let aux = campo.split("cantVent");
    let idProdVenta = aux[1];

    let datos = new FormData();
    datos.append("addOneProd",idProdVenta);
    datos.append("cambioCantidad",valor);
    enviaCaja(datos).then(function(respuesta){
      pintaCantidad(idProdVenta,respuesta);
    }).catch(errorServidor);
  }else{
    //no se puede indicar una cantidad menor o a 1
    Swal.fire(
      'Indique una cantidad valida',
      'No puedes indicar una cantidad menor a 1.',
      'error'
    )
  }
}

function delOneProd(prod){
  //verificaremos si la cantidad del producto es mayor a 1
  let cantidadActual = document.getElementById("cantVent"+prod).value;
  if(cantidadActual >= 2){
    let datos = new FormData();
    datos.append("addOneProd",prod);
    datos.append("delOneProd","delete");
    enviaCaja(datos).then(function(respuesta){
      pintaCantidad(prod,respuesta);
    }).catch(errorServidor);
  }else{
    Swal.fire(
      'Indique una cantidad valida',
      'No puedes indicar una cantidad menor a 1.',
      'error'
    )
  }
}

function delProd(producto){
  //seccion para eliminar el producto del carrito
  let datos = new FormData();
  datos.append("delAllProd",producto);
  enviaCaja(datos).then(respuestaCarrito).catch(errorServidor);
}

function sendToTras(){
  //funcion para vaciar todo el carrito de compras
  let datos = new FormData();
  datos.append("sendToTras","confirmado");
  enviaCaja(datos).then(function(respuesta){
    let res = JSON.parse(respuesta);
    if(res.status == "ok"){
      //se elimino correctamente el carrito, no decimos nada, pero mandamos los valores a 0
      pintaCarrito("",0,0);
    }else{
      errorCaja(res);
    }
  }).catch(errorServidor);
}

function calculaDescuento(){
  let descuento = document.getElementById("descuentoVenta").value;

  if(descuento > 0 && descuento < 101){
    //para hacer este calculo lo tendremos que realizar directo en php
    let datos = new FormData();
    datos.append("porceDesc",descuento);
    enviaCaja(datos).then(function(respuesta){
      let res = JSON.parse(respuesta);
      if(res.status == "ok"){
        pintaTotales(res.data);
      }else{
        errorCaja(res);
      }
    }).catch(errorServidor);
  }else{
    //se quito el descuento, regresamos el total sin descuento
    document.getElementById("descuentoVenta").value = "";
    let suma = 0;
    document.querySelectorAll('#cantenidoProds [id^="subTotVenta"]').forEach(function(campo){
      suma += parseFloat(campo.innerText.replace(/[$,]/g,'')) || 0;
    });
    pintaTotales(suma);
  }
}

function metodoPago(campo){
  //tenemos 4 metodos de pago veremos cual esta seleccionado
  let campos = ["pagoEfectivo","pagoTarjeta","pagoTransferencia","pagoCredito"];
  for(let x = 0; x < campos.length; x++){
    let element = document.getElementById("img"+campos[x]);
    if(campos[x] == campo){
      element.classList.remove("grayScale");
    }else{
      //ponemos la clase grayscale y quitamos su monto, solo se permite un tipo de pago
      element.classList.add("grayScale");
      document.getElementById(campos[x]).value = "";
    }
  }//fin del for
  calculaCambio();
}

function calculaCambio(){
  //este metodo aplica unicamente al metodo de pago en efectivo
  let montopago = parseFloat(document.getElementById("pagoEfectivo").value.replace(/[$,]/g,''));
  let totalCobro = parseFloat(document.getElementById("totalCobroVenta").value);
  let cambio = 0;
  if(montopago > totalCobro){
    cambio = montopago - totalCobro;
  }
  document.getElementById("cambioLabel").innerHTML = "Cambio $"+cambio.toFixed(2);
}

let btnCobro = document.getElementById("btnCobroVenta");

btnCobro.addEventListener('click', function(){
  //antes de continuar preguntamos si estta seguro de procesar
  Swal.fire({
    title: 'Estas seguro de procesar el cobro?',
    text: 'No podras cancelar este ticket',
    icon: 'warning',
    animation: true,
    showDenyButton: true,
    allowOutsideClick: false,
    allowEscapeKey:false,
    confirmButtonText: "Cobrar",
    denyButtonText: "Regresar"
  }).then((result) => {
    if(result.isConfirmed){
      //procesamos la venta
      let datos = new FormData();
      datos.append("montoPagoEfe",document.getElementById("pagoEfectivo").value);
      datos.append("montoPagoTarjeta",document.getElementById("pagoTarjeta").value);
      datos.append("montoPagoTransferencia",document.getElementById("pagoTransferencia").value);
      datos.append("montoPagoCredito",document.getElementById("pagoCredito").value);
      datos.append("totalPago",document.getElementById("totalCobroVenta").value);
      datos.append("descuentoPago",document.getElementById("descuentoVenta").value);
      datos.append("ivaPago",document.getElementById("ivaVenta").value);
      datos.append("clienteVenta",document.getElementById("clienteVenta").value);
      datos.append("usuarioVenta",document.getElementById("vendedor").value);

      //mientras se procesa no se puede volver a cobrar
      btnCobro.disabled = true;
      Swal.fire({
        title: 'Procesando cobro...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: function(){ Swal.showLoading(); }
      });

      enviaCaja(datos).then(function(respuesta){
        let res = JSON.parse(respuesta);
        btnCobro.disabled = false;
        if(res.status == "ok"){
          //mandamos a imprimir el ticket
          let ticket = res.data;
          Swal.fire({
            title: 'Venta Registrada',
            text: 'Puede mandar a imprimir su ticket',
            icon: 'success'
          }).then(function(){
            window.open("../print.php?t="+ticket,"Impresion de Ticket");
            location.reload();
          })
        }else{
          errorCaja(res);
        }
      }).catch(function(){
        //no sabemos si el cobro se registro, por lo que se debe revisar antes de cobrar de nuevo
        btnCobro.disabled = false;
        Swal.fire(
          'Sin respuesta del servidor',
          'Se actualizara la caja. Si el carrito aparece vacio, la venta si se registro.',
          'error'
        ).then(function(){
          location.reload();
        })
      });
    }
  })
})


//-------- servicios listos para cobro: busqueda y orden por folio
let listaTrabCobro = document.getElementById('listaTrabCobro');
let filasTrabCobro = Array.from(listaTrabCobro.querySelectorAll('tr[onclick]'));
document.getElementById('numTrabCobro').innerHTML = filasTrabCobro.length;

document.getElementById('filtroTrabajo').addEventListener('input', function(){
  let texto = this.value.trim().toLowerCase();
  let visibles = 0;
  filasTrabCobro.forEach(function(fila){
    let coincide = fila.textContent.toLowerCase().includes(texto);
    fila.style.display = coincide ? '' : 'none';
    visibles += coincide ? 1 : 0;
  });
  document.getElementById('numTrabCobro').innerHTML = visibles;
});

function ordenaTrabajos(orden){
  //las filas llegan del servidor en orden ascendente
  let filas = orden == "desc" ? filasTrabCobro.slice().reverse() : filasTrabCobro;
  listaTrabCobro.append(...filas);
  document.getElementById('flechaFolio').innerHTML = orden == "desc" ? "&#9660;" : "&#9650;";
}

if(localStorage.getItem('ordenFolioCaja') == "desc"){
  ordenaTrabajos("desc");
}
document.getElementById('ordenaFolio').addEventListener('click', function(){
  let orden = localStorage.getItem('ordenFolioCaja') == "desc" ? "asc" : "desc";
  localStorage.setItem('ordenFolioCaja',orden);
  ordenaTrabajos(orden);
});

//-------- busqueda de clientes
let campoCliente = document.getElementById('buscarClienteCaja');
let resCliente = document.getElementById('resClienteCaja');
let esperaCliente;
campoCliente.addEventListener('input', function(){
  clearTimeout(esperaCliente);
  let texto = campoCliente.value.trim();
  if(texto.length < 2){
    resCliente.innerHTML = "";
    return;
  }
  esperaCliente = setTimeout(function(){
    let datos = new FormData();
    datos.append('buscarClienteCaja',texto);
    fetch('../includes/cajas.php',{
      method: 'POST',
      body: datos
    }).then(function(res){
      return res.json();
    }).then(function(res){
      if(texto != campoCliente.value.trim()){
        //ya se escribio otra cosa
        return;
      }
      resCliente.innerHTML = "";
      if(res.status != "ok" || res.data.length == 0){
        resCliente.innerHTML = "<span class='list-group-item'>Sin resultados</span>";
        return;
      }
      res.data.forEach(function(cliente){
        let opcion = document.createElement('button');
        opcion.type = 'button';
        opcion.className = 'list-group-item list-group-item-action py-1';
        opcion.textContent = cliente.nombreCliente+(cliente.telefonoCliente ? " - "+cliente.telefonoCliente : "");
        opcion.addEventListener('click', function(){
          let select = document.getElementById('clienteVenta');
          if(!select.querySelector('option[value="'+cliente.idClientes+'"]')){
            select.add(new Option(cliente.nombreCliente,cliente.idClientes));
          }
          select.value = cliente.idClientes;
          campoCliente.value = "";
          resCliente.innerHTML = "";
        });
        resCliente.appendChild(opcion);
      });
    }).catch(errorServidor);
  },300);
});


if(document.getElementById('modalAperturaDia')){
  //no se ha registrado el inicio del dia,
  //pero no lo activaremos hasta que el dispositivo este validado

  if(document.getElementById('dispositivoAutorizado').value == "si"){
    //el dispositivo esta autorizado, podemos continuar
    const myModal = new bootstrap.Modal('#modalAperturaDia',{
      keyboard: false,
      focus: true
    });
    const modalApertura = document.getElementById('modalAperturaDia');
    myModal.show(modalApertura);
  }else{
    //no esta autorizado, no hacemos nada, hasta que lo autoricen
  }

  


  let btnEnviar = document.getElementById('enviaApertura');  
  btnEnviar.addEventListener('click', function(){

    let observacion = document.getElementById('observMov').value;
    let montoInicio = document.getElementById('montoMov').value;
    var pasa = 0;
    
    if(observacion.length >= 5){
      //verificamos si el monto es 0
      // pasa = 1;
      if(montoInicio == "0" || montoInicio == "" || montoInicio == " "){
        //aqui debemos preguntar
        Swal.fire({
          title: 'Iniciar en ceros?',
          text: 'Estas seguro de aperturar el dia en ceros?',
          icon: 'warning',
          showDenyButton: true,
          allowOutsideClick: false,
          allowEscapeKey:false,
          confirmButtonText: "Iniciar en ceros",
          denyButtonText: "Cancenlar"
        }).then( (result) => {
          if(result.isConfirmed){
            enviarDatosAper();
          }else{
            pasa = 0;
          }
        })
      }else{
        enviarDatosAper();
      }

      
    }else{
      //debe tener una observacion valida
      Swal.fire(
        'Observacion faltante',
        'asegurate de indicar una observacion valida',
        'error'
      )
      pasa = 0;
    }

    function enviarDatosAper(){
      let datos = new FormData(document.getElementById('datosApertura'));
      enviaCaja(datos).then(function(respuesta){
        let res = JSON.parse(respuesta);
        if(res.status == "ok"){
          if(res.mensaje == "operationSuccess"){
            //se inserto el movimiento
            Swal.fire(
              'Apertura realizada',
              'Ya es posible comenzar a cajear, Suerte!',
              'success'
            ).then(function(){
              location.reload();
            })
          }else{
            //ya existe el movimiento
            Swal.fire(
              'Cuidado!',
              'Ya existe una apertura del dia, reporte a soporte',
              'error'
            )
          }
        }else{
          //error en la consulta de usuario
          let err = res.mensaje;
          Swal.fire(
            'Ha ocurrido un error',
            'Verificar: '+err,
            'error'
          )
        }
      }).catch(errorServidor);
    }

    
  })
}

function addTrabajo(trabajo){
  //funcion para agregar al carrito un metodo de cobro
  let datos = new FormData();
  datos.append('addTrabajoCobro',trabajo);
  enviaCaja(datos).then(respuestaCarrito).catch(errorServidor);
}

function modPreUnit(detalleVenta){
  //validamos la emprresa para ver si esta habilitada para modificar precios
  let empresa = document.getElementById('datotEmpresaCaja').value;
  if(empresa == "" || empresa == 7 || empresa == 1){
    //empresa con la funcion blokeada
    Swal.fire(
      'Funcion No habilitada',
      'Si cree que es un error, contacte al area de soporrte teccnico',
      'error'
    )
  }else{
    //se tiene permitido modificar precios
    let detalleVen = detalleVenta;
    let montoNuevo = 0;
    Swal.fire({
      title: 'Modificar Precio Unitario',
      input: 'number',
      showDenyButton: true,
      confirmButtonText: 'Modificar',
      denyButtonText: 'Cancelar',
      preConfirm: async(montoNuevoInput) => {
        montoNuevo = montoNuevoInput;
        // console.log(montoNuevo);
      },
      allowOutsideClick: () => !Swal.isLoading()
    }).then((result)=>{
      if(result.isConfirmed){
        //se manda la modificacion
        let datos = new FormData;
        datos.append('detalleUpdateCaja',detalleVen);
        datos.append('montoUpdateDetalle',montoNuevo);

        enviaCaja(datos).then(function(respuesta){
          let res = JSON.parse(respuesta);
          if(res.status == "ok"){
            //proceso completo
            location.reload();
          }else{
            errorCaja(res);
          }
        }).catch(errorServidor);
      }
    })
  }
}
