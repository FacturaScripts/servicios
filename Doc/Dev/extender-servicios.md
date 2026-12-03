El plugin Servicios está pensado para que otros plugins cambien su comportamiento sin tocar su código: todas sus clases se usan a través de `Dinamic`, y las partes que más se personalizan (el cálculo del neto, la generación de documentos, el alta de servicios y el informe) tienen puntos de extensión. Esta página describe qué piezas tiene el plugin, cómo se relacionan sus modelos y cómo extenderlos desde otro plugin, con ejemplos comprobados.

## Requisitos

- Los ejemplos usan un plugin llamado `MiPlugin`, con el espacio de nombres `FacturaScripts\Plugins\MiPlugin`.
- Para usar las clases de Servicios desde otro plugin, importa siempre la versión de `Dinamic` (`FacturaScripts\Dinamic\Model\ServicioAT`), nunca la de `FacturaScripts\Plugins\Servicios\...`. Así recibes la clase final, con las extensiones y herencias de todos los plugins activos.
- Las extensiones de PHP deben cargarse en el `init()` del `Init.php` de tu plugin con `loadExtension()`. Los archivos XML (tablas y XMLView) de `Extension/Table` y `Extension/XMLView` se integran solos al activar el plugin o reconstruir `Dinamic`.
- Si tu plugin necesita Servicios, declara la dependencia en el campo `require` del archivo de configuración del plugin.

## 1. Modelos y relaciones

Todos los modelos están en `FacturaScripts\Plugins\Servicios\Model` y se usan desde `FacturaScripts\Dinamic\Model`.

| Modelo | Tabla | Qué guarda | Relaciones principales |
|---|---|---|---|
| `ServicioAT` | `serviciosat` | La orden de servicio: cliente, textos, fecha, estado, importe neto (`neto`) y código (`codigo`). | `codcliente` (cliente), `codagente` (agente), `codalmacen` (almacén), `idempresa` (empresa), `idestado` (`EstadoAT`), `idprioridad` (`PrioridadAT`), `idtipo` (`TipoAT`), `idmaquina` a `idmaquina4` (`MaquinaAT`), `nick` (creador) y `asignado` (usuarios). |
| `TrabajoAT` | `serviciosat_trabajos` | Un trabajo del servicio: referencia opcional, cantidad, precio, fechas, horas y acción. | `idservicio` (se borra con el servicio), `referencia` (variante de producto), `codagente`, `nick`. |
| `MaquinaAT` | `serviciosat_maquinas` | Equipo del cliente: nombre (obligatorio), número de serie y si está activo. | `codcliente`, `codfabricante`, `referencia`. |
| `EstadoAT` | `serviciosat_estados` | Estado: color, si el servicio es editable (abierto), si es el predeterminado y a quién notificar. | Lo usa `ServicioAT::idestado`. |
| `PrioridadAT`, `TipoAT` | `serviciosat_prioridades`, `serviciosat_tipos` | Catálogos de prioridades y tipos, con uno predeterminado. | Los usa `ServicioAT`. |
| `CategoriaAT`, `CheckAT` | `serviciosat_categorias`, `serviciosat_checks` | Categorías y sus tareas de verificación. | `CheckAT::idcategory` apunta a `CategoriaAT`. |
| `ServicioCategoriaAT`, `ServicioCheckAT` | `serviciosat_serviciocategorias`, `serviciosat_serviciochecks` | Categorías y comprobaciones asignadas a un servicio. | `idservice` (servicio), `idcategory` o `idcheck`. |
| `ServicioATLog` | `serviciosat_logs` | Historial: mensaje, usuario, IP y copia del servicio en JSON (`context`). | `idservicio`. |

Los métodos de ayuda de `ServicioAT` evitan consultar a mano las relaciones: `getTrabajos()`, `getMachines()`, `getSubject()` y `getCustomer()` (cliente), `getStatus()`, `getPriority()`, `getType()`, `getAgent()`, `getAsignado()` y `getUser()`. `TrabajoAT` tiene `getServicio()` y `getVariante()`.

Además, el plugin añade a las tablas de presupuestos, pedidos, albaranes y facturas de cliente la columna `idservicio`, y a sus líneas la columna `idtrabajo`. Así, cada documento sabe de qué servicio viene y cada línea, de qué trabajo.

### Valores que se calculan solos

- `ServicioAT::editable` y `ServicioAT::asignado` se copian del estado en cada guardado: no los edites a mano.
- `ServicioAT::codigo` se genera con el patrón de los ajustes si está vacío.
- `ServicioAT::neto` es la suma de precio por cantidad de los trabajos. Se recalcula con `calculatePriceNet()` al crear, modificar o borrar un trabajo.
- `ServicioAT::delete()` borra antes los trabajos del servicio.

## 2. Las acciones de los trabajos

El campo `estado` de `TrabajoAT` es la **acción** de facturación del trabajo. Las constantes de la clase son:

| Constante | Valor | Significado |
|---|---|---|
| `TrabajoAT::STATUS_NONE` | `0` | No hacer nada |
| `TrabajoAT::STATUS_MAKE_INVOICE` | `1` | Pendiente de factura |
| `TrabajoAT::STATUS_INVOICED` | `2` | Ya facturado |
| `TrabajoAT::STATUS_MAKE_DELIVERY_NOTE` | `3` | Pendiente de albarán |
| `TrabajoAT::STATUS_DELIVERY_NOTE` | `4` | Ya en albarán |
| `TrabajoAT::STATUS_MAKE_ESTIMATION` | `5` | Pendiente de presupuesto |
| `TrabajoAT::STATUS_ESTIMATION` | `6` | Ya en presupuesto |
| `TrabajoAT::STATUS_SUBTRACT_STOCK` | `-1` | No se usa; se mantiene por compatibilidad |

`TrabajoAT::getAvailableStatus()` devuelve el texto traducido de cada acción (excepto la constante `-1`). Solo las acciones `0`, `1` y `3` descuentan stock del almacén del servicio. Los trabajos nuevos reciben la acción del ajuste `workstatus`.

`TrabajoAT::calculateHours()` calcula las horas del trabajo (días entre las fechas por 24, más la diferencia entre horas) sin guardar nada; la usan el botón **Calcular horas** de la ficha y la API.

## 3. Añadir un campo al servicio

Una columna nueva se añade con una extensión de tabla; el modelo la carga solo, sin cambiar su código. Para mostrarla en la ficha se extiende el XMLView.

Archivo `Extension/Table/serviciosat.xml`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<table>
    <column>
        <name>numpedidoexterno</name>
        <type>character varying(30)</type>
    </column>
</table>
```

Archivo `Extension/XMLView/EditServicioAT.xml`, que añade el campo al grupo `data` de la ficha:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<view>
    <columns>
        <group name="data" numcolumns="12">
            <column name="external-order" order="200">
                <widget type="text" fieldname="numpedidoexterno" maxlength="30"/>
            </column>
        </group>
    </columns>
</view>
```

El texto de la columna (`external-order`) debe existir en las traducciones de tu plugin. Si la columna no aparece, reconstruye `Dinamic` desde **menú Administrador** → **Plugins**.

## 4. Extender el modelo `ServicioAT`

Para añadir métodos o cambiar el comportamiento del modelo se crea una extensión en `Extension/Model/ServicioAT.php`. Cada método debe devolver una función (`Closure`), que se ejecuta con `$this` apuntando al modelo.

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Extension\Model;

use Closure;

class ServicioAT
{
    /**
     * Importe mínimo de un servicio. Se ejecuta al final de ServicioAT::calculatePriceNet(),
     * justo antes de guardar el neto.
     */
    public function calculatePriceNet(): Closure
    {
        return function () {
            if ($this->neto > 0 && $this->neto < 30) {
                $this->neto = 30.0;
            }
        };
    }

    /**
     * Suma las cantidades de los trabajos del servicio.
     */
    public function totalHours(): Closure
    {
        return function (): float {
            $total = 0.0;
            foreach ($this->getTrabajos() as $trabajo) {
                $total += $trabajo->cantidad;
            }

            return $total;
        };
    }
}
```

Y se carga en el `Init.php` de `MiPlugin` (apartado 10):

```php
$this->loadExtension(new Extension\Model\ServicioAT());
```

A partir de ahí, `$servicio->totalHours()` está disponible en cualquier código que cargue el modelo. Además de `calculatePriceNet`, el modelo admite los puntos de extensión habituales de cualquier modelo (`saveBefore`, `save`, `deleteBefore`, `test`, `onChange`...).

## 5. Añadir una pestaña a `EditServicioAT`

La ficha del servicio (`FacturaScripts\Plugins\Servicios\Controller\EditServicioAT`) es un `EditController`, así que se extiende con `Extension/Controller/EditServicioAT.php`: `createViews()` añade la pestaña y `loadData()` carga sus datos. Este ejemplo añade una pestaña con las máquinas del cliente del servicio, reutilizando el XMLView `ListMaquinaAT` del plugin:

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Extension\Controller;

use Closure;
use FacturaScripts\Core\Where;

class EditServicioAT
{
    protected function createViews(): Closure
    {
        return function () {
            $this->addListView('ListMaquinaAT', 'MaquinaAT', 'machines', 'fa-solid fa-laptop-medical')
                ->addOrderBy(['idmaquina'], 'code', 2)
                ->addSearchFields(['nombre', 'numserie'])
                ->setSettings('btnDelete', false)
                ->setSettings('btnNew', false)
                ->setSettings('checkBoxes', false);
        };
    }

    protected function loadData(): Closure
    {
        return function ($viewName, $view) {
            if ($viewName === 'ListMaquinaAT') {
                $where = [Where::eq('codcliente', $this->mainTabModelValue('codcliente'))];
                $view->loadData('', $where);
            }
        };
    }
}
```

Se carga igual que la anterior:

```php
$this->loadExtension(new Extension\Controller\EditServicioAT());
```

La extensión de `createViews()` se ejecuta después de que la ficha cree sus pestañas, así que la nueva queda al final. La ficha identifica el registro principal con `mainTabModelValue()`; `idservicio` y cualquier otro campo del servicio se leen igual.

Para usar un modelo propio en la pestaña, créalo en tu plugin (tabla XML, modelo y XMLView) y filtra por `idservicio`. El plugin hace lo mismo con el historial (`ListServicioATLog`) y los trabajos (`EditTrabajoAT`).

## 6. Otros puntos de extensión

| Dónde | Nombre del punto | Qué recibe y qué hace |
|---|---|---|
| `Lib\ServiceToInvoice` | `estimation`, `deliveryNote`, `invoice` | `($service, $newDocument)`: se ejecuta con el documento ya preparado (cliente, agente, almacén, empresa, servicio) y antes de guardarlo. Devuelve el documento para sustituirlo, o nada para dejarlo como está. |
| `Lib\ServiceToInvoice` | `lineService` | `($service, $newLine)`: la línea de cabecera del servicio, antes de guardarla. |
| `Lib\ServiceToInvoice` | `lineWork` | `($doc, $work, $newLine)`: la línea de cada trabajo, antes de guardarla. |
| `Controller\NewServicioAT` | `load` | Se ejecuta al preparar los datos de la plantilla del asistente. |
| `Controller\NewServicioAT` | `saveNewCustomer`, `saveNewMachine`, `saveNewService` | Reciben el cliente, la máquina o el servicio antes de guardarlo; devolver el modelo lo sustituye. |
| `Model\ServicioAT` | `calculatePriceNet` | Se ejecuta tras sumar los trabajos y antes de guardar el neto. |
| `Controller\Informes\ReportServicioAT` | `run` | Se ejecuta tras cargar los datos del informe. |

Ejemplo de extensión de `ServiceToInvoice`, en `Extension/Lib/ServiceToInvoice.php`: copia la solución del servicio a las observaciones de la factura y añade a la línea de cada trabajo sus observaciones.

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Extension\Lib;

use Closure;

class ServiceToInvoice
{
    public function invoice(): Closure
    {
        return function ($service, $newInvoice) {
            $newInvoice->observaciones = $service->solucion;
            return $newInvoice;
        };
    }

    public function lineWork(): Closure
    {
        return function ($doc, $work, $newLine) {
            if ($work->observaciones) {
                $newLine->descripcion .= "\n" . $work->observaciones;
            }

            return $newLine;
        };
    }
}
```

Se carga con `$this->loadExtension(new Extension\Lib\ServiceToInvoice());`. Estos puntos se ejecutan en los tres sitios que generan documentos: los botones de la ficha y los dos endpoints de la API.

Ejemplo del asistente de alta, en `Extension/Controller/NewServicioAT.php`:

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Extension\Controller;

use Closure;
use FacturaScripts\Dinamic\Model\ServicioAT;

class NewServicioAT
{
    public function saveNewService(): Closure
    {
        return function (ServicioAT $service) {
            $service->observaciones = 'Alta desde el asistente';
            return $service;
        };
    }
}
```

### Generar documentos desde código

`Lib\ServiceToInvoice` tiene tres métodos estáticos, `estimation()`, `deliveryNote()` e `invoice()`, que reciben el servicio y devuelven `true` si han creado el documento. Con `ServiceToInvoice::generated()` se obtienen los documentos creados en la petición, y con `ServiceToInvoice::clear()` se reinicia esa lista. Los avisos (por ejemplo, que no hay trabajos con la acción pedida) se registran en el log y no se lanza ninguna excepción.

```php
use FacturaScripts\Dinamic\Lib\ServiceToInvoice;
use FacturaScripts\Dinamic\Model\ServicioAT;

$service = new ServicioAT();
if ($service->load(24) && $service->editable) {
    ServiceToInvoice::clear();
    if (ServiceToInvoice::invoice($service)) {
        foreach (ServiceToInvoice::generated() as $document) {
            echo $document->codigo;
        }
    }
}
```

Los métodos no comprueban si el servicio es editable: la ficha y la API lo exigen antes de llamarlos, y tu código debería hacer lo mismo.

## 7. Documentos de venta: `SalesHeaderHTMLMod`

El plugin registra en `Init.php` un mod de cabecera de los documentos de venta, `FacturaScripts\Plugins\Servicios\Mod\SalesHeaderHTMLMod`, que implementa `FacturaScripts\Core\Contract\SalesModInterface`:

```php
SalesHeaderHTML::addMod(new Mod\SalesHeaderHTMLMod());
```

Cuando el documento tiene un servicio asociado (`idservicio`), el mod añade en la cabecera el botón **Servicio**, que lleva a la ficha, y en el modal de datos un campo con el código del servicio. Si tu plugin necesita añadir algo parecido a los documentos de venta, crea una clase que implemente la misma interfaz y regístrala con `SalesHeaderHTML::addMod()`: `newBtnFields()` y `newModalFields()` devuelven los nombres de los campos y `renderField()` devuelve su HTML.

## 8. Stock, StockAvanzado y los trabajos

Con la gestión de stock activa (ajuste `disablestockmanagement` desactivado), `TrabajoAT` descuenta del almacén del servicio las cantidades de los trabajos con referencia y con acciones `0`, `1` o `3`, siempre que el producto controle stock. Se hace al crear, modificar y borrar el trabajo.

Si el plugin StockAvanzado está activo, `Init::init()` hace dos cosas más:

- Carga la extensión `Extension/Model/TrabajoAT.php`, que crea, actualiza y borra un `MovimientoStock` con `docmodel` igual a `TrabajoAT` y `docid` igual al `idtrabajo`.
- Registra el mod `FacturaScripts\Plugins\Servicios\Mod\StockMovementMod` con `StockMovementManager::addMod()`. Es una clase que implementa `FacturaScripts\Plugins\StockAvanzado\Contract\StockMovementModInterface` con un método `run(?int $idproduct = null)`: StockAvanzado lo llama al reconstruir el stock de un producto (o de todos) y el mod vuelve a generar los movimientos de los trabajos que aún no tienen uno.

Así, StockAvanzado reconstruye el stock sin perder los consumos de los servicios. Cualquier plugin que necesite que sus propios movimientos sobrevivan a esa reconstrucción puede registrar un mod del mismo tipo.

## 9. Impresión, ticket e informe

- **PDF y correo.** `Init::init()` registra los exportadores del servicio con `ExportManager::addOptionModel()`: si PlantillasPDF está activo, `PlantillasPDFserviciosExport` (opción `PDF`) y `PlantillasMAILserviciosExport` (opción `MAIL`); si no, `PDFserviciosExport` y `MAILserviciosExport`. El nombre de clase se resuelve en `FacturaScripts\Dinamic\Lib\Export`, y gana la última opción registrada para ese modelo según su prioridad (cuarto parámetro, `0` por defecto). Para sustituir el PDF desde tu plugin, crea una clase en `Lib/Export` que herede de `PDFserviciosExport` y regístrala con una prioridad mayor:

```php
ExportManager::addOptionModel('MiServicioPDFExport', 'PDF', 'ServicioAT', 10);
```

- **Ticket.** Con el plugin Tickets activo se registra el formato del servicio, `FacturaScripts\Plugins\Servicios\Lib\Tickets\Service`, con `SendTicket::addFormat(Service::class, 'ServicioAT', 'service')`. La clase hereda de `BaseTicket` y usa extensiones, así que se puede modificar.
- **Informe.** `ReportServicioAT` solo existe en `Dinamic` si el plugin de informes está activo. Su plantilla admite añadir contenido con extensiones de vista HTML en cinco posiciones: `startDoc`, `afterKpis`, `afterGraphics`, `afterStatus` y `endDoc`. Cada una es un archivo `Extension/View/ReportServicioAT_<posición>.html.twig` de tu plugin.

## 10. `Init.php` completo del ejemplo

Todas las extensiones anteriores se cargan en el `init()` de tu plugin. La clase `MiServicioPDFExport` debe existir en `Lib/Export` de tu plugin (apartado 9):

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin;

use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Dinamic\Lib\ExportManager;

final class Init extends InitClass
{
    public function init(): void
    {
        $this->loadExtension(new Extension\Model\ServicioAT());
        $this->loadExtension(new Extension\Controller\EditServicioAT());
        $this->loadExtension(new Extension\Controller\NewServicioAT());
        $this->loadExtension(new Extension\Lib\ServiceToInvoice());

        // un PDF propio para los servicios, con más prioridad que el del plugin
        ExportManager::addOptionModel('MiServicioPDFExport', 'PDF', 'ServicioAT', 10);
    }

    public function uninstall(): void
    {
    }

    public function update(): void
    {
    }
}
```

## Ver también

- [Cómo usar la API de Servicios](api.md)
- [Cómo registrar los trabajos y facturar un servicio](../User/trabajos-y-facturacion.md)
- [Configuración de Servicios](../User/configuracion.md)
