# Ciclo de vida del servicio

Un servicio se crea desde `NewServicioAT`, se edita en `EditServicioAT`, cambia de estado y deja siempre rastro en el
historial y, según el estado, avisos por correo.

## Cómo es hoy

1. **Alta.** `Controller/NewServicioAT.php` es un asistente AJAX (`findCustomer`, `renderCustomerMachines`,
   `saveNewCustomer`, `saveNewMachine`, `saveNewService`). Comprueba el permiso `NewServicioAT` y que la máquina esté
   activa y sea del cliente. Puede crear cliente (avisa de duplicados por CIF/NIF) y máquina al vuelo. El ajuste
   `new_service_without_machine` permite crear servicios sin máquina. El alta admite `saveNewService` como extensión.
2. **Valores iniciales** (`ServicioAT::clear()`): fecha y hora actuales, creador, y estado, prioridad y tipo
   predeterminados.
3. **Ficha.** `EditServicioAT` añade pestañas: trabajos, categorías (solo si existe alguna), comprobaciones, archivos,
   facturas, albaranes, presupuestos e historial. Si el servicio no es editable, desactiva todas las columnas salvo el
   estado y los botones de los trabajos.
4. **Cambio de estado** (`onChange('idestado')` y `onUpdateStatus()`): copia `editable` y `asignado`, añade un mensaje
   al historial y avisa a agente, asignado, cliente o creador según las casillas del estado.
5. **Otros cambios** (asignado, agente, cliente, creador): cada uno deja su mensaje en el historial y notifica al
   afectado.
6. **Borrado**: `delete()` borra primero los trabajos y deja el mensaje `deleted-service`.

### Avisos por correo

`Init::updateEmailNotifications()` crea (desactivadas) las notificaciones `new-service-assignee`, `new-service-agent`,
`new-service-customer`, `new-service-status`, `new-service-user`, `new-start-service` y `sendmail-ServicioAT`. El envío
usa `MailNotifier::send()` desde los métodos `notify*` de `ServicioAT`. `Cron.php` envía `new-start-service` al cliente
a las 8:00 cuando la fecha del servicio es mañana.

### Historial

`ServicioAT::log()` guarda un `ServicioATLog` con el mensaje y una copia JSON del servicio. Los trabajos también
escriben en el historial del servicio al crearse o cambiar.

## Por qué

- El historial y las notificaciones nacieron en julio de 2022 (`697bfae`, `a6a2256`, `636f27f`, `70fa048`).
- Si falla el registro de un cambio de estado, el cambio se aborta para no guardar un estado sin rastro; en alta y
  borrado solo se registra el error (`9633863`). Ver [Decisión 0003](Decisiones/0003-historial-atomico.md).
- Las máquinas inactivas no admiten servicios nuevos (`6bf8dc8`, 2026).

## Al cambiarlo

- Un campo nuevo que deba quedar en el historial necesita su `onUpdate*` y su clave de traducción.
- Las claves de notificación nuevas se añaden a la lista de `updateEmailNotifications()` y a las traducciones.
- Los tests de referencia son `Test/main/ServicioAtTest.php`, `ServicioAtLogTest.php` y `NewServicioAtTest.php`.
