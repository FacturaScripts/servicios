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

namespace FacturaScripts\Plugins\Servicios\Lib\Export;

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Plugins\PlantillasPDF\Lib\Export\PDFExport;

/**
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class PlantillasPDFserviciosExport extends PDFExport
{
    /**
     * @param ServicioAT $model
     * @param array $columns
     * @param string $title
     *
     * @return bool
     */
    public function addModelPage($model, $columns, $title = ''): bool
    {
        $this->setFileName($title);
        if (isset($model->idempresa)) {
            $this->template->setEmpresa($model->idempresa);
        }
        $this->template->setHeaderTitle($title);

        $this->template->initMpdf();
        $this->template->initHtml();

        $this->serviceData($model, $columns);
        $this->descriptionData($model);
        $this->materialData($model);
        $this->solutionData($model);
        $this->observationData($model);
        $this->machineData($model);
        $this->workData($model);
        $this->footerData($model);
        return false;
    }

    /**
     * Escribe la descripción del servicio, si hay y está activada en los ajustes.
     *
     * @param ServicioAT $model servicio.
     */
    protected function descriptionData(ServicioAT $model): void
    {
        if (empty($model->descripcion)
            || false === (bool)Tools::settings('servicios', 'print_pdf_description', false)) {
            return;
        }

        $headers = [Tools::trans('description')];
        $rows = [[nl2br($model->descripcion)]];
        $this->addTablePage($headers, $rows, [], '');
    }

    /**
     * Escribe el pie de texto configurado.
     *
     * @param ServicioAT $model servicio.
     */
    protected function footerData(ServicioAT $model): void
    {
        $this->template->writeHTML(nl2br(Tools::settings('servicios', 'print_pdf_footer_text', '')));
    }

    /**
     * Añade la tabla con la información de las máquinas del servicio, si la opción está activada.
     *
     * @param ServicioAT $model
     */
    protected function machineData(ServicioAT $model): void
    {
        $machines = $model->getMachines();
        if (empty($machines) || false === (bool)Tools::settings('servicios', 'print_pdf_machine_info', false)) {
            return;
        }

        $headers = [
            Tools::trans('name'),
            Tools::trans('serial-number'),
            Tools::trans('description'),
        ];

        $rows = [];
        foreach ($machines as $machine) {
            $rows[] = [
                $machine->nombre,
                $machine->numserie,
                $machine->descripcion,
            ];
        }

        $this->addTablePage($headers, $rows, [], Tools::trans('machines'));
    }

    /**
     * Escribe el material del servicio, si hay y está activado en los ajustes.
     *
     * @param ServicioAT $model servicio.
     */
    protected function materialData(ServicioAT $model): void
    {
        if (empty($model->material)
            || false === (bool)Tools::settings('servicios', 'print_pdf_material', false)) {
            return;
        }

        $headers = [Tools::trans('material')];
        $rows = [[nl2br($model->material)]];
        $this->addTablePage($headers, $rows, [], '');
    }

    /**
     * Escribe las observaciones del servicio, si hay y están activadas en los ajustes.
     *
     * @param ServicioAT $model servicio.
     */
    protected function observationData(ServicioAT $model): void
    {
        if (empty($model->observaciones)
            || false === (bool)Tools::settings('servicios', 'print_pdf_observations', false)) {
            return;
        }

        $headers = [Tools::trans('observations')];
        $rows = [[nl2br($model->observaciones)]];
        $this->addTablePage($headers, $rows, [], '');
    }

    /**
     * Añade la tabla con los datos generales del servicio, excluyendo los campos desactivados en la configuración.
     *
     * @param ServicioAT $model
     * @param array $columns
     */
    protected function serviceData(ServicioAT $model, array $columns): void
    {
        $excludeFields = ['idmaquina', 'idtipo', 'neto', 'codalmacen', 'idprioridad', 'material', 'descripcion', 'solucion', 'observaciones'];

        if (empty($model->fechagarantia)) {
            $excludeFields[] = 'fechagarantia';
        }

        if (false === (bool)Tools::settings('servicios', 'print_pdf_agent', false)) {
            $excludeFields[] = 'codagente';
        }

        if (false === (bool)Tools::settings('servicios', 'print_pdf_assigned', false)) {
            $excludeFields[] = 'asignado';
        }

        $dataModel = $this->getModelColumnsData($model, $columns);
        foreach ($excludeFields as $field) {
            if (isset($dataModel[$field])) {
                unset($dataModel[$field]);
            }
        }

        $subject = $model->getSubject();
        $tipoidfiscal = empty($subject->tipoidfiscal) ? Tools::trans('cifnif') : $subject->tipoidfiscal;
        $dataModel[$tipoidfiscal] = [
            'title' => $tipoidfiscal,
            'value' => $subject->cifnif,
        ];

        $dataModel['address'] = [
            'title' => Tools::trans('address'),
            'value' => $subject->getDefaultAddress()->direccion,
        ];

        $this->template->addDualColumnTable($dataModel);
    }

    /**
     * Escribe la solución del servicio, si hay y está activada en los ajustes.
     *
     * @param ServicioAT $model servicio.
     */
    protected function solutionData(ServicioAT $model): void
    {
        if (empty($model->solucion)
            || false === (bool)Tools::settings('servicios', 'print_pdf_solution', false)) {
            return;
        }

        $headers = [Tools::trans('solution')];
        $rows = [[nl2br($model->solucion)]];
        $this->addTablePage($headers, $rows, [], '');
    }

    /**
     * Añade la tabla con los trabajos del servicio, si la opción está activada.
     *
     * @param ServicioAT $model
     */
    protected function workData(ServicioAT $model): void
    {
        if (false === (bool)Tools::settings('servicios', 'print_pdf_works', false)) {
            return;
        }

        // sin trabajos no pintamos la tabla, que saldría solo con la cabecera
        $works = $model->getTrabajos();
        if (empty($works)) {
            return;
        }

        $headers = [
            Tools::trans('from-date'),
            Tools::trans('from-hour'),
            Tools::trans('until-date'),
            Tools::trans('until-hour'),
            Tools::trans('observations'),
        ];

        if (Tools::settings('servicios', 'print_pdf_work_reference', false)) {
            $headers[] = Tools::trans('reference');
        }

        if (Tools::settings('servicios', 'print_pdf_work_description', false)) {
            $headers[] = Tools::trans('description');
        }

        if (Tools::settings('servicios', 'print_pdf_work_quantity', false)) {
            $headers[] = Tools::trans('quantity');
        }

        if (Tools::settings('servicios', 'print_pdf_work_price', false)) {
            $headers[] = Tools::trans('price');
        }

        if (Tools::settings('servicios', 'print_pdf_work_hours', false)) {
            $headers[] = Tools::trans('hours');
        }

        $rows = [];
        foreach ($works as $work) {
            $dataWork = [
                $work->fechainicio,
                $work->horainicio,
                $work->fechafin,
                $work->horafin,
                nl2br($work->observaciones)
            ];

            if (Tools::settings('servicios', 'print_pdf_work_reference', false)) {
                $dataWork[] = $work->referencia;
            }

            if (Tools::settings('servicios', 'print_pdf_work_description', false)) {
                $dataWork[] = $work->descripcion;
            }

            if (Tools::settings('servicios', 'print_pdf_work_quantity', false)) {
                $dataWork[] = $work->cantidad;
            }

            if (Tools::settings('servicios', 'print_pdf_work_price', false)) {
                $dataWork[] = Tools::money($work->precio);
            }

            if (Tools::settings('servicios', 'print_pdf_work_hours', false)) {
                $dataWork[] = Tools::number($work->calculateHours());
            }

            $rows[] = $dataWork;
        }

        $this->addTablePage($headers, $rows, [], Tools::trans('works'));
    }
}