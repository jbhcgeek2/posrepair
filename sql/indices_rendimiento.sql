-- Indices para agilizar caja, trabajos y reportes de postrepair.
-- Se ejecuta una sola vez en la base de datos (phpMyAdmin > Importar).
-- No modifica ni elimina informacion. Se puede ejecutar de nuevo sin problema.
-- Recomendado: ejecutarlo fuera del horario de venta y con un respaldo previo.

CREATE INDEX IF NOT EXISTS idx_movcajas_usuario_fecha ON MOVCAJAS (usuarioMov, fechaMovimiento);
CREATE INDEX IF NOT EXISTS idx_movcajas_empresa_fecha ON MOVCAJAS (empresaMovID, fechaMovimiento);
CREATE INDEX IF NOT EXISTS idx_dispositivos_usuario ON DISPOSITIVOS (usuarioID, diviceID);
CREATE INDEX IF NOT EXISTS idx_trabajos_empresa_estatus ON TRABAJOS (empresaID, estatusTrabajo, fechaCobro);
CREATE INDEX IF NOT EXISTS idx_trabajos_empresa_fecha ON TRABAJOS (empresaID, fechaTrabajo);
CREATE INDEX IF NOT EXISTS idx_trabajos_empresa_termino ON TRABAJOS (empresaID, fechaTermino);
CREATE INDEX IF NOT EXISTS idx_trabajos_empresa_folio ON TRABAJOS (empresaID, numTrabajo);
CREATE INDEX IF NOT EXISTS idx_ventas_empresa_fecha ON VENTAS (empresaID, fechaVenta);
CREATE INDEX IF NOT EXISTS idx_ventas_usuario_fecha ON VENTAS (usuarioID, fechaVenta);
CREATE INDEX IF NOT EXISTS idx_detalleventa_trabajo ON DETALLEVENTA (trabajoID);
CREATE INDEX IF NOT EXISTS idx_detalleventa_carrito ON DETALLEVENTA (usuarioVenta, ventaID);
CREATE INDEX IF NOT EXISTS idx_detalleventa_venta ON DETALLEVENTA (ventaID, sucursalID, subtotalVenta);
CREATE INDEX IF NOT EXISTS idx_detallechip_codigo ON DETALLECHIP (codigoChip);
CREATE INDEX IF NOT EXISTS idx_detallechip_producto ON DETALLECHIP (productoID, sucursalID, estatusChip);
CREATE INDEX IF NOT EXISTS idx_articulosucursal_articulo ON ARTICULOSUCURSAL (articuloID, sucursalID);
CREATE INDEX IF NOT EXISTS idx_articulos_empresa_codigo ON ARTICULOS (empresaID, codigoProducto);
CREATE INDEX IF NOT EXISTS idx_usuarios_username ON USUARIOS (userName);
CREATE INDEX IF NOT EXISTS idx_detalleingreso_fecha ON DETALLEINGRESO (sucursalID, fechaMov);
CREATE INDEX IF NOT EXISTS idx_detalletrabajo_trabajo ON DETALLETRABAJO (trabajoID);
CREATE INDEX IF NOT EXISTS idx_detalletrabajo_fecha ON DETALLETRABAJO (empresaID, fechaMovimiento);
