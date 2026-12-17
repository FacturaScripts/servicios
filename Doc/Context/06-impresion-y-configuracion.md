# Impresión, informes y configuración

## Cómo es hoy

### Ajustes (`Tools::settings('servicios', ...)`)

Se editan en `AdminServicios` (vista `XMLView/ConfigServicios.xml`) y `Init::setupSettings()` fija estos valores por
defecto: `patron` (`SER{ANYO}-{NUM}`), `longnumero` (6), `workstatus` (1, acción por defecto de un trabajo nuevo), y
`print_pdf_*` y `print_ticket_*` de descripción, material y solución activos y pies vacíos.

| Grupo | Claves |
|---|---|
| Código | `patron`, `longnumero` |
| Trabajos y stock | `workstatus`, `disablestockmanagement` |
| Alta | `new_service_without_machine` (etiqueta «Saltar el paso de máquina al crear servicios») |
| Documentos generados | `document_machine`, `document_start_date`, `document_end_date`, `document_description`, `document_material`, `document_solution`, `document_observations` |
| PDF y correo | `print_pdf_agent`, `_assigned`, `_machine_info`, `_description`, `_material`, `_solution`, `_observations`, `_works`, `_work_reference`, `_work_description`, `_work_quantity`, `_work_price`, `_work_hours` (horas de `TrabajoAT::calculateHours()`), `_footer_text` |
| Ticket | las mismas con prefijo `print_ticket_` |

`AdminServicios` además gestiona estados, prioridades, tipos y categorías. Las categorías respetan el orden elegido
por el usuario (`3a9ad54`).

### Impresión

- `Init::init()` elige por plugin: con PlantillasPDF, `Lib/Export/PlantillasPDFserviciosExport.php` y
  `PlantillasMAILserviciosExport.php`; sin él, `PDFserviciosExport.php` y `MAILserviciosExport.php`.
- Con PlantillasPDF activo, la opción «Formatos de impresión» del menú Imprimir pasa a llamarse «Plantillas PDF» y
  lleva a `AdminPlantillasPDF`. No lo hace este plugin: PlantillasPDF sustituye la herramienta `main` del
  `ExportManager` del core (`ExportManager::addTool('main', 'AdminPlantillasPDF', 'pdf-templates', ...)`).
- Los exportadores de correo heredan de los de PDF para que PDF y correo usen el mismo diseño (`204c97e`).
- Los teléfonos del PDF propio y del ticket son los del servicio y, si están vacíos (null o cadena vacía), los del
  cliente. La tabla de trabajos del PDF con plantillas no se pinta si el servicio no tiene trabajos.
- `Lib/Tickets/Service.php` imprime el ticket del servicio solo si el plugin Tickets está activo. No toca la apertura
  del cajón: la fija `SendTicket::printAction()` antes de llamar a `print()` (botón «Imprimir + abrir cajón»).

### Informe

`Controller/Informes/ReportServicioAT.php` y `View/ReportServicioAT.html.twig`: servicios abiertos y totales, por mes,
año, estado, usuario, agente, asignado y cliente, con importes y filtro por empresa. Admite extensiones con `pipe('run')`.
Las agrupaciones por mes y año usan `EXTRACT(YEAR|MONTH FROM fecha)`, que vale en MySQL y PostgreSQL; antes usaban
`DATE_FORMAT()` y `YEAR()`, solo de MySQL, y el informe fallaba en PostgreSQL. Los textos de la plantilla («Ver
detalle», «Otros» del gráfico de anillo) se traducen con `view-detail` y `other-services` (`others` es del proyecto principal en la forja y no
se puede usar como clave del plugin).

### Datos de prueba

`Lib/Random/Servicios.php` genera servicios con el plugin Randomizer.

## Por qué

- Las opciones de impresión por separado para PDF y ticket vienen de la tarea 3988 (`5843259`).
- El PDF propio (`2c2f3ce`, 2021) se mantiene aunque exista la versión con plantillas (`b6961ea`, 2024) para quien no
  tiene PlantillasPDF.
- El informe es posterior (abril de 2026, `0c192f8`) y se cambió de apexcharts a los gráficos del core (`df2d32f`).

## Al cambiarlo

- Un ajuste nuevo va en `ConfigServicios.xml`, en `setupSettings()` si necesita valor por defecto y en las traducciones.
- Cualquier dato nuevo que se imprima debe respetar su ajuste en los cuatro exportadores (PDF, plantillas, correo y
  ticket). Los exportadores de correo son envoltorios de los de PDF.
