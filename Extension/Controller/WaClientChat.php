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
use FacturaScripts\Core\Lib\ControllerPermissions;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\ServicioAT;

/**
 * Extensión de la pantalla de una conversación del plugin WhatsAppClient (WaClientChat). Añade al final del lateral
 * el bloque «Servicios» con los servicios de cada cliente vinculado a la conversación (fsc.related.customers): primero
 * los abiertos y luego los más recientes, y como mucho MAX_SERVICES por cliente. Si el permiso de EditServicioAT es
 * de «solo datos propios», solo salen los servicios del agente o del usuario, con el mismo criterio que
 * OwnerDataTrait::getOwnerFilter() del core. Si un cliente tiene más, el bloque enlaza a la pestaña de servicios de su
 * ficha. Si ningún cliente tiene servicios que mostrar, el bloque no se añade. Solo se carga si WhatsAppClient está
 * activo (Init::init()).
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class WaClientChat
{
    /** Servicios que se muestran, como mucho, de cada cliente. */
    const MAX_SERVICES = 10;

    /**
     * Añade el bloque «Servicios» detrás de los del plugin (archivos tiene el orden 30) y del de proyectos (100), si
     * el usuario tiene acceso a los servicios y algún cliente vinculado a la conversación tiene servicios que pueda
     * ver. Sin servicios, el bloque no se añade y no deja hueco en el lateral.
     *
     * @return Closure
     */
    public function createInfoBlocks(): Closure
    {
        return function () {
            if (empty($this->related['customers']) || false === $this->user->can('EditServicioAT')) {
                return;
            }

            // solo con algún servicio que mostrar
            $codes = array_map(fn($customer) => $customer->codcliente, $this->related['customers']);
            $where = array_merge([Where::in('codcliente', $codes)], $this->servicesOwnerFilter());
            if (ServicioAT::count($where) === 0) {
                return;
            }

            $this->addInfoBlock('services', 'Block/WaClientChatServices.html.twig', 110);
        };
    }

    /**
     * Devuelve, por cada cliente vinculado a la conversación que tenga servicios que pueda ver el usuario
     * (servicesOwnerFilter()), sus servicios. Los clientes sin servicios no salen. Cada elemento tiene:
     * - customer: el cliente.
     * - services: sus servicios (ServicioAT[]), como mucho MAX_SERVICES.
     * - count: el total de servicios del cliente que puede ver el usuario.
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

            $owner = $this->servicesOwnerFilter();

            $list = [];
            foreach ($this->related['customers'] as $customer) {
                $where = array_merge([Where::eq('codcliente', $customer->codcliente)], $owner);
                $count = ServicioAT::count($where);
                if ($count === 0) {
                    continue;
                }

                $list[] = [
                    'customer' => $customer,
                    'services' => ServicioAT::all($where, $orderBy, 0, $limit),
                    'count' => $count,
                    'url' => $customer->url() . '&activetab=ListServicioAT',
                ];
            }

            return $list;
        };
    }

    /**
     * Devuelve el filtro de los servicios que puede ver el usuario: vacío si puede verlos todos y, si su permiso de
     * EditServicioAT es de «solo datos propios», los de su agente o los creados por él, agrupados con OR (como
     * OwnerDataTrait::getOwnerFilter() del core).
     *
     * @return Closure
     */
    public function servicesOwnerFilter(): Closure
    {
        return function (): array {
            $permissions = new ControllerPermissions($this->user, 'EditServicioAT');
            if (false === $permissions->onlyOwnerData) {
                return [];
            }

            $owner = [];
            if (false === empty($this->user->codagente)) {
                $owner[] = Where::eq('codagente', $this->user->codagente);
            }
            $owner[] = empty($owner)
                ? Where::eq('nick', $this->user->nick)
                : Where::orEq('nick', $this->user->nick);

            return [Where::sub($owner)];
        };
    }
}
