Los **trabajos** son los partes de trabajo de un servicio: cada intervención, cada jornada de un técnico o cada producto que usas o quieres cobrar. Cuando terminas, el servicio genera con ellos un presupuesto, un albarán o una factura de cliente, sin que tengas que volver a escribir nada.

Cada trabajo lleva una **acción** que decide en qué documento acaba. Así, en un mismo servicio puedes presupuestar unos trabajos, albaranar otros y dejar sin cobrar los que no sean facturables.

## 📝 Añadir un trabajo

1. Abre el servicio desde el **menú Ventas** → **Servicios** y entra en la pestaña **Trabajo** (1).
2. Pulsa **Añadir** (2) para abrir un trabajo nuevo.

![Pestaña Trabajo de un servicio, con la pestaña marcada con el 1 y el botón Añadir con el 2](../Assets/trabajos-y-facturacion/01-pestana-trabajo.png)

3. Rellena los datos del trabajo (se explican debajo) y pulsa **Guardar**.

Cada trabajo se muestra en su propia tarjeta, del más reciente al más antiguo, y la pestaña indica cuántos hay. Para cambiar uno, modifica su tarjeta y pulsa **Guardar**; para quitarlo, pulsa **Eliminar**. Cada alta o cambio queda anotado en la pestaña **Historial** del servicio, y el **Neto** del servicio suma el precio por la cantidad de todos sus trabajos.

### 🕘 Fechas y datos del parte

- **Desde** (1) y **Hora inicio** (2): cuándo empezó el trabajo. Son obligatorios y, en un trabajo nuevo, se rellenan con el día y la hora actuales.
- **Hasta** (3) y **Hora fin** (4): cuándo terminó. Puedes dejarlos vacíos mientras el trabajo siga en marcha.
- **Usuario** (5) y **Agente** (6): quién lo realiza. En un trabajo nuevo se copian del servicio.
- **Observaciones** (7): notas internas sobre el trabajo.

![Datos del parte de trabajo, con las fechas, las horas, el usuario, el agente y las observaciones marcados del 1 al 7](../Assets/trabajos-y-facturacion/02-fechas-y-datos-del-trabajo.png)

### 💶 Qué se factura

En el grupo **Factura** indicas lo que se cobra y qué se hace con ello:

- **Referencia** (1): el producto o servicio del catálogo, si el trabajo usa uno. Pulsa **Seleccionar** para buscarlo.
- **Descripción** (2): el texto de la línea del documento. Es opcional: si no escribes nada y hay referencia, se usa la descripción del producto.
- **Cantidad** (3): unidades o, si cobras por tiempo, horas. En un trabajo nuevo vale 1.
- **Precio** (4): el precio unitario. Es opcional: si lo dejas vacío y hay referencia, se usa el precio que tendría ese producto en un presupuesto del cliente del servicio.
- **Dto.**: el porcentaje de descuento del trabajo. Se resta del neto del servicio y pasa a la línea del documento que se genere.
- **Acción** (5): qué documento generará el trabajo (ver la sección siguiente).

El botón **Calcular horas** (6) rellena la cantidad a partir de las fechas y las horas.

![Grupo Factura de un trabajo, con la referencia, la descripción, la cantidad, el precio, la acción y el botón Calcular horas marcados del 1 al 6](../Assets/trabajos-y-facturacion/03-grupo-factura-del-trabajo.png)

### ⏱️ Calcular las horas trabajadas

Si cobras por horas, no hace falta que hagas la cuenta:

1. Rellena **Desde**, **Hora inicio**, **Hasta** y **Hora fin** del trabajo y pulsa **Guardar**.
2. Pulsa **Calcular horas** en la misma tarjeta.

El programa sustituye la **Cantidad** por los días completos entre las dos fechas multiplicados por 24, más la diferencia entre las dos horas. Un trabajo del 3 de diciembre de 09:00 a 11:30 queda en 2,5 horas (1). Si falta una fecha o una hora, esa parte cuenta como 0. Usa los datos ya guardados del trabajo, por eso conviene guardar antes.

![Trabajo con la cantidad calculada, 2,5, marcada con el 1](../Assets/trabajos-y-facturacion/04-calcular-horas.png)

## 🎯 La acción de cada trabajo

El campo **Acción** decide qué pasa con el trabajo cuando generas los documentos del servicio:

- **No hacer nada**: el trabajo no va a ningún documento.
- **Hacer factura**, **Hacer albarán** y **Hacer presupuesto**: el trabajo queda pendiente de incluirse en ese documento.
- **Facturado**, **Albarán** y **Presupuesto**: el trabajo ya se incluyó en un documento de ese tipo. Los pone el programa al generarlo; solo hay que elegirlos a mano para marcar como ya cobrado un trabajo que facturaste por otra vía.

La acción inicial de un trabajo nuevo la eliges en **menú Administrador** → **Servicios**, en el campo **Acción para nuevos trabajos**; por defecto es **Hacer factura**. Está explicado en [Configuración de Servicios](configuracion.md).

## 🧾 Generar el presupuesto, el albarán o la factura

Los tres documentos se generan igual, desde su pestaña en el servicio. Como ejemplo, el presupuesto:

1. Abre la pestaña **Presupuestos** (1) del servicio.
2. Pulsa el botón de color amarillo (2). En pantalla se acorta como **Hacer pr...** y su nombre completo, **Hacer presupuesto**, aparece al dejar el ratón encima.

![Pestaña Presupuestos de un servicio, con la pestaña marcada con el 1 y el botón Hacer presupuesto con el 2](../Assets/trabajos-y-facturacion/05-pestana-presupuestos.png)

3. Confirma en la ventana **Hacer presupuesto** pulsando **Confirmar** (3).

![Ventana de confirmación de Hacer presupuesto, con el botón Confirmar marcado con el 3](../Assets/trabajos-y-facturacion/06-confirmar-presupuesto.png)

El programa avisa con **Registro actualizado correctamente.** y el documento aparece en la lista de la pestaña.

![Pestaña Presupuestos del servicio con el presupuesto recién generado en la lista](../Assets/trabajos-y-facturacion/07-presupuesto-generado.png)

Para el albarán usa la pestaña **Albaranes** y el botón **Hacer albarán**; para la factura, la pestaña **Facturas** y el botón **Hacer factura**.

![Pestaña Albaranes del servicio con el albarán generado](../Assets/trabajos-y-facturacion/08-albaran-generado.png)

![Pestaña Facturas del servicio con la factura generada](../Assets/trabajos-y-facturacion/09-factura-generada.png)

### Qué incluye cada documento

- **Solo los trabajos con la acción correspondiente**: el presupuesto lleva los trabajos con **Hacer presupuesto**, el albarán los de **Hacer albarán** y la factura los de **Hacer factura**. Todos entran en un único documento de cada pulsación.
- Cada trabajo se convierte en una línea con su referencia, descripción, cantidad, precio y descuento. Después, el trabajo pasa a **Presupuesto**, **Albarán** o **Facturado**, de modo que no se vuelve a incluir en otro documento del mismo tipo.
- El documento se crea para el cliente del servicio y con su agente, su almacén y su empresa, y queda enlazado al servicio: lo verás en la lista de su pestaña y, dentro del documento, con el botón **Servicio** (se explica en [Servicios desde clientes, productos y documentos de venta](servicios-en-clientes-y-ventas.md)).
- Si el servicio no tiene trabajos con esa acción, el programa avisa con **No hay trabajos para incluir en presupuesto**, **No hay trabajos para incluir en albarán** o **No hay trabajos para facturar**, y no crea nada.

![Aviso No hay trabajos para facturar sobre la pestaña Facturas de un servicio sin trabajos pendientes de facturar](../Assets/trabajos-y-facturacion/12-sin-trabajos-que-incluir.png)

### La línea inicial con los datos del servicio

Además de los trabajos, el documento puede empezar con una línea de cantidad 0 y sin impuestos que resume el servicio: empieza con **Servicio: ** seguido del código y añade los datos que hayas activado. En el ejemplo, el albarán lleva esa línea (1), después la línea del trabajo (2) y, en la cabecera, el botón **Servicio** (3).

![Albarán generado, con la línea inicial del servicio marcada con el 1, la línea del trabajo con el 2 y el botón Servicio con el 3](../Assets/trabajos-y-facturacion/10-lineas-del-albaran.png)

Los datos de esa línea se eligen en **menú Administrador** → **Servicios**, en el grupo **Generar documento**, que muestra la descripción «Añade una línea al principio del documento con la información seleccionada»:

- **Añadir descripción** (1), **Añadir material**, **Añadir solución** y **Añadir observaciones**: copian esos textos del servicio, si los tiene.
- **Añadir fecha de inicio** y **Añadir fecha de fin**: la fecha más temprana de inicio y la más tardía de fin entre el servicio y sus trabajos.
- **Añadir máquina** (2): el nombre de cada máquina del servicio y su número de serie.

Si ninguna opción añade datos, el documento no lleva esa línea.

![Grupo Generar documento de la configuración, con Añadir descripción marcado con el 1 y Añadir máquina con el 2](../Assets/trabajos-y-facturacion/11-configuracion-generar-documento.png)

## 📦 Qué pasa con el stock

Los trabajos con referencia mueven el stock del producto, siempre que el producto controle stock:

- Con la acción **No hacer nada**, **Hacer factura** o **Hacer albarán**, al guardar el trabajo se descuenta su cantidad del **almacén del servicio**. Con **Hacer presupuesto** no se descuenta nada.
- Si cambias la cantidad, la referencia o la acción, o eliminas el trabajo, el stock se corrige solo.
- Al generar el albarán o la factura, el trabajo pasa a **Albarán** o **Facturado** y deja de descontar por sí mismo: desde ese momento mueve el stock el documento, como cualquier otro albarán o factura de cliente.
- Si prefieres que los trabajos nunca toquen el stock, marca **No controlar stock (en trabajos)** en **menú Administrador** → **Servicios**.
- Con el plugin StockAvanzado activado, cada trabajo que descuenta stock genera además un movimiento de stock, que puedes consultar en la pestaña **Movimientos** del producto, y se actualiza o desaparece cuando el trabajo cambia.

## 🔒 Servicios que ya no se pueden modificar

Los estados de servicio que no tienen marcada la opción **Editable** (por defecto, **Completado** y **Rechazado**) cierran el servicio: sus datos y sus trabajos se muestran bloqueados, la pestaña **Trabajo** pierde los botones **Añadir**, **Guardar** y **Eliminar**, y el servicio pasa a la pestaña **Cerrado** del listado.

![Pestaña Trabajo de un servicio completado, con el trabajo bloqueado y sin botones para guardarlo ni eliminarlo](../Assets/trabajos-y-facturacion/13-servicio-cerrado-trabajos.png)

En un servicio cerrado tampoco se pueden generar documentos: si pulsas **Hacer factura**, **Hacer albarán** o **Hacer presupuesto**, el programa responde **No tiene permiso para modificar**.

![Aviso No tiene permiso para modificar al intentar hacer una factura en un servicio completado](../Assets/trabajos-y-facturacion/14-servicio-cerrado-aviso.png)

⚠️ Si necesitas añadir o corregir un trabajo, cambia primero el estado del servicio a uno **Editable**, como **Pendiente** o **Procesando**; en un servicio cerrado el campo **Estado** sigue disponible. Los estados se explican en [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md).

## Ver también

- [Cómo hacer una orden de servicio](crear-servicio.md)
- [Cómo imprimir y enviar un servicio](imprimir-y-enviar.md)
- [Servicios desde clientes, productos y documentos de venta](servicios-en-clientes-y-ventas.md)
