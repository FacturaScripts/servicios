Las notificaciones mantienen informados por correo al cliente, al agente y a tus compañeros de lo que ocurre con un servicio: que se ha registrado, a quién se ha asignado o en qué estado está. Son correos automáticos que el programa envía cuando cambia el servicio, con un texto que puedes personalizar.

## ⚙️ Antes de empezar

- Las notificaciones usan la configuración de correo del programa: comprueba que el correo funciona en la pestaña **Email** del **menú Administrador** → **Email**.
- **Todas las notificaciones de servicios vienen desactivadas.** Mientras una esté desactivada, el programa no envía nada de lo que se explica en esta página.
- Quien recibe el aviso tiene que tener un correo electrónico en su ficha (cliente, agente o usuario).

## ✅ Activar y personalizar una notificación

1. Ve al **menú Administrador** → **Email** y abre la pestaña **Notificaciones** (1).
2. Busca las de servicios escribiendo `ervic` en el buscador (así salen también `new-start-service` y `sendmail-ServicioAT`). La columna **Activo** (2) indica cuáles están activadas.

![Pestaña Notificaciones filtrada por servicio, con la columna Activo marcada](../Assets/notificaciones/01-lista-notificaciones.png)

3. Pulsa sobre la notificación para abrirla.
4. Cambia el **Asunto** (1) y el **Mensaje** (2) si lo necesitas.
5. Marca **Activo** (3) y pulsa **Guardar**.

![Ficha de una notificación con el asunto, el mensaje y la casilla Activo marcados](../Assets/notificaciones/02-editar-notificacion.png)

También puedes activar varias a la vez: marca sus casillas en el listado y pulsa **Activar**.

### Datos que puedes usar en el texto

En el asunto y en el mensaje puedes escribir estos datos entre llaves y el programa los sustituye al enviar el correo:

- `{number}`: número identificador del servicio.
- `{code}`: código del servicio.
- `{date}`: fecha del servicio.
- `{customer}`: nombre del cliente.
- `{author}`: usuario que creó el servicio.
- `{status}`: estado del servicio.
- `{url}`: enlace para abrir el servicio.
- `{name}`: nombre del destinatario del correo.

⚠️ El mensaje de la notificación **new-service-user** usa `{cliente}` en lugar de `{customer}`. Cámbialo por `{customer}` o el correo mostrará el texto `{cliente}` tal cual.

## 🔔 Notificaciones disponibles

- **new-service-customer** («Servicio {number} registrado»): se envía **al cliente** cuando se crea un servicio y cuando se cambia el cliente de un servicio.
- **new-service-assignee** («Servicio {number} asignado»): se envía **al usuario asignado** cuando se crea un servicio con un usuario asignado y cada vez que se cambia el usuario asignado. También se envía cuando un estado asigna un usuario al servicio.
- **new-service-agent** («Asignado el servicio {number}»): se envía **al agente** cuando se crea un servicio con agente y cuando se cambia el agente.
- **new-service-user** («Servicio {number} asignado»): se envía **al usuario** que se pone como creador cuando se cambia el campo **Usuario** de un servicio. No se envía al crear el servicio.
- **new-service-status** («El servicio {number} tiene ahora estado {status}»): se envía cada vez que se cambia el estado de un servicio, a las personas que marque el **nuevo** estado.
- **new-start-service** («El servicio {number} empezará próximamente»): se envía **al cliente** un día antes de la fecha del servicio. Lo lanza una tarea programada; mira [Cronjobs de Servicios](cronjobs.md).
- **sendmail-ServicioAT**: no es un aviso automático. Es el texto con el que se rellena el correo cuando envías un servicio por email desde su ficha. Antes de activarla escribe tu propio asunto y mensaje; puedes usar `{code}` y `{date}`. Mira [Cómo imprimir y enviar un servicio](imprimir-y-enviar.md).

### A quién avisa el cambio de estado

Cada estado decide a quién se avisa cuando un servicio pasa a él, con sus cuatro casillas: **Notificar al agente**, **Notificar al asignado**, **Notificar al cliente** y **Notificar al usuario**. Se configuran en **menú Administrador** → **Servicios**, pestaña **Estados** (mira [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md)). Si ninguna casilla está marcada, el cambio de estado no envía ningún correo.

Por ejemplo, si marcas **Notificar al cliente** en el estado **Completado** y activas **new-service-status**, el cliente recibe un correo cada vez que un servicio pasa a **Completado**.

## 📈 Comprobar qué se ha enviado

El **Historial** de la ficha del servicio guarda los cambios del servicio (cambios de estado, de asignado, de agente, de cliente o de usuario, y la creación de trabajos), pero no los correos.

![Pestaña Historial de un servicio con sus mensajes](../Assets/notificaciones/03-historial-servicio.png)

Para ver los correos que se han enviado, ve al **menú Administrador** → **Email** y abre la pestaña **Emails enviados**.

## Ver también

- [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md)
- [Cronjobs de Servicios](cronjobs.md)
- [Cómo imprimir y enviar un servicio](imprimir-y-enviar.md)
