<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2026 Carlos Garcia Gomez <carlos@facturascripts.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\FirmaEjemplos;
use FacturaScripts\Dinamic\Lib\FirmaFuentes;
use FacturaScripts\Dinamic\Lib\FirmaPlantillaManager;
use FacturaScripts\Dinamic\Lib\FirmaSolicitudManager;
use FacturaScripts\Dinamic\Model\FirmaPlantilla;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * Comprueba las plantillas legales de los servicios: ejemplos, datos y dónde se guardan.
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
final class FirmaServiciosTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    /** Prepara la configuración por defecto. */
    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
    }

    /** El contrato no lleva datos de un servicio: se envía desde el cliente. */
    public function testContrato(): void
    {
        $this->assertNotNull(FirmaEjemplos::create());
        $template = FirmaPlantilla::findWhere([Where::eq('ejemplo', 'servicios')]);
        $this->assertNotNull($template);
        $this->assertSame([], $template->unknownKeys());
        $this->assertTrue($template->canBePublic());
        $this->assertTrue(FirmaFuentes::sendsFrom('ServicioAT'));
    }

    /** La orden de reparación lleva los datos del servicio, y lo que escribe el cliente vuelve a él. */
    public function testOrdenDeReparacion(): void
    {
        // otro test puede haberlas creado ya
        $this->assertNotNull(FirmaEjemplos::create());
        $this->assertSame(6, FirmaPlantilla::count());
        $template = FirmaPlantilla::findWhere([Where::eq('ejemplo', 'reparacion')]);
        $this->assertNotNull($template);
        $this->assertSame([], $template->unknownKeys());
        $this->assertFalse($template->activa);

        // la completamos y la activamos
        $template->texto = preg_replace('/\[COMPLETAR[^\]]*\]/', 'completado', $template->texto);
        $template->activa = true;
        $this->assertTrue($template->save());

        // la plantilla lleva la dirección de la empresa: sin ella no se puede enviar
        $company = Empresas::default();
        $company->direccion = $company->ciudad = $company->provincia = 'Prueba';
        $company->codpostal = '03001';
        $company->cifnif = 'B00000000';
        $this->assertTrue($company->save());

        $customer = $this->getRandomCustomer();
        $customer->email = 'cliente@example.com';
        $this->assertTrue($customer->save());
        $service = new ServicioAT();
        $service->codalmacen = Tools::settings('default', 'codalmacen');
        $service->codcliente = $customer->codcliente;
        $service->descripcion = 'No enciende';
        $service->idempresa = Tools::settings('default', 'idempresa');
        $service->telefono1 = '600000000';
        $this->assertTrue($service->save());

        $request = FirmaPlantillaManager::sendTo($template, $customer, [], [], [], $service);
        $this->assertNotNull($request);
        $this->assertSame('ServicioAT', $request->model_name);
        $this->assertSame($service->codigo, $request->templateData()['erp']['servicio_codigo']);
        $this->assertSame('No enciende', array_column($request->templateData()['campos'], 'propuesta', 'clave')['averia']);

        $signer = $request->getFirmantes()[0];
        $this->assertTrue(FirmaPlantillaManager::fill($signer, ['name' => 'Ana', 'fields' => [
            'accesorios' => 'Cargador', 'autorizo' => '1', 'averia' => 'No enciende ni carga', 'copia' => '1',
            'equipo' => 'Portátil', 'identificador_fiscal' => '00000000T', 'telefono' => '611111111',
        ]]));
        $this->assertTrue($signer->reload());
        $this->assertTrue(FirmaSolicitudManager::sign($signer, ['firma_data' => $this->png(), 'signer_name' => 'Ana']));
        $this->assertTrue($request->reload());

        $this->assertTrue(FirmaPlantillaManager::apply($request, ['averia', 'accesorios', 'telefono']));
        $this->assertTrue($service->reload());
        $this->assertSame('No enciende ni carga', $service->descripcion);
        $this->assertSame('Cargador', $service->material);
        $this->assertSame('611111111', $service->telefono1);

        // lo que no se ha marcado no cambia
        $this->assertTrue($customer->reload());
        $this->assertNotSame('00000000T', $customer->cifnif);

        // al borrar el servicio, lo firmado se conserva
        $this->assertTrue($service->delete());
        $this->assertTrue($request->reload());
        $this->assertSame('signed', $request->status);
    }

    /**
     * Firma de ejemplo.
     *
     * @return string
     */
    private function png(): string
    {
        $image = imagecreatetruecolor(20, 10);
        ob_start();
        imagepng($image);
        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    /** Necesita una versión de FirmarDocumentos que admita datos de otros plugins. */
    protected function setUp(): void
    {
        if (false === class_exists('FacturaScripts\\Plugins\\FirmarDocumentos\\Lib\\FirmaFuenteBase')) {
            $this->markTestSkipped('FirmarDocumentos 2.0');
        }
    }

    /** Comprueba que no queden errores en el log. */
    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
