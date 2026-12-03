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
| Alta | `new_service_without_machine` |
| Documentos generados | `document_machine`, `document_start_date`, `document_end_date`, `document_description`, `document_material`, `document_solution`, `document_observations` |
| PDF y correo | `print_pdf_agent`, `_assigned`, `_machine_info`, `_description`, `_material`, `_solution`, `_observations`, `_works`, `_work_reference`, `_work_description`, `_work_quantity`, `_work_price`, `_footer_text` |
| Ticket | las mismas con prefijo `print_ticket_` |

`AdminServicios` además gestiona estados, prioridades, tipos y categorías. Las categorías respetan el orden elegido
por el usuario (`3a9ad54`).

### Impresión

- `Init::init()` elige por plugin: con PlantillasPDF, `Lib/Export/PlantillasPDFserviciosExport.php` y
  `PlantillasMAILserviciosExport.php`; sin él, `PDFserviciosExport.php` y `MAILserviciosExport.php`.
- Los exportadores de correo heredan de los de PDF para que PDF y correo usen el mismo diseño (`204c97e`).
- `Lib/Tickets/Service.php` imprime el ticket del servicio solo si el plugin Tickets está activo.

### Informe

`Controller/Informes/ReportServicioAT.php` y `View/ReportServicioAT.html.twig`: servicios abiertos y totales, por mes,
año, estado, usuario, agente, asignado y cliente, con importes y filtro por empresa. Admite extensiones con `pipe('run')`.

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
