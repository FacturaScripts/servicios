# Servicios: contexto del equipo

Esta carpeta guarda **por qué el código es como es**: las decisiones que no se ven leyendo una sola clase, para que
todo el equipo y los agentes trabajen con el mismo contexto. Lee este índice y abre solo el tema o la decisión que
necesites.

Se puede dividir en tantos archivos y subcarpetas como haga falta; este índice dice qué hay en cada uno y se actualiza
en el mismo trabajo que cambia el código.

## Temas

- [`01-arquitectura.md`](01-arquitectura.md): piezas del plugin, qué extiende del core y qué hace `Init.php`.
- [`02-modelo-de-datos.md`](02-modelo-de-datos.md): tablas, modelos, estados de los trabajos y campos con significado.
- [`03-servicio-y-estados.md`](03-servicio-y-estados.md): alta, estados, historial y notificaciones de un servicio.
- [`04-trabajos-y-stock.md`](04-trabajos-y-stock.md): trabajos, descuento de stock y StockAvanzado.
- [`05-documentos-de-venta.md`](05-documentos-de-venta.md): generar presupuesto, albarán y factura, API y extensiones.
- [`06-impresion-y-configuracion.md`](06-impresion-y-configuracion.md): ajustes, PDF, correo, ticket e informe.
- [`07-puntos-delicados.md`](07-puntos-delicados.md): trampas conocidas y qué probar al cambiar.
- [`08-evolucion.md`](08-evolucion.md): etapas del plugin según su historial.

## Decisiones

- [`0001-stock-de-trabajos.md`](Decisiones/0001-stock-de-trabajos.md): descuento propio y movimientos con StockAvanzado.
- [`0002-dinamic-y-extensiones.md`](Decisiones/0002-dinamic-y-extensiones.md): clases Dinamic y puntos de extensión.
- [`0003-historial-atomico.md`](Decisiones/0003-historial-atomico.md): el cambio de estado exige su registro en el historial.
- [`0004-idtrabajo-en-lineas.md`](Decisiones/0004-idtrabajo-en-lineas.md): las líneas de documentos guardan su trabajo.
- [`0005-api-de-acciones.md`](Decisiones/0005-api-de-acciones.md): generar documentos y calcular horas por API.
- [`0006-maquinas-activas.md`](Decisiones/0006-maquinas-activas.md): máquinas activas e inactivas.
- [`0007-categorias-y-checks.md`](Decisiones/0007-categorias-y-checks.md): categorías con comprobaciones por servicio.
- [`0008-informe-condicional.md`](Decisiones/0008-informe-condicional.md): informe en `Controller/Informes`.
- [`0009-buscadores-del-alta.md`](Decisiones/0009-buscadores-del-alta.md): buscadores de cliente y máquina del alta como el core.
