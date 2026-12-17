# Ciclo de vida del servicio

Un servicio se crea desde `NewServicioAT`, se edita en `EditServicioAT`, cambia de estado y deja siempre rastro en el
historial y, según el estado, avisos por correo.

## Cómo es hoy

1. **Alta.** `Controller/NewServicioAT.php` es un asistente AJAX (`autocompleteCustomer`, `autocompleteMachine`,
   `findZipCode`, `renderCustomerMachines`, `saveNewCustomer`, `saveNewMachine`, `saveNewService`). Los modales de cliente y de
   máquina buscan como el modal de clientes de los documentos de venta del core (ver la decisión 0009). Comprueba el permiso `NewServicioAT` y que la máquina esté
   activa y sea del cliente. Puede crear cliente (avisa de duplicados por CIF/NIF; al escribir el código postal,
   `findZipCode` devuelve `CodigoPostal::findPlaces()` y `newCustomerZipCode()` rellena ciudad y provincia, copiando
   el `newCustomerZipCode()` de `Core/View/Tab/SalesDocument.html.twig`) y máquina al vuelo (el nombre de
   la máquina es obligatorio en `MaquinaAT::test()`). Siempre se puede crear un servicio sin máquina (botón «Ninguna
   máquina»); el ajuste `new_service_without_machine` («Saltar el paso de máquina al crear servicios») solo hace que el
   asistente se salte la lista de máquinas. El alta admite `saveNewService` como extensión.
2. **Valores iniciales** (`ServicioAT::clear()`): fecha y hora actuales, creador, y estado, prioridad y tipo
   predeterminados.
3. **Ficha.** `EditServicioAT` añade pestañas: trabajos, categorías (solo si existe alguna), comprobaciones, archivos,
   facturas, albaranes, presupuestos e historial. Si el servicio no es editable, desactiva todas las columnas salvo el
   estado y los botones de los trabajos.
4. **Cambio de estado** (`onChange('idestado')` y `onUpdateStatus()`): copia `editable` y `asignado`, añade un mensaje
   al historial y avisa a agente, asignado, cliente o creador según las casillas del estado.
5. **Otros cambios** (asignado, agente, cliente, creador): cada uno deja su mensaje en el historial y notifica al
   afectado. Si el registro falla, `logOrWarn()` avisa con `save-error` pero no aborta el guardado.
   `new-service-user` solo se envía al cambiar el creador, no en el alta: quien crea el servicio ya lo sabe.
6. **Borrado**: `delete()` borra primero los trabajos y deja el mensaje `deleted-service`.

### Avisos por correo

`Init::updateEmailNotifications()` crea (desactivadas) las notificaciones `new-service-assignee`, `new-service-agent`,
`new-service-customer`, `new-service-status`, `new-service-user`, `new-start-service` y `sendmail-ServicioAT`.
`sendmail-ServicioAT` es el nombre que busca `SendMail` del core, pero sus textos salen de las claves en minúsculas
`sendmail-service` y `sendmail-service-body`. Al actualizar, `fixEmailNotification()` repara las notificaciones
guardadas con la clave sin traducir y cambia `{cliente}` por `{customer}` en `new-service-user`. Como el texto de
`new-service-user-body` en la forja usa `{cliente}` (está revisado y no se puede cambiar por la API), `notifyUser()`
envía el nombre del cliente en `{customer}` y en `{cliente}`. La API usa `invalid-api-resource` porque `invalid-resource`
es del proyecto principal. El envío usa
`MailNotifier::send()` desde los métodos `notify*` de `ServicioAT`. `Cron.php` envía `new-start-service` a las 8:00:
consulta solo los servicios editables (abiertos) con fecha de mañana, no hace nada si la notificación no existe o está
desactivada y salta los clientes sin email.

### Historial

`ServicioAT::log()` guarda un `ServicioATLog` con el mensaje y una copia JSON del servicio. Los trabajos también
escriben en el historial del servicio al crearse o cambiar; un cambio que no es de cantidad ni de referencia guarda el
mensaje genérico `updated-model` ya traducido (antes quedaba la clave sin traducir).

## Por qué

- El historial y las notificaciones nacieron en julio de 2022 (`697bfae`, `a6a2256`, `636f27f`, `70fa048`).
- Si falla el registro de un cambio de estado, el cambio se aborta para no guardar un estado sin rastro; en alta y
  borrado solo se registra el error (`9633863`). Ver [Decisión 0003](Decisiones/0003-historial-atomico.md).
- Las máquinas inactivas no admiten servicios nuevos (`6bf8dc8`, 2026).

## Al cambiarlo

- Un campo nuevo que deba quedar en el historial necesita su `onUpdate*` y su clave de traducción.
- Las claves de notificación nuevas se añaden a la lista de `updateEmailNotifications()` y a las traducciones.
- Los tests de referencia son `Test/main/ServicioAtTest.php`, `ServicioAtLogTest.php` y `NewServicioAtTest.php`.
