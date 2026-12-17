Desde un servicio puedes sacar un PDF con la orden de trabajo, enviarlo por correo al cliente o, si usas el plugin Tickets, imprimirlo en una impresora de tickets. Los datos que salen en el PDF y en el ticket se eligen en la configuración, sin tocar cada servicio. Si usas el plugin PlantillasPDF, además puedes cambiar el aspecto del PDF y del correo.

## 🖨️ Imprimir el servicio en PDF

1. Abre el servicio desde el **menú Ventas** → **Servicios**.
2. Pulsa **Imprimir** (1). El PDF se abre en una pestaña nueva del navegador, listo para guardarlo o imprimirlo.

La flecha desplegable (2) junto al botón da más opciones: **Archivo Excel**, **Archivo CSV**, **Email** (3), **Ticket** (4, solo con el plugin Tickets), **Avanzado** y **Plantillas PDF** (5, solo con el plugin PlantillasPDF; sin él, esta opción se llama **Formatos de impresión**).

![Menú Imprimir de un servicio desplegado, con el botón Imprimir marcado con el 1, la flecha con el 2 y las opciones Email, Ticket y Plantillas PDF con el 3, el 4 y el 5](../Assets/imprimir-y-enviar/01-menu-imprimir.png)

### Qué lleva el PDF

De arriba abajo, el PDF contiene:

- La cabecera de la empresa y el código del servicio, con el texto **Servicio** delante.
- Una tabla con los datos del servicio y del cliente: fecha, hora, cliente, su NIF/DNI, la dirección y los dos teléfonos, y la fecha de **Garantía hasta** si el servicio la tiene. Si lo activas en la configuración, añade también el agente y el asignado.
- Las máquinas del servicio, con su nombre, número de serie y descripción.
- La descripción, el material, la solución y las observaciones del servicio. Cada bloque sale solo si el servicio tiene texto en ese campo y su opción está activada.
- Los trabajos, con **Desde**, **Hora inicio**, **Hasta**, **Hora fin** y **Observaciones**, y además la referencia, la descripción, la cantidad, el precio y las horas si están activados.
- El texto de pie de página que hayas escrito en la configuración.

### 🎨 Con el plugin PlantillasPDF

Si tienes activado el plugin PlantillasPDF, el botón **Imprimir** genera el PDF con la plantilla que hayas elegido en ese plugin. Los datos que salen son los mismos, elegidos con las mismas opciones de la configuración de servicios, pero con estas diferencias:

- El título es **Servicio** seguido del código, con el logotipo si lo has configurado en el plugin.
- La tabla de datos añade el estado, el usuario y el proyecto del servicio.
- La descripción, el material, la solución y las observaciones salen cada uno en su propia tabla, con el título en una barra de color.
- Las máquinas y los trabajos salen en tablas con el color de la plantilla.
- Cada página lleva el pie de página de la plantilla (por defecto, la numeración de páginas).

La plantilla se elige en **menú Administrador** → **Plantillas PDF**, o desde la opción **Plantillas PDF** (5) del menú de **Imprimir**. Ahí decides también el tamaño del papel, la orientación, los márgenes, la fuente, los colores y el logotipo, y todo ello se aplica a los PDF de servicio. Los formatos de impresión de ese plugin no se aplican a los servicios, y el botón **Previsualizar** muestra una factura de venta, no un servicio: para ver el resultado, pulsa **Imprimir** en el servicio.

## ✉️ Enviar el servicio por correo

El correo lleva el PDF del servicio adjunto: el mismo que obtienes con **Imprimir**, con la plantilla de PlantillasPDF si la usas. Antes de usarlo necesitas tener configurado el correo del programa.

1. Abre el servicio y pulsa la flecha (2) junto a **Imprimir**.
2. Elige **Email** (3).
3. Revisa el formulario de envío: **Para** (1) se rellena con el email del cliente, y **Desde** con tu correo de usuario. Escribe el **Asunto** (2) y el mensaje.
4. Comprueba que el PDF aparece como adjunto (3), con un nombre como `Servicio_<código>_mail_....pdf`.
5. Pulsa **Enviar** (4).

![Formulario de envío por correo, con el campo Para marcado con el 1, el Asunto con el 2, el adjunto con el 3 y el botón Enviar con el 4](../Assets/imprimir-y-enviar/02-enviar-correo.png)

⚠️ El asunto y el mensaje salen vacíos: escríbelos antes de enviar. Si el cliente no tiene email, rellena **Para** a mano.

## 🧾 Imprimir un ticket

El ticket sirve para dar al cliente un resguardo corto del servicio en una impresora de tickets. Solo está disponible si tienes instalado y activado el plugin Tickets y has añadido una impresora en **menú Administrador** → **Tickets**.

1. Abre el servicio y pulsa la flecha (2) junto a **Imprimir**.
2. Elige **Ticket** (4).
3. En **Formato** elige **Servicio**.
4. En **Nº de copias** indica cuántas quieres (de 1 a 10).
5. Pulsa el botón con el nombre de tu impresora, por ejemplo **TPV - Imprimir**.

El programa muestra el aviso **Enviando a la impresora** y te devuelve al servicio. La app de la impresora imprime el ticket en cuanto lo recibe. Si todavía no hay ninguna impresora, la pantalla avisa con **Ninguna impresora conectada o configurada.**

### Qué lleva el ticket

De arriba abajo, el ticket contiene:

- La cabecera: los datos de la empresa, el título **Servicio:** seguido del código y el texto de cabecera de la impresora.
- La fecha y la hora, la fecha de **Garantía hasta** si el servicio la tiene, y siempre el cliente y sus teléfonos, si los tiene. Con las opciones activadas, también el agente y el asignado.
- La descripción, el material, la solución y las observaciones, cada uno si el servicio tiene texto y su opción está activada.
- Las máquinas, con su nombre y número de serie, si **Imprimir información de la máquina** está marcada.
- Los trabajos, si **Imprimir trabajos** está marcada: de cada uno salen **Desde**, **Hora inicio**, **Hasta**, **Hora fin** y **Observaciones**, y además la referencia, la descripción, la cantidad, el precio y las horas si están activados.
- El pie: el texto de pie de la impresora y el **Texto del pie del ticket** de la configuración.

## ⚙️ Elegir qué datos se imprimen

Las opciones están en **menú Administrador** → **Servicios**, pestaña **General**, en dos grupos:

- **Imprimir PDF**: se aplica solo a los PDF de servicio, tanto con el PDF del programa como con el plugin PlantillasPDF.
- **Imprimir ticket**: se aplica a los tickets y exige tener el plugin Tickets.

En cada grupo escribes el texto del pie y marcas o desmarcas lo que quieres que salga. En el grupo **Imprimir PDF** tienes el campo **Texto pie de página** (1) y, debajo, las casillas **Imprimir información de la máquina**, **Imprimir observaciones**, **Imprimir descripción**, **Imprimir materiales**, **Imprimir solución**, **Imprimir agente**, **Imprimir asignado** e **Imprimir trabajos** (2). Si activas los trabajos, puedes elegir además qué columnas salen: **Imprimir referencia de trabajos**, **Imprimir descripción de trabajos**, **Imprimir cantidad de trabajos**, **Imprimir precio de trabajos** e **Imprimir horas de trabajos** (3).

El grupo **Imprimir ticket** tiene las mismas casillas y su propio campo **Texto del pie del ticket**.

![Grupo Imprimir PDF de la configuración, con el texto de pie de página marcado con el 1, Imprimir trabajos con el 2 e Imprimir precio de trabajos con el 3](../Assets/imprimir-y-enviar/03-configuracion-pdf.png)

Los cambios se aplican a todos los servicios, también a los que ya existen. Cada opción se explica con más detalle en [Configuración de Servicios](configuracion.md).

## Ver también

- [Configuración de Servicios](configuracion.md)
- [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md)
- [Avisos y notificaciones de servicios](notificaciones.md)
