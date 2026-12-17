# 0009. Buscadores de cliente y máquina del alta como el modal del core

- Fecha: 2026-12-17
- Commits: «feat(servicios): buscadores de cliente y máquina del alta como el modal del core»
- Estado: vigente

## Contexto

El asistente de alta (`NewServicioAT`) usaba un autocompletado de jQuery UI para los clientes (solo por código y
nombre, sin resaltar nada) y la lista de máquinas no tenía buscador. Los documentos de venta del core, en cambio,
filtran el listado del modal de clientes mientras se escribe (`SalesController::findCustomerListAction()` y
`SalesModalHTML::renderCustomerList()`).

## Decisión

Los dos modales del alta copian ese funcionamiento:

- Usan `ModalListSearch.js` del core: al escribir, piden al servidor las filas HTML y sustituyen las de la tabla;
  con las flechas se cambia de fila y con intro se elige.
- `autocompleteCustomer` devuelve `NewServicioAT::renderCustomerList()`: mismo marcado que el core (nombre y razón
  social a la izquierda; CIF/NIF y código a la derecha; coincidencias en negrita), misma búsqueda (CIF/NIF, código,
  email, nombre, observaciones, razón social y teléfonos), sin clientes de baja, con el filtro de agente de
  `customerWhere()` y 50 resultados como máximo. Sin búsqueda, los 50 más recientes, con la misma caché por usuario que
  el core (`model-Cliente-sales-modal-<nick>`).
- `autocompleteMachine` devuelve `renderMachineList()` con el mismo formato: nombre y descripción a la izquierda,
  número de serie y referencia a la derecha. Primero las máquinas activas del cliente y después las activas sin
  cliente. El cliente va en la url del buscador (`machineSearch.url`), porque `ModalListSearch.js` solo envía `action`
  y `query`.

## Consecuencias

`SalesModalHTML::highlight()` y `customerWhere()` no se pueden reutilizar (son `protected`/`private`), así que están
replicados en el controlador: si el core cambia sus criterios, hay que llevarlos aquí.
