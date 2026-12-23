El plugin no se queda en el menú de servicios: también añade pestañas a la ficha del cliente y del producto, un filtro en los listados de documentos de venta y un acceso directo al servicio desde los documentos que salen de él. Así puedes ir de un cliente a sus servicios, de un producto a los trabajos que lo usan y de una factura al servicio que la originó.

## 👤 Máquinas y servicios de un cliente

Abre un cliente desde el **menú Ventas** → **Clientes**. Además de sus pestañas habituales, verás **Máquinas** (1) y **Servicios** (2).

![Ficha de un cliente con la pestaña Máquinas marcada con el 1 y la pestaña Servicios con el 2](../Assets/servicios-en-clientes-y-ventas/01-pestanas-del-cliente.png)

- **Servicios** lista todos los servicios del cliente, con sus datos principales. Pulsa uno para abrirlo.

![Pestaña Servicios de un cliente con la lista de sus servicios](../Assets/servicios-en-clientes-y-ventas/02-servicios-del-cliente.png)

- **Máquinas** lista los equipos del cliente. Pulsa uno para ver su ficha y su historial de servicios, como se explica en [Cómo gestionar las máquinas de los clientes](maquinas.md).

![Pestaña Máquinas de un cliente con la lista de sus equipos](../Assets/servicios-en-clientes-y-ventas/03-maquinas-del-cliente.png)

## 📦 Trabajos que usan un producto

En la ficha de un producto (**menú Almacén** → **Productos**) aparece la pestaña **Servicios** (1). Muestra los trabajos de servicio que llevan como referencia alguna de las variantes del producto, para que sepas en qué servicios se ha usado.

![Ficha de un producto con la pestaña Servicios marcada con el 1 y la lista de trabajos que lo usan](../Assets/servicios-en-clientes-y-ventas/04-trabajos-del-producto.png)

## 🔎 Filtrar los documentos de venta por servicio

Los listados de **Presupuestos**, **Pedidos**, **Albaranes** y **Facturas** de cliente tienen el filtro **Servicio** (1). Empieza a escribir el código de un servicio, elígelo en la lista y el listado muestra solo los documentos generados desde él. Los pedidos no se generan desde el servicio, pero si conviertes en pedido un presupuesto que sí viene de un servicio, el pedido (y lo que salga de él) conserva el servicio.

![Listado de facturas de cliente con el filtro Servicio marcado con el 1](../Assets/servicios-en-clientes-y-ventas/05-filtro-servicio-en-facturas.png)

Es la forma más rápida de saber qué se ha facturado de un servicio o de comprobar que no se ha generado un documento dos veces. Para generarlos, mira [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md).

## 🔗 Volver al servicio desde un documento

Los presupuestos, albaranes y facturas generados desde un servicio, y los pedidos que salen de ellos al convertirlos, recuerdan de cuál vienen:

1. Abre el documento. En su cabecera aparece el botón amarillo **Servicio** (1).
2. Púlsalo para abrir directamente el servicio.

![Cabecera de un albarán con el botón Servicio marcado con el 1](../Assets/servicios-en-clientes-y-ventas/06-boton-servicio-en-el-documento.png)

También puedes ver el código del servicio en la ventana **Detalle** del documento, en el campo **Servicio**: es un enlace que abre el servicio, y no se puede cambiar desde ahí.

![Ventana Detalle de un documento con el campo Servicio marcado](../Assets/servicios-en-clientes-y-ventas/07-detalle-con-el-servicio.png)

## ✍️ Firmar una orden de reparación o un contrato

Con el plugin **FirmarDocumentos** (versión 2.0 o superior), la ficha del servicio tiene la pestaña **Firma**, desde la que envías plantillas legales al cliente.

1. En **Informes → Firmas → Plantillas**, pulsa **Ejemplos**. Se crean, entre otras, **Orden de reparación** y **Contrato de servicios o mantenimiento**.
2. Completa las partes marcadas con **[COMPLETAR**, revisa el texto con tu asesor y activa la plantilla.
3. Abre el servicio, entra en **Firma**, pulsa **Enviar una plantilla** y elige la orden de reparación. El contrato lo puedes enviar desde la ficha del cliente.

Cuando el cliente firme, marca los datos que quieras conservar y pulsa **Aplicar los marcados**: la avería se guarda en la descripción del servicio, los accesorios en el material y el teléfono en su teléfono. Si el servicio está cerrado, no se modifica.

## Ver también

- [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md)
- [Cómo gestionar las máquinas de los clientes](maquinas.md)
- [Cómo hacer una orden de servicio](crear-servicio.md)
