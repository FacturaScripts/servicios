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

use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\EmailNotification;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Plugins\Servicios\Cron;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * Tests del aviso diario del cron a los clientes de los servicios que empiezan mañana.
 */
final class CronTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    /**
     * Establece los ajustes por defecto (almacén, empresa...) para poder crear servicios.
     */
    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
    }

    /**
     * Con la notificación activada, un cliente sin email se omite sin errores
     * (antes MailNotifier::send() recibía null y lanzaba un TypeError).
     */
    public function testCustomerWithoutEmailIsSkipped(): void
    {
        $this->setNotificationEnabled(true);

        $customer = $this->getRandomCustomer();
        $customer->email = '';
        $this->assertTrue($customer->save(), 'customer-cant-save');
        $service = $this->createTomorrowService($customer->codcliente);

        MiniLog::clear();
        $this->runNotify();
        $this->assertEmpty(MiniLog::read('', ['error', 'critical']), 'errors-sending-notification');

        // limpiamos
        $this->setNotificationEnabled(false);
        $this->assertTrue($service->delete(), 'service-cant-delete');
        $this->assertTrue($customer->getDefaultAddress()->delete(), 'address-cant-delete');
        $this->assertTrue($customer->delete(), 'customer-cant-delete');
    }

    /**
     * Con la notificación desactivada no se intenta enviar nada, así que no se registra
     * el aviso «email-notification-disabled» (antes salía uno por servicio y día).
     */
    public function testDisabledNotificationDoesNothing(): void
    {
        $this->setNotificationEnabled(false);

        $customer = $this->getRandomCustomer();
        $customer->email = 'cron-test@example.com';
        $this->assertTrue($customer->save(), 'customer-cant-save');
        $service = $this->createTomorrowService($customer->codcliente);

        MiniLog::clear();
        $this->runNotify();
        foreach (MiniLog::read('', ['warning', 'error', 'critical']) as $item) {
            $this->assertNotEquals('email-notification-disabled', $item['original'], 'disabled-notification-warned');
        }

        // limpiamos
        $this->assertTrue($service->delete(), 'service-cant-delete');
        $this->assertTrue($customer->getDefaultAddress()->delete(), 'address-cant-delete');
        $this->assertTrue($customer->delete(), 'customer-cant-delete');
    }

    /**
     * Crea un servicio con fecha de mañana para el cliente indicado.
     *
     * @param string $codcliente cliente del servicio.
     *
     * @return ServicioAT
     */
    private function createTomorrowService(string $codcliente): ServicioAT
    {
        $service = new ServicioAT();
        $service->codalmacen = Tools::settings('default', 'codalmacen');
        $service->codcliente = $codcliente;
        $service->fecha = Tools::dateOperation(Tools::date(), '+1 day');
        $service->idempresa = Tools::settings('default', 'idempresa');
        $this->assertTrue($service->save(), 'service-cant-save');
        return $service;
    }

    /**
     * Ejecuta el envío de avisos del cron sin pasar por la programación del job.
     */
    private function runNotify(): void
    {
        $cron = new Cron('Servicios');
        $method = new \ReflectionMethod($cron, 'notifyTomorrowServices');
        $method->invoke($cron);
    }

    /**
     * Activa o desactiva la notificación «new-start-service», creándola si no existe.
     *
     * @param bool $enabled estado de la notificación.
     */
    private function setNotificationEnabled(bool $enabled): void
    {
        $notification = new EmailNotification();
        if (false === $notification->load(Cron::NOTIFICATION_START)) {
            $notification->name = Cron::NOTIFICATION_START;
            $notification->subject = Tools::trans('new-start-service');
            $notification->body = Tools::trans('new-start-service-body');
        }

        $notification->enabled = $enabled;
        $this->assertTrue($notification->save(), 'notification-cant-save');
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
