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

use Exception;
use FacturaScripts\Core\Lib\ExtendedController\BaseView;
use FacturaScripts\Core\Lib\ExtendedController\DocFilesTrait;
use FacturaScripts\Core\Lib\ExtendedController\EditController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\ServiceToInvoice;
use FacturaScripts\Dinamic\Model\Agente;
use FacturaScripts\Dinamic\Model\Almacen;
use FacturaScripts\Dinamic\Model\CategoriaAT;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Dinamic\Model\TipoAT;
use FacturaScripts\Dinamic\Model\TrabajoAT;
use FacturaScripts\Dinamic\Model\User;

/**
 * Description of EditServicioAT
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class EditServicioAT extends EditController
{
    use DocFilesTrait;

    /**
     * Nombre del modelo que edita el controlador.
     *
     * @return string
     */
    public function getModelClassName(): string
    {
        return 'ServicioAT';
    }

    /**
     * Datos de la página: menú de ventas, título «service», oculta en el menú.
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'sales';
        $data['title'] = 'service';
        $data['icon'] = 'fa-solid fa-headset';
        $data['showonmenu'] = false;
        return $data;
    }

    /**
     * Autocompletado. Para las máquinas solo ofrece las activas; el resto lo resuelve el core.
     *
     * @return array
     */
    protected function autocompleteAction(): array
    {
        $data = $this->requestGet(['source', 'fieldcode', 'fieldtitle', 'term']);
        if ($data['source'] !== 'serviciosat_maquinas') {
            return parent::autocompleteAction();
        }

        $where = [Where::eq('activo', true)];

        $result = [];
        foreach ($this->codeModel->search($data['source'], $data['fieldcode'], $data['fieldtitle'], $data['term'], $where) as $value) {
            $result[] = ['key' => Tools::fixHtml($value->code), 'value' => Tools::fixHtml($value->description)];
        }

        return empty($result)
            ? [['key' => null, 'value' => Tools::trans('no-data')]]
            : $result;
    }

    /**
     * Calculate the number of hours worked.
     *
     * @return bool
     */
    protected function calculateQuantity(): bool
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-modify');
            return true;
        } elseif (false === $this->validateFormToken()) {
            return true;
        }

        $model = new TrabajoAT();
        $code = $this->request->input('code', '');
        if (false === $model->load($code)) {
            Tools::log()->warning('record-not-found');
            return true;
        }

        // comprobamos que el usuario puede modificar el servicio del trabajo
        $service = new ServicioAT();
        if (
            false === $service->load($model->idservicio)
            || false === $this->checkOwnerData($service)
            || false === $service->editable
        ) {
            Tools::log()->warning('not-allowed-modify');
            return true;
        }

        $model->cantidad = $model->calculateHours();
        if ($model->save()) {
            Tools::log()->notice('record-updated-correctly');
            return true;
        }

        Tools::log()->warning('record-save-error');
        return true;
    }

    /**
     * Create the view to display.
     *
     * @throws Exception
     */
    protected function createViews()
    {
        parent::createViews();

        $this->setTabsPosition('top');

        $this->createViewsWorks();
        $this->createViewsCategories();
        $this->createViewsChecks();
        $this->createViewDocFiles();
        $this->createViewsInvoices();
        $this->createViewsDeliveryNotes();
        $this->createViewsEstimations();
        $this->createViewLogs();
    }

    /**
     * Add the categories of the service view.
     *
     * @param string $viewName
     * @return void
     */
    protected function createViewsCategories(string $viewName = 'EditServicioCategoriaAT'): void
    {
        $category = new CategoriaAT();
        if ($category->count() === 0) {
            return;
        }

        $this->addEditListView($viewName, 'ServicioCategoriaAT', 'categories', 'fa-solid fa-tags')
            ->setInLine(true);
    }

    /**
     * Add the checks of the service view.
     *
     * @param string $viewName
     * @return void
     */
    protected function createViewsChecks(string $viewName = 'EditServicioCheckAT'): void
    {
        $this->addEditListView($viewName, 'ServicioCheckAT', 'verifications', 'fa-solid fa-list-check')
            ->setInLine(true);
    }

    /**
     * @param string $viewName
     * @return void
     * @throws Exception
     */
    protected function createViewsDeliveryNotes(string $viewName = 'ListAlbaranCliente'): void
    {
        $this->addListView($viewName, 'AlbaranCliente', 'delivery-notes', 'fa-solid fa-dolly-flatbed')
            ->addOrderBy(['fecha', 'hora'], 'date', 2)
            ->addSearchFields(['codigo', 'numero', 'numero2', 'observaciones'])
            ->setSettings('btnDelete', false)
            ->setSettings('btnNew', false)
            ->setSettings('checkBoxes', false);

        $this->tab($viewName)->addButton([
            'action' => 'make-delivery-note',
            'color' => 'warning',
            'confirm' => true,
            'icon' => 'fa-solid fa-magic',
            'label' => 'make-delivery-note'
        ]);
    }

    /**
     * @param string $viewName
     * @return void
     * @throws Exception
     */
    protected function createViewsEstimations(string $viewName = 'ListPresupuestoCliente'): void
    {
        $this->addListView($viewName, 'PresupuestoCliente', 'estimations', 'fa-regular fa-file-powerpoint')
            ->addOrderBy(['fecha', 'hora'], 'date', 2)
            ->addSearchFields(['codigo', 'numero', 'numero2', 'observaciones'])
            ->setSettings('btnDelete', false)
            ->setSettings('btnNew', false)
            ->setSettings('checkBoxes', false);

        $this->tab($viewName)->addButton([
            'action' => 'make-estimation',
            'color' => 'warning',
            'confirm' => true,
            'icon' => 'fa-solid fa-magic',
            'label' => 'make-estimation'
        ]);
    }

    /**
     * @param string $viewName
     * @return void
     * @throws Exception
     */
    protected function createViewsInvoices(string $viewName = 'ListFacturaCliente'): void
    {
        $this->addListView($viewName, 'FacturaCliente', 'invoices', 'fa-solid fa-file-invoice-dollar')
            ->addOrderBy(['fecha', 'hora'], 'date', 2)
            ->addSearchFields(['codigo', 'numero', 'numero2', 'observaciones'])
            ->setSettings('btnDelete', false)
            ->setSettings('btnNew', false)
            ->setSettings('checkBoxes', false);

        $this->tab($viewName)->addButton([
            'action' => 'make-invoice',
            'color' => 'warning',
            'confirm' => true,
            'icon' => 'fa-solid fa-magic',
            'label' => 'make-invoice'
        ]);
    }

    /**
     * Añade la pestaña de solo lectura con el historial del servicio.
     *
     * @param string $viewName nombre de la vista.
     */
    public function createViewLogs(string $viewName = 'ListServicioATLog'): void
    {
        $this->addListView($viewName, 'ServicioATLog', 'history', 'fa-solid fa-history')
            ->addOrderBy(['creationdate'], 'date', 2)
            ->addSearchFields(['context', 'message'])
            ->setSettings('btnDelete', false)
            ->setSettings('btnNew', false)
            ->setSettings('checkBoxes', false);
    }

    /**
     * Añade la pestaña editable de trabajos del servicio.
     *
     * @param string $viewName nombre de la vista.
     */
    protected function createViewsWorks(string $viewName = 'EditTrabajoAT'): void
    {
        $this->addEditListView($viewName, 'TrabajoAT', 'work', 'fa-solid fa-stethoscope')
            ->disableColumn('service');
    }

    /**
     * Días entre dos fechas. El plugin no lo usa (el cálculo de horas está en TrabajoAT::calculateHours()),
     * pero se mantiene porque lo llaman extensiones de otros plugins, como ServiciosFabricacion.
     *
     * @param string $start fecha de inicio.
     * @param string $end fecha de fin.
     * @param bool $increment si es true, suma un día al resultado.
     *
     * @return int
     */
    protected function daysBetween($start, $end, $increment = false): int
    {
        if (empty($start) || empty($end)) {
            return 0;
        }

        $diff = strtotime($end) - strtotime($start);
        $result = (int)ceil($diff / 86400);
        if ($increment) {
            ++$result;
        }
        return $result;
    }

    /**
     * Desactiva todas las columnas visibles de una vista, salvo una. Si la vista no existe, no hace nada.
     *
     * @param string $viewName nombre de la vista.
     * @param string $exclude  columna que se deja activa.
     */
    protected function disableAllColumns(string $viewName, string $exclude = ''): void
    {
        // si no existe la vista, salimos
        if (false === array_key_exists($viewName, $this->views)) {
            return;
        }

        $view = $this->tab($viewName);
        foreach ($view->getColumns() as $group) {
            foreach ($group->columns as $col) {
                if ($col->name === $exclude || $col->display === 'none') {
                    continue;
                }

                $view->disableColumn($col->name, false, 'true');
            }
        }
    }

    /**
     * Run the actions that alter data before reading it.
     *
     * @param string $action
     *
     * @return bool
     */
    protected function execPreviousAction($action)
    {
        return match ($action) {
            'add-file' => $this->addFileAction(),
            'auto-quantity' => $this->calculateQuantity(),
            'delete-file' => $this->deleteFileAction(),
            'edit-file' => $this->editFileAction(),
            'make-delivery-note' => $this->makeDeliveryNoteAction(),
            'make-estimation' => $this->makeEstimationAction(),
            'make-invoice' => $this->makeInvoiceAction(),
            'sort-files' => $this->sortFilesAction(),
            'unlink-file' => $this->unlinkFileAction(),
            default => parent::execPreviousAction($action),
        };
    }

    /**
     * Loads the data to display.
     *
     * @param string $viewName
     * @param BaseView $view
     * @throws Exception
     */
    protected function loadData($viewName, $view)
    {
        $mainViewName = $this->mainTabName();
        $idservicio = $this->mainTabModelValue('idservicio');

        switch ($viewName) {
            case $mainViewName:
                parent::loadData($viewName, $view);
                $this->loadUserValues($viewName, 'user');
                $this->loadUserValues($viewName, 'assigned');
                $this->loadAgentValues($viewName, 'agent');
                $this->loadWarehouseValues($viewName);

                if (false === $view->model->exists()) {
                    $view->model->codalmacen = $this->user->codalmacen;
                    $view->model->idempresa = $this->user->idempresa;
                    $view->model->nick = $this->user->nick;
                } elseif (false === $view->model->editable) {
                    $this->disableAllColumns($mainViewName, 'status');

                    if (false === array_key_exists('EditTrabajoAT', $this->views)) {
                        break;
                    }
                    $this->disableAllColumns('EditTrabajoAT');

                    // disable buttons
                    $this->tab('EditTrabajoAT')
                        ->setSettings('btnDelete', false)
                        ->setSettings('btnNew', false)
                        ->setSettings('btnSave', false);
                }

                // si no hay tipo, ocultamos el campo
                $type = new TipoAT();
                if ($type->count() === 0) {
                    $view->disableColumn('type');
                }

                $this->tab($viewName)->addButton([
                    'action' => 'CopyModel?model=' . $this->getModelClassName() . '&code=' . $view->model->id(),
                    'icon' => 'fa-solid fa-cut',
                    'label' => 'copy',
                    'type' => 'link'
                ]);
                break;

            case 'docfiles':
                $this->loadDataDocFiles($view, $this->getModelClassName(), $idservicio);
                break;

            case 'ListServicioATLog':
                $where = [Where::eq('idservicio', $idservicio)];
                $orderBy = ['creationdate' => 'DESC'];
                $view->loadData('', $where, $orderBy);
                break;

            case 'EditServicioCategoriaAT':
            case 'EditServicioCheckAT':
                $where = [Where::eq('idservice', $idservicio)];
                $view->loadData('', $where);
                // Remove checks if the service has no categories and checks.
                if (
                    $viewName === 'EditServicioCheckAT'
                    && array_key_exists('EditServicioCategoriaAT', $this->views)
                    && $this->tab('EditServicioCategoriaAT')->count === 0
                    && $view->count === 0
                ) {
                    unset($this->views['EditServicioCheckAT']);
                }
                break;

            case 'EditTrabajoAT':
                $where = [Where::eq('idservicio', $idservicio)];
                $orderBy = ['fechainicio' => 'DESC', 'horainicio' => 'DESC', 'idtrabajo' => 'DESC'];
                $view->loadData('', $where, $orderBy);
                $this->loadStatusWorkValues($viewName, $view);
                $this->loadUserValues($viewName, 'user');
                $this->loadAgentValues($viewName, 'agent');

                if ($view->count > 0) {
                    $this->tab($viewName)->addButton([
                        'action' => 'auto-quantity',
                        'icon' => 'fa-solid fa-calculator',
                        'label' => 'calculate-hours'
                    ]);
                }

                if (false === $view->model->exists()) {
                    $view->model->codagente = $this->mainTabModelValue('codagente');
                    $view->model->nick = $this->mainTabModelValue('nick');
                }

                break;

            case 'ListAlbaranCliente':
            case 'ListFacturaCliente':
            case 'ListPresupuestoCliente':
                $where = [Where::eq('idservicio', $idservicio)];
                $view->loadData('', $where);
                break;
        }
    }

    /**
     * Carga en el selector de agentes todos los agentes, agrupados en activos y de baja.
     *
     * @param string $viewName   nombre de la vista.
     * @param string $columnName nombre de la columna.
     */
    protected function loadAgentValues(string $viewName, string $columnName): void
    {
        $column = $this->tab($viewName)->columnForName($columnName);
        if (empty($column) || $column->widget->getType() !== 'select') {
            return;
        }

        $customValues = [];
        foreach (Agente::all() as $agent) {
            $customValues[] = [
                'value' => $agent->codagente,
                'title' => $agent->nombre,
                'group' => empty($agent->fechabaja) ? Tools::trans('enabled') : Tools::trans('disabled')
            ];
        }

        $column->widget->setValuesFromArray($customValues, false, true, 'value', 'title', 'group');
    }

    /**
     * Carga en la columna «action» las acciones disponibles de un trabajo.
     *
     * @param string   $viewName nombre de la vista.
     * @param BaseView $view     vista de trabajos.
     */
    protected function loadStatusWorkValues(string $viewName, BaseView $view): void
    {
        $column = $this->tab($viewName)->columnForName('action');
        if ($column && $column->widget->getType() === 'select') {
            $statuses = [];
            foreach ($view->model->getAvailableStatus() as $key => $value) {
                $statuses[] = ['value' => $key, 'title' => $value];
            }

            $column->widget->setValuesFromArray($statuses);
        }
    }

    /**
     * Carga en el selector de usuarios todos los usuarios, agrupados en activos y desactivados.
     *
     * @param string $viewName   nombre de la vista.
     * @param string $columnName nombre de la columna.
     */
    protected function loadUserValues(string $viewName, string $columnName): void
    {
        $column = $this->tab($viewName)->columnForName($columnName);
        if (empty($column) || $column->widget->getType() !== 'select') {
            return;
        }

        $customValues = [];
        foreach (User::all() as $user) {
            $customValues[] = [
                'value' => $user->nick,
                'title' => $user->nick,
                'group' => $user->enabled ? Tools::trans('enabled') : Tools::trans('disabled')
            ];
        }

        $column->widget->setValuesFromArray($customValues, false, true, 'value', 'title', 'group');
    }

    /**
     * Carga en el selector de almacenes todos los almacenes, agrupados en activos y desactivados.
     *
     * @param string $viewName nombre de la vista.
     */
    protected function loadWarehouseValues(string $viewName): void
    {
        $column = $this->tab($viewName)->columnForName('warehouse');
        if (empty($column) || $column->widget->getType() !== 'select') {
            return;
        }

        $customValues = [];
        foreach (Almacen::all() as $warehouse) {
            $customValues[] = [
                'value' => $warehouse->codalmacen,
                'title' => $warehouse->nombre,
                'group' => $warehouse->activo ? Tools::trans('enabled') : Tools::trans('disabled')
            ];
        }

        $column->widget->setValuesFromArray($customValues, true, true, 'value', 'title', 'group');
    }

    /**
     * Acción «make-delivery-note»: genera un albarán con los trabajos pendientes de albarán.
     *
     * @return bool siempre true (la acción queda tratada; el resultado se informa por el log).
     */
    protected function makeDeliveryNoteAction(): bool
    {
        $service = $this->loadServiceToGenerate();
        if (null === $service) {
            return true;
        }

        if (false === ServiceToInvoice::deliveryNote($service)) {
            Tools::log()->warning('record-save-error');
            return true;
        }

        Tools::log()->notice('record-updated-correctly');
        return true;
    }

    /**
     * Acción «make-estimation»: genera un presupuesto con los trabajos pendientes de presupuesto.
     *
     * @return bool siempre true (la acción queda tratada; el resultado se informa por el log).
     */
    protected function makeEstimationAction(): bool
    {
        $service = $this->loadServiceToGenerate();
        if (null === $service) {
            return true;
        }

        if (false === ServiceToInvoice::estimation($service)) {
            Tools::log()->warning('record-save-error');
            return true;
        }

        Tools::log()->notice('record-updated-correctly');
        return true;
    }

    /**
     * Acción «make-invoice»: genera una factura con los trabajos pendientes de factura.
     *
     * @return bool siempre true (la acción queda tratada; el resultado se informa por el log).
     */
    protected function makeInvoiceAction(): bool
    {
        $service = $this->loadServiceToGenerate();
        if (null === $service) {
            return true;
        }

        if (false === ServiceToInvoice::invoice($service)) {
            Tools::log()->warning('record-save-error');
            return true;
        }

        Tools::log()->notice('record-updated-correctly');
        return true;
    }

    /**
     * Comprueba permisos y token, y devuelve el servicio sobre el que generar
     * el documento, o null si no se puede continuar.
     *
     * @return ServicioAT|null
     */
    protected function loadServiceToGenerate(): ?ServicioAT
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-modify');
            return null;
        } elseif (false === $this->validateFormToken()) {
            return null;
        }

        $service = new ServicioAT();
        $code = $this->request->queryOrInput('code', '');
        if (false === $service->load($code)) {
            Tools::log()->warning('record-not-found');
            return null;
        }

        if (false === $this->checkOwnerData($service) || false === $service->editable) {
            Tools::log()->warning('not-allowed-modify');
            return null;
        }

        return $service;
    }

    /**
     * Horas entre dos horas del día. El plugin no lo usa (el cálculo de horas está en TrabajoAT::calculateHours()),
     * pero se mantiene porque lo llaman extensiones de otros plugins, como ServiciosFabricacion.
     *
     * @param string $start hora de inicio.
     * @param string $end hora de fin.
     *
     * @return float
     */
    protected function TimeDifferenceInHours($start, $end): float
    {
        if (empty($start) || empty($end)) {
            return 0.0;
        }

        $startHour = date_parse_from_format('H:i:s', $start);
        $endHour = date_parse_from_format('H:i:s', $end);

        $ini = ($startHour['hour'] * 3600) + ($startHour['minute'] * 60) + $startHour['second'];
        $fin = ($endHour['hour'] * 3600) + ($endHour['minute'] * 60) + $endHour['second'];

        $dif = ($fin - $ini) / 3600;
        return round($dif, 4);
    }
}
