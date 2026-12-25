<?php
/**
 * Copyright (C) 2025-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Model\WorkEvent;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Core\WorkQueue;
use FacturaScripts\Dinamic\Lib\StockMovementManager;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\MovimientoStock;
use FacturaScripts\Dinamic\Model\Producto;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Dinamic\Model\Stock;
use FacturaScripts\Dinamic\Model\TrabajoAT;
use FacturaScripts\Plugins\Servicios\Migration\RebuildDuplicatedWorkMovements;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * Comprueba que los trabajos de un servicio restan stock y generan sus movimientos
 * solo cuando la gestión de stock de Servicios está activa.
 */
final class StockAvanzadoTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    /**
     * Prepara la configuración por defecto (empresa, almacén...) y los modelos del core,
     * que el test necesita para crear el servicio y el stock en una instalación nueva.
     */
    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
        self::loadCoreModels();
    }

    /**
     * La migración encola la reconstrucción solo de los productos con movimientos duplicados de un trabajo,
     * y al procesar la cola cada trabajo queda con un único movimiento.
     */
    public function testMigrationRebuildsOnlyProductsWithDuplicatedMovements(): void
    {
        Tools::settingsSet('servicios', 'disablestockmanagement', false);

        [$customer, $service, $product, $stock] = $this->createServiceWithStock();

        // creamos un trabajo del producto y otro de un segundo producto
        $work = new TrabajoAT();
        $work->idservicio = $service->idservicio;
        $work->referencia = $product->referencia;
        $work->cantidad = 1;
        $work->estado = TrabajoAT::STATUS_MAKE_DELIVERY_NOTE;
        $this->assertTrue($work->save(), 'Error creating TrabajoAT with stock');

        $other = $this->getRandomProduct();
        $other->nostock = false;
        $this->assertTrue($other->save(), 'Error creating other Producto');

        $otherWork = new TrabajoAT();
        $otherWork->idservicio = $service->idservicio;
        $otherWork->referencia = $other->referencia;
        $otherWork->cantidad = 1;
        $otherWork->estado = TrabajoAT::STATUS_MAKE_DELIVERY_NOTE;
        $this->assertTrue($otherWork->save(), 'Error creating other TrabajoAT');
        $this->assertEquals(1, $this->countWorkMovements($otherWork));

        // duplicamos el movimiento del primer trabajo, como hacía el mod antes de la corrección
        $movement = new MovimientoStock();
        $this->assertTrue($movement->loadWhere([
            Where::eq('docmodel', 'TrabajoAT'),
            Where::eq('docid', $work->idtrabajo)
        ]));
        $duplicate = new MovimientoStock();
        $duplicate->loadFromData($movement->toArray(), ['id']);
        $this->assertTrue($duplicate->save(), 'Error duplicating MovimientoStock');
        $this->assertEquals(2, $this->countWorkMovements($work));

        // descartamos las reconstrucciones que hayan encolado los guardados anteriores
        foreach ([$product, $other] as $item) {
            foreach (WorkEvent::all($this->rebuildEventsWhere($item), [], 0, 0) as $event) {
                $this->assertTrue($event->delete());
            }
        }

        // la migración solo encola el producto con el movimiento duplicado
        (new RebuildDuplicatedWorkMovements())->run();
        $this->assertEquals(1, WorkEvent::count($this->rebuildEventsWhere($product)));
        $this->assertEquals(0, WorkEvent::count($this->rebuildEventsWhere($other)));

        // al procesar la cola, el trabajo queda con un solo movimiento
        while (WorkQueue::run()) {
        }
        $this->assertEquals(1, $this->countWorkMovements($work));
        $this->assertEquals(1, $this->countWorkMovements($otherWork));

        $this->assertTrue($otherWork->delete());
        $this->cleanUp($customer, $service, $product, $stock);
        $this->assertTrue($other->delete());
    }

    /**
     * Con la gestión de stock de Servicios desactivada, reconstruir el stock no genera movimientos de trabajos.
     */
    public function testRebuildDoesNotGenerateMovementsWhenStockManagementDisabled(): void
    {
        Tools::settingsSet('servicios', 'disablestockmanagement', true);

        [$customer, $service, $product, $stock] = $this->createServiceWithStock();

        $work = new TrabajoAT();
        $work->idservicio = $service->idservicio;
        $work->referencia = $product->referencia;
        $work->cantidad = 1;
        $work->estado = TrabajoAT::STATUS_MAKE_DELIVERY_NOTE;
        $this->assertTrue($work->save(), 'Error creating TrabajoAT with stock');

        // reconstruimos el stock del producto del trabajo y el de otro producto
        $other = $this->getRandomProduct();
        $this->assertTrue($other->save(), 'Error creating other Producto');
        StockMovementManager::rebuild($product->idproducto);
        StockMovementManager::rebuild($other->idproducto);
        $this->assertEquals(0, $this->countWorkMovements($work), 'Movement generated with stock management disabled');

        $this->assertTrue($other->delete());
        $this->cleanUp($customer, $service, $product, $stock);
    }

    /**
     * Reconstruir el stock de un producto no debe duplicar los movimientos de los trabajos
     * de otros productos, y los del propio producto se regeneran una sola vez.
     */
    public function testRebuildOtherProductDoesNotDuplicateMovements(): void
    {
        Tools::settingsSet('servicios', 'disablestockmanagement', false);

        [$customer, $service, $product, $stock] = $this->createServiceWithStock();

        // creamos un trabajo pendiente de albarán
        $work = new TrabajoAT();
        $work->idservicio = $service->idservicio;
        $work->referencia = $product->referencia;
        $work->cantidad = 1;
        $work->estado = TrabajoAT::STATUS_MAKE_DELIVERY_NOTE;
        $this->assertTrue($work->save(), 'Error creating TrabajoAT with stock');
        $this->assertEquals(1, $this->countWorkMovements($work));

        // reconstruimos el stock de otro producto, dos veces
        $other = $this->getRandomProduct();
        $this->assertTrue($other->save(), 'Error creating other Producto');
        StockMovementManager::rebuild($other->idproducto);
        StockMovementManager::rebuild($other->idproducto);
        $this->assertEquals(1, $this->countWorkMovements($work), 'Movement duplicated by rebuilding another product');

        // reconstruimos el stock del propio producto: se regenera un solo movimiento
        StockMovementManager::rebuild($product->idproducto);
        $this->assertEquals(1, $this->countWorkMovements($work), 'Movement not regenerated once by own rebuild');

        $this->assertTrue($other->delete());
        $this->cleanUp($customer, $service, $product, $stock);
    }

    /**
     * Al cambiar la referencia de un trabajo, su movimiento pasa al producto nuevo y el anterior se queda sin él.
     */
    public function testUpdateReferenceMovesTheMovementToTheNewProduct(): void
    {
        Tools::settingsSet('servicios', 'disablestockmanagement', false);

        [$customer, $service, $product, $stock] = $this->createServiceWithStock();

        // creamos un segundo producto con stock
        $other = $this->getRandomProduct();
        $other->nostock = false;
        $other->ventasinstock = false;
        $this->assertTrue($other->save(), 'Error creating Producto');

        $otherStock = new Stock();
        $otherStock->referencia = $other->referencia;
        $otherStock->codalmacen = $service->codalmacen;
        $otherStock->cantidad = 10;
        $this->assertTrue($otherStock->save(), 'Error creating Stock');

        // creamos un trabajo del primer producto
        $work = new TrabajoAT();
        $work->idservicio = $service->idservicio;
        $work->referencia = $product->referencia;
        $work->cantidad = 3;
        $work->estado = TrabajoAT::STATUS_MAKE_INVOICE;
        $this->assertTrue($work->save(), 'Error creating TrabajoAT with stock');

        // cambiamos la referencia y la cantidad
        $work->referencia = $other->referencia;
        $work->cantidad = 2;
        $this->assertTrue($work->save(), 'Error updating TrabajoAT reference');

        // el stock vuelve al primer producto y se resta del segundo
        $stock->load($stock->id());
        $this->assertEquals(10, $stock->cantidad);
        $otherStock->load($otherStock->id());
        $this->assertEquals(8, $otherStock->cantidad);

        // el trabajo sigue teniendo un único movimiento, ahora del segundo producto
        $this->assertEquals(1, $this->countWorkMovements($work));
        $movement = new MovimientoStock();
        $this->assertTrue($movement->loadWhere([
            Where::eq('docmodel', 'TrabajoAT'),
            Where::eq('docid', $work->idtrabajo)
        ]));
        $this->assertEquals($other->referencia, $movement->referencia);
        $this->assertEquals($other->idproducto, $movement->idproducto);
        $this->assertEquals(-2, $movement->cantidad);

        // eliminamos
        $this->assertTrue($work->delete());
        $this->assertEquals(0, $this->countWorkMovements($work));
        $this->assertTrue($other->delete());
        $this->cleanUp($customer, $service, $product, $stock);
    }

    public function testUpdateStockWhenStockManagementDisabled(): void
    {
        Tools::settingsSet('servicios', 'disablestockmanagement', true);

        [$customer, $service, $product, $stock] = $this->createServiceWithStock();

        // creamos un trabajo
        $work = new TrabajoAT();
        $work->idservicio = $service->idservicio;
        $work->referencia = $product->referencia;
        $work->cantidad = 2;
        $work->estado = TrabajoAT::STATUS_MAKE_INVOICE;
        $this->assertTrue($work->save(), 'Error creating TrabajoAT with stock');

        // comprobamos que NO se ha restado el stock
        $stock->load($stock->id());
        $this->assertEquals(10, $stock->cantidad);

        // comprobamos que NO hay movimiento del trabajo, porque la gestión de stock está desactivada
        $movement = new MovimientoStock();
        $where = [
            Where::eq('referencia', $product->referencia),
            Where::eq('codalmacen', $service->codalmacen),
            Where::eq('docmodel', $work->modelClassName()),
            Where::eq('docid', $work->id())
        ];
        $this->assertFalse($movement->loadWhere($where), 'Stock movement found for TrabajoAT with stock management disabled');

        // eliminamos el trabajo
        $this->assertTrue($work->delete(), 'Error deleting TrabajoAT with stock');

        // seguimos sin encontrar movimiento del trabajo (nunca se llegó a crear)
        $this->assertFalse($movement->loadWhere($where), 'Stock movement for TrabajoAT still exists after deletion');

        // comprobamos que el stock sigue igual
        $stock->load($stock->id());
        $this->assertEquals(10, $stock->cantidad);

        $this->cleanUp($customer, $service, $product, $stock);
    }

    public function testUpdateStockWhenStockManagementEnabled(): void
    {
        Tools::settingsSet('servicios', 'disablestockmanagement', false);

        [$customer, $service, $product, $stock] = $this->createServiceWithStock();

        // creamos un trabajo
        $work = new TrabajoAT();
        $work->idservicio = $service->idservicio;
        $work->referencia = $product->referencia;
        $work->cantidad = 3;
        $work->estado = TrabajoAT::STATUS_MAKE_INVOICE;
        $this->assertTrue($work->save(), 'Error creating TrabajoAT with stock');

        // comprobamos que se ha restado el stock
        $stock->load($stock->id());
        $this->assertEquals(7, $stock->cantidad);

        // comprobamos que hay un movimiento del trabajo
        $movement = new MovimientoStock();
        $where = [
            Where::eq('referencia', $product->referencia),
            Where::eq('codalmacen', $service->codalmacen),
            Where::eq('docmodel', $work->modelClassName()),
            Where::eq('docid', $work->id())
        ];
        $this->assertTrue($movement->loadWhere($where), 'No stock movement found for TrabajoAT');

        // eliminamos el trabajo
        $this->assertTrue($work->delete(), 'Error deleting TrabajoAT with stock');

        // comprobamos que ya no existe el movimiento del trabajo
        $this->assertFalse($movement->loadWhere($where), 'Stock movement for TrabajoAT still exists after deletion');

        // comprobamos que se ha devuelto el stock
        $stock->load($stock->id());
        $this->assertEquals(10, $stock->cantidad);

        $this->cleanUp($customer, $service, $product, $stock);
    }

    /**
     * Elimina los datos creados por el test. El stock no se borra a mano: el core no permite eliminar un stock
     * con cantidad, así que se elimina en cascada al borrar el producto.
     *
     * @param Cliente $customer Cliente del servicio.
     * @param ServicioAT $service Servicio a eliminar.
     * @param Producto $product Producto a eliminar.
     * @param Stock $stock Stock del producto, que debe desaparecer con él.
     */
    protected function cleanUp(Cliente $customer, ServicioAT $service, Producto $product, Stock $stock): void
    {
        $this->assertTrue($service->delete());
        $this->assertTrue($customer->delete());
        $this->assertTrue($product->delete());
        $this->assertFalse($stock->exists(), 'Stock not removed when deleting the product');
    }

    /**
     * Cuenta los movimientos de stock que tiene un trabajo.
     *
     * @param TrabajoAT $work Trabajo a comprobar.
     *
     * @return int
     */
    protected function countWorkMovements(TrabajoAT $work): int
    {
        return count(MovimientoStock::all([
            Where::eq('docmodel', 'TrabajoAT'),
            Where::eq('docid', $work->idtrabajo)
        ], [], 0, 0));
    }

    protected function createServiceWithStock(): array
    {
        // creamos un cliente
        $customer = $this->getRandomCustomer();
        $this->assertTrue($customer->save());

        // creamos un servicio
        $service = new ServicioAT();
        $service->codalmacen = Tools::settings('default', 'codalmacen');
        $service->codcliente = $customer->codcliente;
        $service->descripcion = 'Test service';
        $service->idempresa = Tools::settings('default', 'idempresa');
        $this->assertTrue($service->save(), 'Error creating ServicioAT');

        // creamos un producto
        $product = $this->getRandomProduct();
        $product->precio = 17;
        $product->nostock = false;
        $product->ventasinstock = false;
        $this->assertTrue($product->save(), 'Error creating Producto');

        // añadimos stock
        $stock = new Stock();
        $stock->referencia = $product->referencia;
        $stock->codalmacen = Tools::settings('default', 'codalmacen');
        $stock->cantidad = 10;
        $this->assertTrue($stock->save(), 'Error creating Stock');

        return [$customer, $service, $product, $stock];
    }

    /**
     * Filtro de las reconstrucciones de movimientos pendientes de un producto en la cola de trabajos.
     *
     * @param Producto $product Producto a comprobar.
     *
     * @return Where[]
     */
    protected function rebuildEventsWhere(Producto $product): array
    {
        return [
            Where::eq('done', false),
            Where::eq('name', 'Model.Producto.rebuildStockMovements'),
            Where::eq('value', $product->idproducto)
        ];
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
