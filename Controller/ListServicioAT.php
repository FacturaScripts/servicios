<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2020-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\Servicios\Controller;

use FacturaScripts\Core\DataSrc\Almacenes;
use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\EstadoAT;
use FacturaScripts\Dinamic\Model\TrabajoAT;

/**
 * Description of ListServicioAT
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class ListServicioAT extends ListController
{
    /** @var EstadoAT[] */
    protected $serviceStatus;

    /**
     * Datos de la página: menú de ventas, título «services».
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'sales';
        $data['title'] = 'services';
        $data['icon'] = 'fa-solid fa-headset';
        return $data;
    }

    /**
     * Crea las pestañas: servicios activos, cerrados, trabajos y máquinas.
     */
    protected function createViews()
    {
        $this->createViewsServices();
        $this->createViewsServicesClosed();
        $this->createViewsWorks();
        $this->createViewsMachines();
    }

    /**
     * Añade el listado de máquinas.
     *
     * @param string $viewName nombre de la vista.
     */
    protected function createViewsMachines(string $viewName = 'ListMaquinaAT'): void
    {
        $manufacturers = $this->codeModel->all('fabricantes', 'codfabricante', 'nombre');
        $agents = $this->codeModel->all('agentes', 'codagente', 'nombre');

        $valuesWhere = [
            ['label' => Tools::trans('all'), 'where' => []],
            ['label' => Tools::trans('only-active'), 'where' => [Where::eq('activo', true)]],
            ['label' => Tools::trans('inactive'), 'where' => [Where::eq('activo', false)]],
        ];

        $this->addView($viewName, 'MaquinaAT', 'machines', 'fa-solid fa-laptop-medical')
            ->addOrderBy(['idmaquina'], 'code', 2)
            ->addOrderBy(['fecha'], 'date')
            ->addOrderBy(['nombre'], 'name')
            ->addOrderBy(['referencia'], 'reference')
            ->addSearchFields(['descripcion', 'idmaquina', 'nombre', 'numserie', 'referencia'])
            ->addFilterPeriod('fecha', 'date', 'fecha')
            ->addFilterSelectWhere('activo', $valuesWhere)
            ->addFilterSelect('codfabricante', 'manufacturer', 'codfabricante', $manufacturers)
            ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
            ->addFilterSelect('codagente', 'agent', 'codagente', $agents);
    }

    /**
     * Añade el listado de servicios abiertos (editables).
     *
     * @param string $viewName nombre de la vista.
     */
    protected function createViewsServices(string $viewName = 'ListServicioAT'): void
    {
        $agents = $this->codeModel->all('agentes', 'codagente', 'nombre');
        $users = $this->codeModel->all('users', 'nick', 'nick');
        $types = $this->codeModel->all('serviciosat_tipos', 'id', 'name');
        $priority = $this->codeModel->all('serviciosat_prioridades', 'id', 'nombre');
        $warehouses = Almacenes::codeModel();

        // obtenemos los estados editables
        $valuesWhere = [
            ['label' => Tools::trans('only-active'), 'where' => [Where::eq('editable', true)]],
            ['label' => '------', 'where' => [Where::eq('editable', true)]],
        ];
        foreach ($this->getServiceStatus() as $estado) {
            if ($estado->editable) {
                $valuesWhere[] = [
                    'label' => $estado->nombre,
                    'where' => [Where::eq('idestado', $estado->id)]
                ];
            }
        }

        $this->addView($viewName, 'ServicioAT', 'open-services', 'fa-solid fa-lock-open')
            ->addOrderBy(['fecha', 'hora'], 'date', 2)
            ->addOrderBy(['idprioridad'], 'priority')
            ->addOrderBy(['idservicio'], 'code')
            ->addOrderBy(['neto'], 'net')
            ->addSearchFields(['codigo', 'descripcion', 'idservicio', 'material', 'observaciones', 'solucion', 'telefono1', 'telefono2'])
            ->addFilterPeriod('fecha', 'date', 'fecha')
            ->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', $warehouses)
            ->addFilterSelect('idtipo', 'type', 'idtipo', $types)
            ->addFilterSelectWhere('status', $valuesWhere)
            ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
            ->addFilterAutocomplete('idmaquina', 'machine', 'idmaquina|idmaquina2|idmaquina3|idmaquina4', 'serviciosat_maquinas', 'idmaquina', 'nombre')
            ->addFilterSelect('nick', 'user', 'nick', $users)
            ->addFilterSelect('asignado', 'assigned', 'asignado', $users)
            ->addFilterSelect('codagente', 'agent', 'codagente', $agents)
            ->addFilterNumber('netogt', 'net', 'neto', '>=')
            ->addFilterNumber('netolt', 'net', 'neto', '<=')
            ->addFilterSelect('idprioridad', 'priority', 'idprioridad', $priority);

        $this->setServicesColors($viewName);
    }

    /**
     * Añade el listado de servicios cerrados (no editables).
     *
     * @param string $viewName nombre de la vista.
     */
    protected function createViewsServicesClosed(string $viewName = 'ListServicioAT-closed'): void
    {
        $agents = $this->codeModel->all('agentes', 'codagente', 'nombre');
        $users = $this->codeModel->all('users', 'nick', 'nick');
        $priority = $this->codeModel->all('serviciosat_prioridades', 'id', 'nombre');
        $types = $this->codeModel->all('serviciosat_tipos', 'id', 'name');
        $warehouses = Almacenes::codeModel();

        // obtenemos los estados no editables
        $valuesWhere = [
            ['label' => Tools::trans('only-closed'), 'where' => [Where::eq('editable', false)]],
            ['label' => '------', 'where' => [Where::eq('editable', false)]],
        ];
        foreach ($this->getServiceStatus() as $estado) {
            if (false === $estado->editable) {
                $valuesWhere[] = [
                    'label' => $estado->nombre,
                    'where' => [Where::eq('idestado', $estado->id)]
                ];
            }
        }

        $this->addView($viewName, 'ServicioAT', 'closed', 'fa-solid fa-lock')
            ->addOrderBy(['fecha', 'hora'], 'date', 2)
            ->addOrderBy(['idprioridad'], 'priority')
            ->addOrderBy(['idservicio'], 'code')
            ->addOrderBy(['neto'], 'net')
            ->addSearchFields(['codigo', 'descripcion', 'idservicio', 'material', 'observaciones', 'solucion', 'telefono1', 'telefono2'])
            ->addFilterPeriod('fecha', 'date', 'fecha')
            ->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', $warehouses)
            ->addFilterSelect('idtipo', 'type', 'idtipo', $types)
            ->addFilterSelectWhere('status', $valuesWhere)
            ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
            ->addFilterAutocomplete('idmaquina', 'machine', 'idmaquina|idmaquina2|idmaquina3|idmaquina4', 'serviciosat_maquinas', 'idmaquina', 'nombre')
            ->addFilterSelect('nick', 'user', 'nick', $users)
            ->addFilterSelect('asignado', 'assigned', 'asignado', $users)
            ->addFilterSelect('codagente', 'agent', 'codagente', $agents)
            ->addFilterNumber('netogt', 'net', 'neto', '>=')
            ->addFilterNumber('netolt', 'net', 'neto', '<=')
            ->addFilterSelect('idprioridad', 'priority', 'idprioridad', $priority);

        $this->setServicesColors($viewName);
    }

    /**
     * Añade el listado de trabajos (modelo join TrabajoServicio).
     *
     * @param string $viewName nombre de la vista.
     */
    protected function createViewsWorks(string $viewName = 'ListTrabajoAT'): void
    {
        $agents = $this->codeModel->all('agentes', 'codagente', 'nombre');
        $users = $this->codeModel->all('users', 'nick', 'nick');

        $statuses = [];
        foreach (TrabajoAT::getAvailableStatus() as $key => $value) {
            $statuses[] = ['code' => $key, 'description' => $value];
        }

        $this->addView($viewName, 'Join\TrabajoServicio', 'work', 'fa-solid fa-stethoscope')
            ->addOrderBy(['serviciosat_trabajos.fechainicio', 'serviciosat_trabajos.horainicio'], 'from-date')
            ->addOrderBy(['serviciosat_trabajos.fechafin', 'serviciosat_trabajos.horafin'], 'until-date')
            ->addOrderBy(['serviciosat_trabajos.idservicio', 'serviciosat_trabajos.idtrabajo'], 'service', 2)
            ->addOrderBy(['serviciosat_trabajos.cantidad'], 'quantity')
            ->addOrderBy(['serviciosat_trabajos.precio'], 'price')
            ->addSearchFields(['serviciosat.codigo', 'serviciosat_trabajos.descripcion', 'serviciosat_trabajos.observaciones', 'serviciosat_trabajos.referencia'])
            ->addFilterDatePicker('fechainicio', 'from-date', 'serviciosat_trabajos.fechainicio', '>=')
            ->addFilterDatePicker('fechafin', 'until-date', 'serviciosat_trabajos.fechafin', '<=')
            ->addFilterSelect('nick', 'user', 'serviciosat_trabajos.nick', $users)
            ->addFilterSelect('codagente', 'agent', 'serviciosat_trabajos.codagente', $agents)
            ->addFilterAutocomplete('codcliente', 'customer', 'serviciosat.codcliente', 'clientes', 'codcliente', 'nombre')
            ->addFilterAutocomplete('referencia', 'reference', 'serviciosat_trabajos.referencia', 'variantes', 'referencia', 'referencia')
            ->addFilterNumber('quantity-gt', 'quantity', 'serviciosat_trabajos.cantidad', '>=')
            ->addFilterNumber('quantity-lt', 'quantity', 'serviciosat_trabajos.cantidad', '<=')
            ->addFilterNumber('price-gt', 'price', 'serviciosat_trabajos.precio', '>=')
            ->addFilterNumber('price-lt', 'price', 'serviciosat_trabajos.precio', '<=')
            ->addFilterSelect('status', 'action', 'serviciosat_trabajos.estado', $statuses)
            ->setSettings('btnDelete', false)
            ->setSettings('btnNew', false)
            ->setSettings('checkBoxes', false);
    }

    /**
     * Devuelve los estados de servicio, cargándolos una sola vez.
     *
     * @return EstadoAT[]
     */
    protected function getServiceStatus(): array
    {
        if (empty($this->serviceStatus)) {
            $this->serviceStatus = EstadoAT::all();
        }

        return $this->serviceStatus;
    }

    /**
     * Añade a la fila 'status' de la vista una opción de color por cada estado que tenga color.
     * Si la vista no tiene fila 'status' (por ejemplo, porque otro plugin ha cambiado su XMLView), no hace nada.
     *
     * @param string $viewName
     */
    protected function setServicesColors(string $viewName): void
    {
        $row = $this->views[$viewName]->getRow('status');
        if (empty($row)) {
            return;
        }

        // asignamos colores
        foreach ($this->getServiceStatus() as $estado) {
            if (empty($estado->color)) {
                continue;
            }

            $row->options[] = [
                'tag' => 'option',
                'children' => [],
                'color' => $estado->color,
                'fieldname' => 'idestado',
                'text' => $estado->id,
                'title' => $estado->nombre
            ];
        }
    }
}
