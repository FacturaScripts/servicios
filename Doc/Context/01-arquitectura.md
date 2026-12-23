# Arquitectura

Servicios gestiona órdenes de servicio técnico (SAT): un servicio pertenece a un cliente, puede llevar hasta cuatro
máquinas, acumula trabajos y se factura generando presupuestos, albaranes o facturas de cliente.

## Cómo es hoy

Versión 4.5, `min_version` 2026.85. En `facturascripts.ini`, `compatible` lista `FirmarDocumentos`, `Proyectos`, `StockAvanzado` y
`WhatsAppClient`, pero el plugin no los exige: los detecta con `Plugins::isEnabled()` en `Init.php`. Tampoco hay `require`.

| Pieza | Archivos | Qué hace |
|---|---|---|
| Modelos | `Model/ServicioAT.php`, `TrabajoAT.php`, `MaquinaAT.php`, `EstadoAT.php`, `PrioridadAT.php`, `TipoAT.php`, `CategoriaAT.php`, `CheckAT.php`, `ServicioCategoriaAT.php`, `ServicioCheckAT.php`, `ServicioATLog.php` | Datos del servicio, sus trabajos, catálogos y el historial. Ver [02-modelo-de-datos.md](02-modelo-de-datos.md) |
| Modelo join | `Model/Join/TrabajoServicio.php` | Une trabajos y servicios para el listado de trabajos (`ListTrabajoAT`) |
| Tablas | `Table/*.xml` y `Extension/Table/*.xml` | Estructura propia y columnas `idservicio` / `idtrabajo` añadidas a documentos de venta |
| Controladores | `Controller/ListServicioAT.php`, `NewServicioAT.php`, `EditServicioAT.php`, `EditMaquinaAT.php`, `EditCategoriaAT.php`, `EditServicioATLog.php`, `AdminServicios.php` | Pantallas de listado, alta, ficha y ajustes |
| API | `Controller/ApiServiciosAT.php` | Endpoints propios de la API 3 |
| Informe | `Controller/Informes/ReportServicioAT.php` | Panel de estadísticas (solo con el plugin Informes) |
| Lib | `Lib/ServiceToInvoice.php`, `Lib/Export/*`, `Lib/Tickets/Service.php`, `Lib/Random/Servicios.php` | Generación de documentos, PDF y correo, ticket y datos de prueba |
| Extensiones | `Extension/Controller/*`, `Extension/Model/TrabajoAT.php` | Pestañas en cliente y producto, filtros en documentos, copia de servicios, stock avanzado y el bloque de servicios del lateral de `WaClientChat` (WhatsAppClient) |
| Mods | `Mod/SalesHeaderHTMLMod.php`, `Mod/StockMovementMod.php` | Botón del servicio en la cabecera de documentos de venta y reconstrucción de movimientos de stock |
| Migración | `Migration/RebuildDuplicatedWorkMovements.php` | Limpia movimientos de stock duplicados |
| Cron | `Cron.php` | Aviso por correo un día antes de la fecha de los servicios abiertos |
| Vistas | `XMLView/*.xml`, `View/*.html.twig`, `Data/Lang/ES/*.csv` | Formularios, plantillas de copia/alta/informe y datos iniciales |
| Tests | `Test/main/`, `Test/StockAvanzado/`, `Test/FirmarDocumentos/` | Tres baterías; las otras dos instalan StockAvanzado y FirmarDocumentos (`install-plugins.txt`) |

`Init.php` hace lo siguiente:

- `init()`: registra las rutas de la API, carga las extensiones, elige el exportador (PlantillasPDF o propio),
  añade el mod de ventas, y solo con StockAvanzado el mod de stock y la extensión de `TrabajoAT`. Con Tickets añade el
  formato `ServicioAT`; con Randomizer, su extensión; con WhatsAppClient, la extensión de `WaClientChat`, que añade al
  final del lateral de la conversación el bloque «Servicios» (`View/Block/WaClientChatServices.html.twig`, orden 110,
  detrás de «Archivos» y del bloque de Proyectos). Por cada cliente de `fsc.related.customers` muestra hasta
  `MAX_SERVICES` (10) servicios, primero los abiertos y luego los más recientes; si hay más, «Ver todos» lleva a la
  pestaña `ListServicioAT` de `EditCliente`. Solo sale con acceso a `EditServicioAT` y si algún cliente vinculado
  tiene servicios que el usuario pueda ver: sin servicios no se añade el bloque (y no deja hueco en el lateral) y los
  clientes sin servicios no salen. Si ese permiso es de «solo datos propios», solo cuenta y enseña los servicios del
  agente o del nick del usuario (`servicesOwnerFilter()`), con el mismo criterio que
  `OwnerDataTrait::getOwnerFilter()` del core, para no dar acceso a servicios ajenos. La plantilla llama a
  `fsc.customerServices()`, que Twig resuelve por el `__call` de las extensiones.
- `init()`, con FirmarDocumentos 2.0 o superior: registra `Lib/FirmaServicios.php` (claves `servicio_*`, qué se guarda en el
  servicio y las plantillas de ejemplo de `Data/Plantillas/`), la pestaña Firma de `EditServicioAT` y la extensión de `ServicioAT`
  que invalida los enlaces al borrar. Los códigos `servicios` y `reparacion` de los ejemplos no se cambian: evitan duplicarlos.
- `update()`: repara agentes y clientes inexistentes, fuerza la creación de tablas instanciando los modelos (el orden
  importa), crea los ajustes por defecto, el rol `Servicios` y las notificaciones de correo, y lanza la migración.

## Por qué

- Las clases del propio plugin se llaman a través de `Dinamic` en controladores y librerías para que otros plugins
  puedan heredarlas (`1113c5d`, 2022). Ver [Decisión 0002](Decisiones/0002-dinamic-y-extensiones.md).
- `Init::update()` instancia modelos a mano porque las tablas dependen unas de otras; el orden se cambió ya en 2021
  para evitar «Unknown column 'idservicio'» (`70680d6`).
- El rol `Servicios` da permiso a `EditCategoriaAT`, `EditMaquinaAT`, `EditServicioAT`, `EditServicioATLog`,
  `ListServicioAT` y `NewServicioAT` (`d35011e`; las categorías y el historial se añadieron en 2026). El informe
  (`ReportServicioAT`) y los ajustes (`AdminServicios`) quedan fuera a propósito: son para administradores.
- `ServicioAT::install()` no crea `PedidoCliente`: `pedidoscli.idservicio` tiene clave ajena a `serviciosat`, así que
  la tabla de pedidos se crea después, en `Init::update()`.

## Al cambiarlo

- Una tabla o un modelo nuevo se añade también a `Init::update()`.
- Un controlador nuevo que deba usar el rol hay que añadirlo a `createRoleForPlugin()`.
- `Controller/Informes/` solo se despliega con el plugin Informes activo; no lo refieras desde otros archivos.
