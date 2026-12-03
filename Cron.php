<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2020-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\Servicios;

use FacturaScripts\Core\Lib\Email\MailNotifier;
use FacturaScripts\Core\Template\CronClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\EmailNotification;
use FacturaScripts\Dinamic\Model\ServicioAT;

/**
 * Tareas programadas del plugin.
 */
class Cron extends CronClass
{
    /** Nombre de la notificación que avisa al cliente de que su servicio empieza al día siguiente. */
    const NOTIFICATION_START = 'new-start-service';

    /**
     * Cada día a las 8:00 avisa por correo al cliente de los servicios que empiezan al día siguiente (notificación «new-start-service»).
     */
    public function run(): void
    {
        $this->job('send-service-notification')
            ->everyDayAt(8)
            ->run(function () {
                $this->notifyTomorrowServices();
            });
    }

    /**
     * Envía la notificación «new-start-service» a los clientes de los servicios editables (abiertos) con fecha de mañana.
     * Si la notificación no existe o está desactivada no hace nada, y omite los clientes sin email.
     */
    protected function notifyTomorrowServices(): void
    {
        $notification = new EmailNotification();
        if (false === $notification->load(self::NOTIFICATION_START) || false === $notification->enabled) {
            return;
        }

        $where = [
            Where::eq('fecha', Tools::dateOperation(Tools::date(), '+1 day')),
            Where::eq('editable', true)
        ];
        foreach (ServicioAT::all($where, ['idservicio' => 'ASC']) as $servicio) {
            $cliente = $servicio->getCustomer();
            if (empty($cliente->email)) {
                continue;
            }

            MailNotifier::send(self::NOTIFICATION_START, $cliente->email, $cliente->nombre, [
                'number' => $servicio->idservicio,
                'code' => $servicio->codigo,
                'date' => $servicio->fecha,
                'name' => $cliente->nombre,
                'url' => Tools::siteUrl() . '/EditServicioAT?code=' . $servicio->idservicio
            ]);
        }
    }
}
