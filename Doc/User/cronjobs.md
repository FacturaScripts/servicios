El plugin Servicios tiene un proceso que se ejecuta con el cron del programa: avisa por correo a los clientes de que su servicio empieza al día siguiente. Esta página explica cuándo actúa, a quién avisa y cómo activarlo.

## 🔔 send-service-notification

Avisa al cliente un día antes de la fecha de su servicio, con la notificación **new-start-service**, cuyo asunto es «El servicio {number} empezará próximamente».

- **Cuándo se ejecuta**: una vez al día, a partir de las 8:00. Si el cron no se lanza justo a esa hora, el proceso se ejecuta en la primera ocasión en que el cron se lance después de las 8:00.
- **Qué servicios revisa**: solo los servicios **abiertos**, es decir, los que están en un estado editable. Los servicios cerrados no reciben aviso.
- **Cuándo envía el aviso**: cuando la **Fecha** del servicio es mañana. Se compara solo el día; la hora no cuenta. Con cualquier otra fecha no se envía nada.
- **A quién**: al cliente del servicio, a su correo electrónico. Si el cliente no tiene email, ese servicio se salta.
- **Qué lleva el correo**: el texto de la notificación **new-start-service**. Puedes usar `{number}` (número identificador del servicio), `{code}` (código del servicio), `{date}` (fecha del servicio), `{name}` (nombre del cliente) y `{url}` (enlace para abrir el servicio).

La **Fecha** de un servicio es la que aparece al crearlo (la del día), pero puedes cambiarla en su ficha. Para que el cliente reciba el aviso, pon en **Fecha** el día en que empezará el servicio.

## ✅ Cómo activarlo

La notificación **new-start-service** viene desactivada: mientras lo esté, el proceso se ejecuta pero no envía ningún correo ni deja avisos en el registro. Para activarla y personalizar el texto, sigue los pasos de [Notificaciones de servicios](notificaciones.md).

Comprueba además que el proceso está activo:

1. Ve al **menú Administrador** → **Logs** y abre la pestaña **Crons** (1).
2. Escribe `send-service` en el buscador para localizar **send-service-notification** (2).
3. Si hace falta, márcalo y pulsa **Activar** o **Desactivar**.

![Pestaña Crons con el proceso send-service-notification localizado](../Assets/cronjobs/01-lista-crons.png)

La lista muestra, de cada proceso, el plugin al que pertenece (**Servicios**), la fecha de su última ejecución, sus ejecuciones diarias, cuánto ha tardado y si ha fallado.

⚠️ Los procesos solo se ejecutan cuando se lanza el cron del programa, que normalmente se programa en el servidor para que se repita cada cierto tiempo. Si el cron no se lanza, no se envía ningún aviso.

## Ver también

- [Notificaciones de servicios](notificaciones.md)
- [Los estados de servicios, prioridades y tipos](estados-prioridades-tipos.md)
