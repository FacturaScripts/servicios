Una orden de servicio recoge un trabajo para un cliente: una instalación, una reparación o un mantenimiento. Se crea con un asistente de pocos pasos (almacén, cliente y máquina) y después se completa en su ficha, donde también se registran los trabajos, las categorías, los archivos y los documentos de venta.

## ➕ Crear un servicio paso a paso

1. Entra en el **menú Ventas** → **Servicios** y pulsa **Nuevo**.

![Listado de servicios con el botón Nuevo marcado](../Assets/crear-servicio/01-listado-servicios-nuevo.png)

2. Si tienes más de un almacén, elige el **Almacén** del que saldrán los materiales (aparece marcado el tuyo, agrupado por empresa) y pulsa **Continuar**. Con un solo almacén este paso se omite.

![Asistente: selector de almacén](../Assets/crear-servicio/02-asistente-almacen.png)

3. Elige el cliente. Escribe en **Buscar** para localizarlo por nombre, razón social, CIF/NIF, código, email o teléfono (1), o pulsa sobre él en la lista de clientes. La lista se filtra mientras escribes y marca en negrita lo que coincide; a la derecha de cada cliente salen su CIF/NIF y su código. Con las flechas cambias de cliente y con **Intro** eliges el marcado. Si el cliente no existe, pulsa **Nuevo cliente** (2). Con **Cambiar almacén** (3) vuelves al paso anterior.

![Asistente: búsqueda de cliente con la lista, el botón Nuevo cliente y Cambiar almacén marcados](../Assets/crear-servicio/03-asistente-cliente.png)

4. Elige la máquina del cliente (ver [Elegir la máquina](#elegir-la-máquina)).
5. El programa crea el servicio con la fecha y la hora actuales y con el estado, la prioridad y el tipo predeterminados, y abre su ficha para que lo completes.

⚠️ Si tu usuario solo puede ver sus propios datos, en la lista y en el buscador solo salen tus clientes. Para crear servicios hace falta permiso de acceso a la pantalla de nuevo servicio y permiso de modificación en la ficha del servicio; sin ellos, el programa te devuelve al listado de servicios.

### 🧑 Crear un cliente nuevo al vuelo

En el formulario de **Nuevo cliente** rellena el **Nombre** (obligatorio) (1) y, si quieres, el CIF/NIF, los teléfonos, el email y la dirección. Al escribir el **Código postal**, si está en la lista de códigos postales del país elegido, se rellenan solas la **Provincia** y la **Ciudad**; si el código es de varias ciudades, elige una de las que sugiere el campo. Pulsa **Guardar** (2) y el asistente continúa con ese cliente.

![Asistente: formulario de nuevo cliente con el nombre y Guardar marcados](../Assets/crear-servicio/04-asistente-nuevo-cliente.png)

Si ya existe otro cliente con el mismo CIF/NIF, el programa lo avisa («Ya existe un cliente con el CIF/NIF...») y te pregunta si quieres crearlo de todas formas. Para crear clientes necesitas permiso de modificación sobre los clientes.

### 🖥️ Elegir la máquina

Máquina es aquello que se va a instalar, reparar o mantener: el portátil, la impresora, el coche. Registrarla permite luego buscarla y ver todos sus servicios (más información en [Gestión de máquinas](maquinas.md)).

Qué ocurre después de elegir el cliente depende del ajuste **Saltar el paso de máquina al crear servicios**, que está en el **menú Administrador** → **Servicios**, pestaña **General** (ver [Configuración de Servicios](configuracion.md)):

- **Activado**: el servicio se crea directamente, sin máquina. Podrás añadirla después desde la ficha.
- **Desactivado**: el asistente muestra las máquinas activas del cliente. Si hay máquinas activas sin cliente, salen debajo, bajo el título **Máquinas sin cliente**.

Con el ajuste desactivado se ve esta pantalla:

![Asistente: lista de máquinas del cliente con los botones Ninguna máquina y Nueva máquina](../Assets/crear-servicio/05-asistente-maquinas.png)

1. Pulsa sobre una máquina de la lista para crear el servicio con ella (1). Si hay muchas, escribe en **Buscar** para filtrarlas por nombre, descripción, número de serie o referencia; igual que con los clientes, lo que coincide sale en negrita y a la derecha se ven el número de serie y la referencia.
2. **Ninguna máquina** (2) crea el servicio sin máquina.
3. **Nueva máquina** (3) abre un formulario para registrarla en ese momento y usarla en el servicio.

En el formulario de **Nueva máquina** indica el **Nombre** (1, obligatorio), el **Número de serie**, el **Fabricante** y la **Descripción**, y pulsa **Guardar** (2). La máquina queda asociada al cliente elegido. Si desmarcas **Activo**, la máquina se guarda pero el programa avisa de que no puede asignarse al servicio y este no se crea.

![Asistente: formulario de nueva máquina con el nombre y Guardar marcados](../Assets/crear-servicio/06-asistente-nueva-maquina.png)

Al crear el servicio solo se puede vincular una máquina. En la ficha puedes llegar a vincular hasta 4 (ver [Más de una máquina por servicio](#más-de-una-máquina-por-servicio)).

## 📋 La ficha del servicio

La ficha se abre al terminar el asistente, y también al pulsar un servicio en el listado. El título de la ventana muestra el código del servicio, que se genera con el patrón de la configuración. Estos son sus campos:

![Ficha de un servicio con sus campos numerados](../Assets/crear-servicio/07-ficha-servicio.png)

- **Cliente** (1): el cliente del servicio. Si lo cambias, el cambio queda en el historial.
- **Teléfono** y **Teléfono 2** (2): contacto para este servicio. Si los dejas vacíos, el programa copia los del cliente al guardar; si cambias de cliente y no has tocado los teléfonos, se actualizan con los del nuevo.
- **Máquina** (3): la máquina del servicio. Solo ofrece máquinas activas.
- **Fecha** y **Hora**: cuándo se registra el servicio.
- **Tipo**: el tipo de servicio. Solo se muestra si has creado alguno.
- **Estado** (4): en qué punto está el servicio. Los estados se gestionan en el **menú Administrador** → **Servicios** (ver [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md)).
- **Descripción** (5): el problema o el servicio que hay que hacer.
- **Material** (6): lo que deja el cliente, por ejemplo la funda del portátil.
- **Solución** (7): lo que se ha hecho para resolverlo, por ejemplo reemplazar la pantalla.
- **Observaciones** (8): notas internas, por ejemplo que la batería está en las últimas y hay que avisar al cliente.
- **Usuario** (9): quien registra el servicio; por defecto, tú.
- **Asignado** (10): el usuario que se encarga de hacerlo.
- **Agente** (11): el agente comercial relacionado con el servicio.
- **Almacén** (12): el almacén del que salen los materiales. Determina la empresa del servicio.
- **Prioridad** (13): la urgencia del servicio.
- **Neto** (14): el importe total de los trabajos. Se calcula solo y no se puede editar.
- **Garantía hasta**: la fecha hasta la que cubre la garantía de la reparación. Es opcional; si la rellenas, sale en el PDF y en el ticket del servicio.

Los cambios de estado, cliente, agente, asignado y usuario se anotan en la pestaña **Historial** y, según cómo tengas configurados los estados y las notificaciones, avisan por correo (ver [Notificaciones de servicios](notificaciones.md)).

Pulsa **Guardar** para conservar los cambios.

### Más de una máquina por servicio

La ficha incluye tres campos de máquina adicionales que vienen ocultos, hasta un total de 4 por servicio. Para mostrarlos:

1. Pulsa **Opciones** y elige **Servicio**.
2. En las tres filas **Máquina** que aparecen ocultas (1, 2 y 3), pulsa uno de los botones de alineación de la columna **Visualización**.
3. Pulsa **Guardar** y vuelve a la ficha.

![Opciones de la ficha con las tres filas de máquina ocultas marcadas](../Assets/crear-servicio/09-columnas-maquinas.png)

El servicio aparece después en la pestaña de servicios de cada una de sus máquinas.

## 🗂️ Las pestañas de la ficha

Debajo del título hay una pestaña por cada parte del servicio:

![Pestañas de la ficha de un servicio numeradas](../Assets/crear-servicio/08-pestanas-ficha.png)

1. **Servicio**: los campos que acabas de ver.
2. **Trabajo**: los partes de trabajo y los productos del servicio. Se explican en [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md).
3. **Categorias**: las categorías del servicio. Ver [Categorías y checks de servicios](categorias-y-checks.md). Solo aparece si existe alguna categoría.
4. **Verificaciones**: las comprobaciones de las categorías. Aparece cuando el servicio tiene categorías o comprobaciones.
5. **Archivos**: fotos, documentos y cualquier archivo del servicio. Escribe unas **Observaciones**, elige uno o varios archivos y pulsa **Guardar**. Cada archivo se muestra en una tarjeta con su botón **Guardar** para editar la observación y un menú para **Desvincular archivo** (lo quita del servicio) o **Eliminar archivo**. Para ordenar los archivos, arrastra las tarjetas con el ratón: el orden se guarda al soltar.
6. **Facturas**, 7. **Albaranes** y 8. **Presupuestos**: los documentos de venta que se han generado desde el servicio, con el botón **Hacer factura**, **Hacer albarán** o **Hacer presupuesto**. Ver [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md).
9. **Historial**: el registro de todo lo que ha pasado en el servicio, de más reciente a más antiguo. Es de solo lectura y se puede buscar por texto.

## ✂️ Copiar un servicio

Si repites un trabajo, no hace falta empezar de cero. En la ficha del servicio pulsa **Copiar**.

1. Cambia el **Cliente** si la copia es para otro (1). Déjalo como está para mantener el mismo.
2. Revisa la **Fecha** y la **Hora** (2). Marca **Copiar archivos adjuntos** si quieres llevarte también los archivos del servicio (3).
3. Edita, si hace falta, la **Descripción** (4) —obligatoria—, el **Material**, la **Solución** y las **Observaciones**.
4. En la sección **Trabajos** indica la **Fecha inicio** y la **Hora de inicio** de cada trabajo copiado (5).
5. Pulsa **Guardar**.

![Formulario para copiar un servicio con los campos principales numerados](../Assets/crear-servicio/10-copiar-servicio.png)

El programa crea un servicio nuevo, con su propio código, en el estado predeterminado, y lo abre. Copia las máquinas, la prioridad, el tipo, el almacén, el agente, el usuario y los trabajos del original; no copia las categorías ni las verificaciones.

## ✅ Cerrar un servicio

Un servicio se cierra poniéndolo en un estado que no sea editable. En un programa recién instalado son **Completado** y **Rechazado**; el color los distingue (verde y rojo) y puedes cambiarlo en los estados.

1. Abre el servicio y elige el estado en **Estado** (1).
2. Pulsa **Guardar**.

El servicio pasa de la pestaña **Abiertos** a la pestaña **Cerrado** del listado. En la ficha, todos los campos y los trabajos se bloquean, para que nadie cambie un servicio ya terminado; solo el **Estado** sigue editable.

![Ficha de un servicio completado con sus campos bloqueados y el estado marcado](../Assets/crear-servicio/11-servicio-cerrado.png)

Para reabrirlo, cambia el estado a uno editable, como **Pendiente** o **Procesando**, y guarda. Un estado es editable o no según su casilla **Editable** en **menú Administrador** → **Servicios**, pestaña **Estados**.

## Ver también

- [Cómo registrar los trabajos y facturar un servicio](trabajos-y-facturacion.md)
- [Gestión de máquinas en los servicios](maquinas.md)
- [Categorías y checks de servicios](categorias-y-checks.md)
