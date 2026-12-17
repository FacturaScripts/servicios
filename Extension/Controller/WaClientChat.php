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

namespace FacturaScripts\Plugins\Servicios\Extension\Controller;

use Closure;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\ServicioAT;

/**
 * Extensión de la pantalla de una conversación del plugin WhatsAppClient (WaClientChat). Añade al final del lateral
 * el bloque «Servicios» con los servicios de cada cliente vinculado a la conversación (fsc.related.customers): primero
 * los abiertos y luego los más recientes, y como mucho MAX_SERVICES por cliente. Si un cliente tiene más, el bloque
 * enlaza a la pestaña de servicios de su ficha. Solo se carga si WhatsAppClient está activo (Init::init()).
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class WaClientChat
{
    /** Servicios que se muestran, como mucho, de cada cliente. */
    const MAX_SERVICES = 10;

    /**
     * Añade el bloque «Servicios» detrás de los del plugin (archivos tiene el orden 30) y del de proyectos (100), si
     * el usuario tiene acceso a los servicios y la conversación tiene algún cliente vinculado.
     *
     * @return Closure
     */
    public function createInfoBlocks(): Closure
    {
        return function () {
            if (empty($this->related['customers']) || false === $this->user->can('EditServicioAT')) {
                return;
            }

            $this->addInfoBlock('services', 'Block/WaClientChatServices.html.twig', 110);
        };
    }

    /**
     * Devuelve, por cada cliente vinculado a la conversación, sus servicios. Cada elemento tiene:
     * - customer: el cliente.
     * - services: sus servicios (ServicioAT[]), como mucho MAX_SERVICES.
     * - count: el total de servicios del cliente.
     * - url: la pestaña de servicios de la ficha del cliente, con el listado completo.
     * Lo usa la plantilla Block/WaClientChatServices.html.twig como fsc.customerServices().
     *
     * @return Closure
     */
    public function customerServices(): Closure
    {
        return function (): array {
            $limit = \FacturaScripts\Plugins\Servicios\Extension\Controller\WaClientChat::MAX_SERVICES;
            $orderBy = ['editable' => 'DESC', 'fecha' => 'DESC', 'hora' => 'DESC', 'idservicio' => 'DESC'];

            $list = [];
            foreach ($this->related['customers'] as $customer) {
                $where = [Where::eq('codcliente', $customer->codcliente)];
                $list[] = [
                    'customer' => $customer,
                    'services' => ServicioAT::all($where, $orderBy, 0, $limit),
                    'count' => ServicioAT::count($where),
                    'url' => $customer->url() . '&activetab=ListServicioAT',
                ];
            }

            return $list;
        };
    }
}
