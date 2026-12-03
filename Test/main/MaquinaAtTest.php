<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2024-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\MaquinaAT;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
final class MaquinaAtTest extends TestCase
{
    use LogErrorsTrait;
    use RandomDataTrait;

    public function testActive(): void
    {
        // una máquina nueva está activa por defecto
        $machine = new MaquinaAT();
        $this->assertTrue($machine->activo);

        $machine->nombre = 'Test active machine';
        $this->assertTrue($machine->save());

        // la desactivamos
        $machine->activo = false;
        $this->assertTrue($machine->save());

        // recargamos y comprobamos que sigue desactivada
        $reloaded = new MaquinaAT();
        $this->assertTrue($reloaded->load($machine->idmaquina));
        $this->assertFalse((bool)$reloaded->activo);

        // eliminamos
        $this->assertTrue($machine->delete());
    }

    public function testCreate(): void
    {
        // creamos un cliente
        $customer = $this->getRandomCustomer();
        $this->assertTrue($customer->save());

        // creamos la maquina
        $machine = new MaquinaAT();
        $machine->nombre = 'Test machine';
        $machine->codcliente = $customer->codcliente;
        $this->assertTrue($machine->save(), 'Error creating MaquinaAT');

        // eliminamos
        $this->assertTrue($machine->delete());
        $this->assertTrue($customer->delete());
    }

    public function testEscapeHtml(): void
    {
        $html = '<br/>';
        $escaped = Tools::noHtml($html);

        // creamos una máquina
        $machine = new MaquinaAT();
        $machine->descripcion = $html;
        $machine->nombre = $html;
        $machine->numserie = $html;
        $machine->referencia = $html;
        $this->assertTrue($machine->save(), 'Error creating MaquinaAT with HTML');

        // comprobamos que se ha escapado
        $this->assertEquals($escaped, $machine->descripcion);
        $this->assertEquals($escaped, $machine->nombre);
        $this->assertEquals($escaped, $machine->numserie);
        $this->assertEquals($escaped, $machine->referencia);

        // eliminamos
        $this->assertTrue($machine->delete());
    }

    /**
     * El nombre de la máquina es obligatorio: sin nombre (o solo con espacios) no se guarda.
     */
    public function testNameRequired(): void
    {
        $machine = new MaquinaAT();
        $this->assertFalse($machine->save(), 'machine-saved-without-name');

        $machine->nombre = '   ';
        $this->assertFalse($machine->save(), 'machine-saved-with-blank-name');

        $machine->nombre = 'Test named machine';
        $this->assertTrue($machine->save(), 'machine-cant-save');

        // eliminamos
        $this->assertTrue($machine->delete());
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
