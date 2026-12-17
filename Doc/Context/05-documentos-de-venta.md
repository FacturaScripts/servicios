# Documentos de venta y API

Desde un servicio se generan presupuestos, albaranes y facturas de cliente con los trabajos pendientes. Se puede hacer
desde la ficha o desde la API.

## Cómo es hoy

- `Lib/ServiceToInvoice.php` tiene tres métodos públicos: `estimation()`, `deliveryNote()` e `invoice()`. Cada uno:
  1. abre una transacción y crea el documento con cliente, agente, almacén, empresa, usuario, `idservicio` e
     `idproyecto` (si el servicio y el documento tienen esa columna);
  2. añade una línea de cabecera del servicio (`addLineService`) con cantidad 0 y los datos que pidan los ajustes
     `document_*` (máquinas, fechas, descripción, material, solución, observaciones). Solo se guarda si se añadió algo;
  3. añade una línea por cada trabajo con la acción correspondiente (5, 3 o 1) y lo pasa a su estado final (6, 4 o 2);
  4. recalcula el documento y confirma. Si no hay trabajos o algo falla, `rollback`.
  Cada paso admite extensiones con `pipe` (`estimation`, `deliveryNote`, `invoice`, `lineService`, `lineWork`).
- `ServiceToInvoice::generated()` devuelve los documentos creados en la petición; `clear()` los reinicia.
- La ficha (`EditServicioAT`) expone los botones `make-estimation`, `make-delivery-note` y `make-invoice`. Antes de
  generar, `loadServiceToGenerate()` valida permiso de actualización, token del formulario, propietario de los datos y
  que el servicio sea editable.
- `Controller/ApiServiciosAT.php` añade a la API 3 dos recursos, registrados en `Init::init()`:
  `POST /api/3/generarDocumentoServicioAT` (`idservicio`, `tipo`: presupuesto, albaran o factura) y
  `POST /api/3/calcularHorasTrabajoAT` (`idtrabajo`); ambos aceptan también `PUT`. Rechazan servicios no editables y
  devuelven los avisos del proceso como mensaje de error (HTTP 422). Sus errores usan el formato de los endpoints
  propios del core (`{"status":"error","message":...}`, mensaje traducido), no el `{"error":...}` de los recursos CRUD.
- `Mod/SalesHeaderHTMLMod.php` muestra en los documentos de venta el código del servicio y un botón «Servicio».
- Las extensiones `ListPresupuestoCliente`, `ListPedidoCliente`, `ListAlbaranCliente` y `ListFacturaCliente` añaden el
  filtro por servicio. `Extension/Table/pedidoscli.xml` añade `idservicio` a los pedidos (antes faltaba y el filtro de
  pedidos fallaba con «Unknown column»), así que el servicio se conserva al convertir presupuesto, pedido, albarán y
  factura; `Extension/Table/lineaspedidoscli.xml` conserva `idtrabajo` en sus líneas. Por esa clave ajena,
  `ServicioAT::install()` ya no crea `PedidoCliente` (lo crea `Init::update()` después de `serviciosat`).
- `Extension/Controller/EditCliente.php` añade pestañas de servicios y máquinas del cliente; `EditProducto.php`, los
  trabajos que usan el producto.
- `Extension/Controller/CopyModel.php` copia un servicio con sus trabajos, permitiendo cambiar cliente y textos.
  El buscador de cliente de `View/CopyServicioAT.html.twig` es el mismo autocompletado que el de
  `Core/View/CopyModel.html.twig` (pinta cada resultado con `widgetAutocompleteRenderItem()` de `WidgetAutocomplete.js`:
  nombre a la izquierda y código a la derecha); el script está copiado, así que si el core lo cambia hay que traerlo.

## Por qué

- El código para generar líneas se separó para reutilizarlo en albaranes y presupuestos (`4a60401`, 2022).
- El documento guarda `idtrabajo` en cada línea desde 2025 (`437966f`); los pedidos lo perdían al convertir un
  presupuesto y se añadió la columna (`ac6af92`). Ver [Decisión 0004](Decisiones/0004-idtrabajo-en-lineas.md).
- Los endpoints de la API salieron en noviembre de 2026 porque estas acciones solo existían como botones (`f3713c6`).
  Ver [Decisión 0005](Decisiones/0005-api-de-acciones.md).
- Las acciones de la ficha validan token y propietario tras una revisión de seguridad (`43d18f5`, `e20a380`).

## Al cambiarlo

- Mantén la misma validación en la ficha y en la API (permisos, editable).
- Los tres métodos de `ServiceToInvoice` son casi idénticos: un cambio en uno suele ir en los tres. No se han unido en
  uno solo porque difieren en la clase del documento, la acción de los trabajos y el estado al que pasan, y son puntos
  de extensión de otros plugins. `recalculate()` llama una sola vez a `Calculator::calculate()` (antes lo hacía dos).
- Probar con y sin el plugin Proyectos, y la conversión presupuesto, pedido, albarán y factura
  (`Test/main/TrabajoAtTest.php`).
