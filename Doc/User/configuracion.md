Desde la pantalla de configuración decides cómo se numeran los servicios, qué acción llevan por defecto los trabajos nuevos, qué datos salen en el PDF y en el ticket de un servicio y qué información se añade a los documentos que se generan desde un servicio. En la misma pantalla están los estados, las prioridades, los tipos y las categorías.

## 📍 Dónde está

Ve al **menú Administrador** → **Servicios**.

![Menú Administrador con la opción Servicios marcada](../Assets/configuracion/01-menu-administrador-servicios.png)

La pantalla tiene cinco pestañas: **General**, **Estados**, **Prioridad**, **Tipo** y **Categorias**. Los ajustes de esta página están en **General**; el resto se explica en [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md) y en [Categorías y checks de servicios](categorias-y-checks.md).

⚠️ Los cambios de la pestaña **General** se guardan con el botón **Guardar**, que está arriba y abajo del formulario.

## 🔢 Código de los servicios

![Ajustes generales: patrón, longitud del número, acción para nuevos trabajos, saltar el paso de máquina y control de stock](../Assets/configuracion/02-ajustes-generales.png)

1. **Patrón**: define cómo se forma el código de cada servicio nuevo. Por defecto es `SER{ANYO}-{NUM}`, que genera códigos como `SER2026-21`.
2. **Longitud del número**: es el número de cifras al que se rellena con ceros la variable `{0NUM}`. Por defecto es 6 y el mínimo es 1.

El patrón admite estas variables:

- `{NUM}`: número del servicio (por ejemplo, 13).
- `{0NUM}`: número del servicio rellenado con ceros hasta la longitud indicada (por ejemplo, 000013).
- `{ANYO}`: año de la fecha del servicio (2026).
- `{ANYO2}`: los dos últimos dígitos del año (26).
- `{MES}`: mes con dos cifras (08).
- `{NOMBREMES}`: nombre del mes (Agosto).
- `{DIA}`: día con dos cifras (20).
- `{FECHA}`: fecha completa en formato día-mes-año (17-06-2026).
- `{HORA}`: hora del servicio.
- `{FECHAHORA}`: fecha y hora juntas.

Al final del patrón puedes añadir `|M` (todo en mayúsculas), `|m` (todo en minúsculas), `|P` (solo la primera letra en mayúscula) o `|T` (primera letra de cada palabra en mayúscula).

El código se genera una sola vez, cuando se crea el servicio: si cambias el patrón, los servicios que ya existen conservan su código. Dos servicios de la misma empresa no pueden tener el mismo código, así que incluye siempre `{NUM}` o `{0NUM}` en el patrón.

## ✅ Comportamiento de los trabajos y de las altas

Debajo del patrón hay tres ajustes más (3, 4 y 5 en la imagen anterior):

3. **Acción para nuevos trabajos**: es el valor que lleva el campo **Acción** al añadir un trabajo a un servicio. Puedes elegir **No hacer nada**, **Hacer factura**, **Facturado**, **Hacer albarán**, **Albarán**, **Hacer presupuesto** o **Presupuesto**. Por defecto es **Hacer factura**. Cada trabajo se puede cambiar después; en [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md) se explica qué hace cada opción.
4. **Saltar el paso de máquina al crear servicios**: si la marcas, al elegir el cliente en el asistente de **Nuevo servicio** el servicio se crea directamente, sin pasar por la lista de máquinas. Si no la marcas, después de elegir el cliente el asistente muestra sus máquinas, con los botones **Ninguna máquina** y **Nueva máquina**, así que también puedes crear el servicio sin máquina. Más información en [Cómo hacer una orden de servicio](crear-servicio.md).
5. **No controlar stock (en trabajos)**: si la marcas, los trabajos con referencia de producto no descuentan stock del almacén. Si no la marcas, un trabajo con referencia de un producto que controla stock descuenta su cantidad cuando su acción es **No hacer nada**, **Hacer factura** o **Hacer albarán**, y la devuelve si cambias la acción o eliminas el trabajo.

## 🖨️ Imprimir PDF

Esta sección controla qué datos salen al imprimir o enviar por correo el PDF de un servicio. Se aplica tanto al PDF del programa como al del plugin PlantillasPDF, si lo tienes instalado.

![Sección Imprimir PDF con el texto del pie y las casillas de datos a imprimir](../Assets/configuracion/03-imprimir-pdf.png)

1. **Texto pie de página**: texto que se imprime al final del PDF (condiciones de reparación, plazos de recogida, etc.).
2. Las casillas deciden qué datos se imprimen: **Imprimir información de la máquina**, **Imprimir observaciones**, **Imprimir descripción**, **Imprimir materiales**, **Imprimir solución**, **Imprimir agente**, **Imprimir asignado** e **Imprimir trabajos**. Cada dato solo sale si el servicio lo tiene rellenado.
3. Con **Imprimir trabajos** marcada, las casillas **Imprimir referencia de trabajos**, **Imprimir descripción de trabajos**, **Imprimir cantidad de trabajos**, **Imprimir precio de trabajos** e **Imprimir horas de trabajos** añaden esas columnas a la tabla de trabajos. Las horas son las mismas que calcula el botón **Calcular horas** del trabajo. Si **Imprimir trabajos** está desmarcada, esas casillas no tienen efecto.

Los datos del cliente, la fecha y la hora del servicio salen siempre. Por defecto están marcadas **Imprimir descripción**, **Imprimir materiales** e **Imprimir solución**; el resto, no.

## 🧾 Imprimir ticket

Sirve para imprimir el servicio en una impresora de tickets y requiere el plugin Tickets.

![Sección Imprimir ticket con el texto del pie y las casillas de datos a imprimir](../Assets/configuracion/04-imprimir-ticket.png)

Tiene las mismas opciones que el PDF, pero independientes: **Texto del pie del ticket** (1), las casillas de datos (2) y las de la tabla de trabajos (3). Puedes tener, por ejemplo, un PDF completo y un ticket reducido. Por defecto están marcadas **Imprimir descripción**, **Imprimir materiales** e **Imprimir solución**.

Cómo se imprime y se envía un servicio se explica en [Cómo imprimir y enviar un servicio](imprimir-y-enviar.md).

## 📄 Generar documento

Al crear una factura, un albarán o un presupuesto a partir de los trabajos de un servicio, el programa puede añadir al principio del documento una línea de texto con información del servicio. Esa línea no tiene cantidad ni impuesto, así que no cambia los totales.

![Sección Generar documento con las casillas de información a añadir](../Assets/configuracion/05-generar-documento.png)

Marca la información que quieres que lleve esa línea:

1. **Añadir descripción**, **Añadir material**, **Añadir solución** y **Añadir observaciones**: copian esos textos del servicio, si están rellenados.
2. **Añadir máquina**: añade el nombre de cada máquina del servicio y su número de serie.
3. **Añadir fecha de inicio** y **Añadir fecha de fin**: añaden la fecha más antigua de inicio y la más reciente de fin entre el servicio y sus trabajos.

La línea empieza con el texto «Servicio:» seguido del código del servicio. Si no marcas ninguna casilla, o las marcadas no tienen información que añadir, no se crea la línea.

## 🔐 Permisos y grupo Servicios

Al activar el plugin se crea un grupo de usuarios llamado **Servicios**, pensado para el personal que trabaja con órdenes de servicio sin ser administrador. Si ya existe, no se modifica.

![Permisos por página del grupo Servicios: Máquina, Nuevo servicio, Servicio y Servicios](../Assets/configuracion/06-grupo-servicios.png)

El grupo da acceso, con permiso para mostrar, modificar, importar, exportar y eliminar, a estas seis pantallas del **menú Ventas**:

1. **Categoría**: la ficha de una categoría de servicios, con sus checks.
2. **Historial**: la ficha de un mensaje del historial de un servicio.
3. **Máquina**: la ficha de una máquina.
4. **Nuevo servicio**: el asistente para crear servicios.
5. **Servicio**: la ficha de un servicio, con sus trabajos.
6. **Servicios**: el listado de servicios, con las pestañas **Abiertos**, **Cerrado**, **Trabajo** y **Máquinas**.

Las dos primeras se añaden también a los grupos ya creados al actualizar el plugin.

Para dar este acceso a un usuario:

1. Ve al **menú Administrador** → **Usuarios** y abre la pestaña **Grupos**.
2. Abre el grupo **Servicios** y entra en su pestaña **Usuarios**.
3. Añade el usuario.

El grupo no incluye la configuración de esta página (que está en el **menú Administrador**) ni el informe de servicios. Tampoco incluye los clientes, los productos ni los documentos de venta: si el usuario tiene que facturar o consultar clientes, dale también permiso en esas pantallas desde la pestaña **Reglas** del grupo, en **Permisos por página**. Los permisos del grupo se pueden cambiar a tu gusto; el programa solo añade los que falten al actualizar el plugin.

## Ver también

- [Cómo hacer una orden de servicio](crear-servicio.md)
- [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md)
- [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md)
