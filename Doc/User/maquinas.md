Máquina es aquello que se va a instalar, reparar o mantener: en un taller de coches, el coche; en una tienda de informática, el portátil o la impresora. Si registras la matrícula o el número de serie como una máquina, después puedes buscarla y ver todos los servicios que ha tenido.

## 📋 Ver las máquinas

Entra en el **menú Ventas** → **Servicios** y abre la pestaña **Máquinas** (1). Verás el código, el nombre, la descripción, el número de serie, la referencia, el fabricante, el cliente, la fecha de alta y si está activa. Pulsa **Nuevo** (2) para registrar una máquina.

![Pestaña Máquinas del listado de servicios con la pestaña y el botón Nuevo marcados](../Assets/maquinas/01-listado-maquinas.png)

Para encontrar una máquina, escribe en **Buscar**: el programa mira en el código, el nombre, el número de serie, la referencia y la descripción. Puedes ordenar la lista por **Código**, **Fecha**, **Nombre** o **Referencia**, y pulsar **Filtros** para acotarla:

- **Fecha**: por el periodo en que se dio de alta.
- El desplegable de estado, con las opciones **Todos**, **Solamente activos** e **Inactivo**.
- **Fabricante**, **Cliente** y **Agente**.

![Filtros de la lista de máquinas](../Assets/maquinas/02-filtros-maquinas.png)

## ➕ Registrar una máquina

1. En la pestaña **Máquinas**, pulsa **Nuevo**.
2. Rellena los datos de la máquina (ver más abajo).
3. Pulsa **Guardar**.

La ficha de la máquina tiene estos campos:

![Ficha de una máquina con sus campos numerados y la lista de servicios al pie](../Assets/maquinas/04-ficha-maquina.png)

- **Nombre** (1): cómo la reconoces, por ejemplo «Portátil de oficina» o la matrícula del coche. Es obligatorio: sin nombre la máquina no se guarda.
- **Número de Serie** (2): su número de serie o bastidor.
- **Referencia** (3): una referencia de hasta 30 caracteres, por ejemplo la de tu catálogo.
- **Fabricante** (4): el fabricante, de la lista de fabricantes del programa. Pulsa su título para abrir la lista de fabricantes.
- **Descripción** (5): lo que quieras recordar de ella.
- **Fecha**: el día de alta; por defecto, hoy.
- **Cliente** (6): el cliente propietario. Puedes dejarlo vacío para máquinas que no son de nadie en concreto.
- **Agente** (7): el agente comercial relacionado con la máquina.
- **Activo** (8): si la máquina se puede usar en servicios nuevos (ver [Máquinas activas e inactivas](#máquinas-activas-e-inactivas)).

Debajo de los datos, la lista de **Servicios** (9) muestra todos los servicios en los que se ha usado la máquina, incluidos los que la tienen como segunda, tercera o cuarta máquina. Puedes buscar en ella por código, descripción u observaciones, y pulsar un servicio para abrirlo.

También puedes verlos desde el listado de servicios: en las pestañas de servicios abiertos y cerrados, el filtro **Máquina** muestra los servicios que tienen esa máquina en cualquiera de sus cuatro posiciones.

⚠️ No se puede eliminar una máquina que esté en algún servicio. Si ya no la atiendes, desactívala.

## ⚡ Crear una máquina al crear el servicio

No hace falta salir del asistente de nuevo servicio. Tras elegir el cliente, la lista de máquinas incluye el botón **Nueva máquina** (1) (ver [Cómo hacer una orden de servicio](crear-servicio.md)):

![Asistente de nuevo servicio con la lista de máquinas del cliente y el botón Nueva máquina marcado](../Assets/maquinas/06-asistente-maquinas-activas.png)

En el formulario indica el **Nombre** (1, obligatorio), el **Número de Serie**, el **Fabricante** y la **Descripción**, y pulsa **Guardar** (2). La máquina queda registrada a nombre del cliente elegido y se usa en el servicio que se está creando.

![Formulario de nueva máquina del asistente con el nombre y Guardar marcados](../Assets/maquinas/07-asistente-nueva-maquina.png)

Esta forma de crearla no pide la referencia ni el agente; puedes añadirlos después desde la ficha de la máquina.

## 🔌 Máquinas activas e inactivas

Una máquina inactiva se conserva con todo su historial, pero ya no se puede elegir en servicios nuevos. Para desactivarla, desmarca **Activo** en su ficha y pulsa **Guardar**. Esto cambia:

- El asistente de nuevo servicio no la ofrece en la lista de máquinas del cliente y no permite crear servicios con ella.
- En la ficha de un servicio, el campo **Máquina** solo ofrece máquinas activas.
- Los servicios que ya la tenían la conservan.

En el listado, la columna **Activo** muestra **Si** o **No**. Para ver solo las desactivadas, elige **Inactivo** en el filtro de estado.

![Listado de máquinas filtrado por Inactivo, con el filtro marcado](../Assets/maquinas/03-maquinas-inactivas.png)

Para volver a usarla, marca de nuevo **Activo**.

## 👤 Las máquinas de un cliente

En la ficha de un cliente, la pestaña **Máquinas** (1) lista las máquinas que tiene registradas, con las mismas columnas y búsqueda que el listado general (sin la columna del cliente) y los filtros de fecha, fabricante y agente.

![Pestaña Máquinas de la ficha de un cliente](../Assets/maquinas/05-maquinas-en-cliente.png)

Junto a ella, la pestaña **Servicios** muestra los servicios de ese cliente.

## Ver también

- [Cómo hacer una orden de servicio](crear-servicio.md)
- [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md)
- [Servicios desde clientes, productos y documentos de venta](servicios-en-clientes-y-ventas.md)
