Cada servicio tiene un estado, una prioridad y, si los usas, un tipo. Los tres se gestionan desde el **menú Administrador** → **Servicios**, en las pestañas **Estados**, **Prioridad** y **Tipo**. En las tres, el botón **Añadir** abre un formulario nuevo; la fila de cada elemento tiene sus propios botones para eliminarlo, deshacer los cambios y guardarlos.

## ⚙️ Los estados

El estado indica en qué punto está el servicio (por ejemplo, **Pendiente** o **Completado**) y determina si se puede seguir modificando, a quién se avisa y en qué color aparece en los listados. El programa trae cuatro: **Pendiente** (el que se asigna a los servicios nuevos), **Procesando**, **Completado** y **Rechazado**. Los dos últimos no son editables.

![Pestaña Estados con el estado Pendiente y sus campos marcados](../Assets/estados-prioridades-tipos/01-pestana-estados.png)

Cada estado tiene estos campos:

1. **Nombre**: el texto que ves en el desplegable **Estado** del servicio y en los listados.
2. **Color**: el color de la fila de los servicios con ese estado en el listado. Puedes elegir entre **Color primario**, **Color secundario**, **Color éxito**, **Color peligro**, **Color advertencia**, **Color info**, **Color luz** y **Color oscuridad**.
3. **Editable**: si la desmarcas, el estado es de servicio cerrado (ver más abajo).
4. **Por defecto**: el estado que reciben los servicios nuevos. Solo puede haber uno: al marcar este y guardar, se desmarca el que lo tuviera.
5. **Asignado**: un usuario que se asigna automáticamente al servicio cuando pasa a este estado. Mientras el servicio tenga este estado, el usuario asignado es siempre ese. Si lo dejas en blanco, el estado no cambia el asignado.
6. **Notificar al agente**, 7. **Notificar al asignado**, 8. **Notificar al cliente** y 9. **Notificar al usuario**: envían un correo a cada uno de ellos cuando un servicio pasa a este estado. «Usuario» es el que creó el servicio. Se explica en [Notificaciones de servicios](notificaciones.md).

Pulsa el botón de guardar de la fila al terminar.

### 🔒 Estados no editables: servicios cerrados

Un servicio cuyo estado no es **Editable** se considera cerrado:

- Aparece en la pestaña **Cerrado** del listado de servicios en lugar de en **Abiertos**.

![Pestaña Cerrado del listado de servicios con un servicio Completado](../Assets/estados-prioridades-tipos/06-listado-cerrados.png)

- En su ficha se bloquean todos los campos menos **Estado**.

![Ficha de un servicio Completado con los campos bloqueados salvo el estado](../Assets/estados-prioridades-tipos/04-servicio-cerrado.png)

- En la pestaña **Trabajo** no se pueden modificar los trabajos ni añadir o eliminar ninguno.

![Pestaña Trabajo de un servicio cerrado con todos los campos bloqueados](../Assets/estados-prioridades-tipos/05-trabajo-servicio-cerrado.png)

Para volver a trabajar con un servicio cerrado, cambia su **Estado** a uno editable (por ejemplo, **Procesando**) y guarda.

⚠️ Si cambias la casilla **Editable** de un estado que ya usan servicios, esos servicios mantienen su situación anterior hasta que se vuelvan a guardar.

### 🗑️ Eliminar un estado

No se puede eliminar un estado que esté en uso en algún servicio: cambia antes el estado de esos servicios. Si eliminas el estado por defecto, el programa marca como por defecto otro de los estados editables.

## 🔺 Las prioridades

La prioridad indica la urgencia del servicio. Se elige en el campo **Prioridad** de su ficha, se puede filtrar y ordenar por ella en el listado, y viene con cuatro: **24horas** (la que se asigna por defecto), **48horas**, **72horas** e **Indiferente**.

![Pestaña Prioridad con la prioridad por defecto marcada](../Assets/estados-prioridades-tipos/02-pestana-prioridad.png)

1. **Nombre**: el texto de la prioridad.
2. **Por defecto**: la prioridad que reciben los servicios nuevos. Solo una puede serlo; al marcar otra, se desmarca la anterior.

Si eliminas una prioridad, los servicios que la tenían se quedan sin prioridad. Si era la prioridad por defecto, el programa marca otra en su lugar.

## 🏷️ Los tipos

El tipo clasifica el servicio: por ejemplo **Garantía**, **Mantenimiento** o **Instalación**. El programa no trae ninguno. Mientras no haya ningún tipo creado, el campo **Tipo** no aparece en la ficha del servicio; en cuanto crees uno, aparece.

![Pestaña Tipo con un tipo por defecto](../Assets/estados-prioridades-tipos/03-pestana-tipo.png)

1. **Nombre**: el texto del tipo.
2. **Por defecto**: el tipo que reciben los servicios nuevos. Solo uno puede serlo; al marcar otro, se desmarca el anterior.

⚠️ Al pulsar **Añadir** en la pestaña **Tipo**, el formulario nuevo viene con **Por defecto** marcada. Desmárcala antes de guardar si no quieres que todos los servicios nuevos reciban ese tipo.

Si eliminas un tipo, los servicios que lo tenían se quedan sin tipo.

## Ver también

- [Configuración de Servicios](configuracion.md)
- [Notificaciones de servicios](notificaciones.md)
- [Cómo hacer una orden de servicio](crear-servicio.md)
