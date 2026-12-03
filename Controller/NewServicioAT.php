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

namespace FacturaScripts\Plugins\Servicios\Controller;

use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Cache;
use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\CodeModel;
use FacturaScripts\Dinamic\Model\MaquinaAT;
use FacturaScripts\Dinamic\Model\RoleAccess;
use FacturaScripts\Dinamic\Model\ServicioAT;
use Throwable;

/**
 * Description of NewServicioAT
 *
 * @author Carlos Garcia Gomez      <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class NewServicioAT extends Controller
{
    /** @var string */
    public $codalmacen;

    /** @var string */
    public $codcliente;

    /** @var CodeModel */
    public $codeModel;

    /** @var int */
    public $idmaquina;

    /** @var array */
    private $logLevels = ['critical', 'error', 'info', 'notice', 'warning'];

    /**
     * Empresas disponibles para el selector del alta.
     *
     * @return array
     */
    public function getCompanies(): array
    {
        return Empresas::all();
    }

    /**
     * Primeros 50 clientes sin baja para el modal de búsqueda, limitados al agente del usuario si solo puede ver sus datos. Se guardan en caché por usuario.
     *
     * @return array
     */
    public function getModalCustomers(): array
    {
        // buscamos en caché
        $cacheKey = 'model-Cliente-sales-modal-' . $this->user->nick;
        $clientes = Cache::get($cacheKey);
        if (is_array($clientes)) {
            return $clientes;
        }

        // ¿El usuario tiene permiso para ver todos los clientes?
        $showAll = false;
        foreach (RoleAccess::allFromUser($this->user->nick, 'EditCliente') as $access) {
            if (false === $access->onlyownerdata) {
                $showAll = true;
            }
        }

        // consultamos la base de datos
        $cliente = new Cliente();
        $where = [Where::isNull('fechabaja')];
        if ($this->permissions->onlyOwnerData && !$showAll) {
            $where[] = Where::eq('codagente', $this->user->codagente);
            $where[] = Where::isNotNull('codagente');
        }
        $clientes = $cliente->all($where, ['LOWER(nombre)' => 'ASC'], 0, 50);

        // guardamos en caché
        Cache::set($cacheKey, $clientes);

        return $clientes;
    }

    /**
     * Datos de la página: menú de ventas, oculta en el menú.
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'sales';
        $data['title'] = 'new-service';
        $data['showonmenu'] = false;
        return $data;
    }

    /**
     * Atiende la página y las acciones AJAX del asistente de alta. Si el usuario no puede crear servicios o la máquina no es válida, redirige al listado.
     *
     * @param mixed $response respuesta HTTP.
     * @param mixed $user     usuario actual.
     * @param mixed $permissions permisos del usuario en la página.
     */
    public function privateCore(&$response, $user, $permissions)
    {
        parent::privateCore($response, $user, $permissions);

        $this->codeModel = new CodeModel();
        CodeModel::setLimit(10000);
        $this->codalmacen = $this->request->queryOrInput('codalmacen', $this->user->codalmacen);
        $this->codcliente = $this->request->queryOrInput('codcliente');
        $this->idmaquina = $this->request->queryOrInput('idmaquina');

        $action = $this->request->queryOrInput('action');
        $ajax = $this->request->queryOrInput('ajax', false);

        if ($ajax) {
            $this->setTemplate(false);

            if (false === $this->user->can('NewServicioAT') || false === $this->checkMachine()) {
                $this->response->setContent(json_encode([
                    'redirect' => 'ListServicioAT'
                ]));
                return;
            }

            switch ($action) {
                case 'findCustomer':
                    $data = $this->findCustomerAction();
                    break;

                case 'renderCustomerMachines':
                    $data = $this->renderCustomerMachinesAction();
                    break;

                case 'saveNewCustomer':
                    $data = $this->saveNewCustomerAction();
                    break;

                case 'saveNewMachine':
                    $data = $this->saveNewMachineAction();
                    break;

                case 'saveNewService':
                    $data = $this->saveNewServiceAction();
                    break;
            }

            $content = array_merge(
                ['messages' => Tools::log()->read('master', $this->logLevels)],
                $data ?? []
            );
            $this->response->setContent(json_encode($content));
            return;
        }

        $this->load();

        if (false === $this->user->can('NewServicioAT')
            || false === $this->checkMachine()) {
            $this->redirect('ListServicioAT');
        }
    }

    /**
     * Comprueba que la máquina elegida existe, está activa y es del cliente. Si no hay cliente, toma el de la máquina.
     *
     * @return bool
     */
    protected function checkMachine(): bool
    {
        if (empty($this->idmaquina)) {
            return true;
        }

        $machine = new MaquinaAT();
        if (false === $machine->load($this->idmaquina)) {
            return false;
        }

        // no permitimos crear servicios sobre máquinas desactivadas
        if (false === (bool)$machine->activo) {
            return false;
        }

        // si no hay cliente, usamos el cliente de la máquina
        if (empty($this->codcliente)) {
            $this->codcliente = $machine->codcliente;
        }

        // si la máquina tiene cliente y no es igual al cliente seleccionado, no permitimos continuar
        if (!empty($machine->codcliente) && $this->codcliente !== $machine->codcliente) {
            return false;
        }

        return true;
    }

    /**
     * Acción «findCustomer»: busca clientes que el usuario puede ver.
     *
     * @return array datos para la respuesta JSON.
     */
    protected function findCustomerAction(): array
    {
        // ¿El usuario tiene permiso para ver todos los clientes?
        $showAll = false;
        foreach (RoleAccess::allFromUser($this->user->nick, 'EditCliente') as $access) {
            if (false === $access->onlyownerdata) {
                $showAll = true;
            }
        }
        $where = [];
        if ($this->permissions->onlyOwnerData && !$showAll) {
            $where[] = Where::eq('codagente', $this->user->codagente);
            $where[] = Where::isNotNull('codagente');
        }

        $list = [];
        $customer = new Cliente();
        $term = $this->request->queryOrInput('term');
        foreach ($customer->codeModelSearch($term, '', $where) as $item) {
            $list[$item->code] = $item->code . ' | ' . Tools::fixHtml($item->description);
        }

        return ['customers' => $list];
    }

    /**
     * Prepara los datos de la plantilla del asistente (almacenes, máquinas y cliente elegidos).
     */
    protected function load(): void
    {
        $this->pipeFalse('load');
    }

    /**
     * Devuelve el HTML con las máquinas activas del cliente recibido en codcliente.
     * Si no llega cliente o no existe, registra el error y no renderiza nada.
     *
     * @return array
     */
    protected function renderCustomerMachinesAction(): array
    {
        $html = '';
        $orderBy = ['nombre' => 'ASC'];

        $codcliente = $this->request->queryOrInput('codcliente');
        if (empty($codcliente)) {
            Tools::log()->error('select-customer');
            return [
                'renderCustomerMachines' => false,
                'html' => ''
            ];
        }

        $customer = new Cliente();
        if (false === $customer->load($codcliente)) {
            // escapamos el código: llega de la URL y el mensaje se pinta como HTML en el toast
            Tools::log()->error('customer-not-found', ['%customer%' => Tools::noHtml($codcliente)]);
            return [
                'renderCustomerMachines' => false,
                'html' => ''
            ];
        }

        $whereCustomer = [Where::eq('codcliente', $customer->codcliente), Where::eq('activo', true)];
        $html .= $this->renderMachineRows(MaquinaAT::all($whereCustomer, $orderBy));

        // después, las máquinas sin cliente bajo su propio encabezado
        $whereAnonymous = [Where::isNull('codcliente'), Where::eq('activo', true)];
        $anonymousMachines = MaquinaAT::all($whereAnonymous, $orderBy);
        if (false === empty($anonymousMachines)) {
            $html .= '<tr class="table-info"><td class="text-center" colspan="3">'
                . Tools::trans('anonymous-machines')
                . '</td></tr>'
                . $this->renderMachineRows($anonymousMachines);
        }

        if (empty($html)) {
            $html = '<tr class="table-warning"><td colspan="3">'
                . Tools::trans('no-data')
                . '</td></tr>';
        }

        return [
            'renderCustomerMachines' => true,
            'html' => $html
        ];
    }

    /**
     * Filas de la tabla de máquinas del asistente, una por máquina, con su nombre, número de serie y descripción.
     *
     * @param MaquinaAT[] $machines máquinas a pintar.
     *
     * @return string HTML de las filas.
     */
    protected function renderMachineRows(array $machines): string
    {
        $html = '';
        foreach ($machines as $machine) {
            $html .= '<tr class="clickableRow" data-idmaquina="' . $machine->idmaquina . '">'
                . '<td>' . $machine->nombre . '</td>'
                . '<td>' . $machine->numserie . '</td>'
                . '<td>' . $machine->descripcion . '</td>'
                . '</tr>';
        }

        return $html;
    }

    /**
     * Acción «saveNewCustomer»: crea un cliente (y su dirección) desde el asistente, avisando de duplicados por CIF/NIF.
     *
     * @return array datos para la respuesta JSON.
     */
    protected function saveNewCustomerAction(): array
    {
        if (false === $this->user->can('EditCliente', 'update')) {
            Tools::log()->warning('no-update-permission');
            return ['saveNewCustomer' => false];
        }

        $name = trim($this->request->input('name', ''));
        if ($name === '') {
            Tools::log()->warning('invalid-request');
            return ['saveNewCustomer' => false];
        }

        // si el cifnif ya existe en otro cliente avisamos, pero permitimos crearlo igualmente
        $cifnif = trim($this->request->input('cifnif', ''));
        $confirmed = $this->request->input('cifnif_confirmed', '0') === '1';
        if ($cifnif !== '' && false === $confirmed) {
            $duplicated = $this->findCustomersByCifnif($cifnif);
            if (false === empty($duplicated)) {
                return [
                    'saveNewCustomer' => false,
                    'duplicatedCifnif' => true,
                    'duplicatedCifnifMessage' => Tools::trans('duplicated-cifnif-customer', [
                        '%cifnif%' => $cifnif,
                        '%customers%' => implode(', ', $duplicated)
                    ]),
                ];
            }
        }

        // creamos el cliente
        $customer = new Cliente();
        $customer->nombre = $name;
        $customer->cifnif = $cifnif;
        $customer->email = $this->request->input('email');
        $customer->telefono1 = $this->request->input('phone1');
        $customer->telefono2 = $this->request->input('phone2');

        $resultExtension = $this->pipe('saveNewCustomer', $customer);
        if ($resultExtension instanceof Cliente) {
            $customer = $resultExtension;
        }

        $this->dataBase->beginTransaction();
        try {
            if (false === $customer->save()) {
                $this->dataBase->rollback();
                Tools::log()->error('save-error', ['%model%' => mb_strtolower(Tools::trans('customer'))]);
                return ['saveNewCustomer' => false];
            }

            // modificamos la dirección
            foreach ($customer->getAddresses() as $address) {
                $address->direccion = $this->request->input('address');
                $address->codpostal = $this->request->input('zip');
                $address->ciudad = $this->request->input('city');
                $address->provincia = $this->request->input('province');
                $address->codpais = $this->request->input('country');
                if (false === $address->save()) {
                    $this->dataBase->rollback();
                    Tools::log()->error('save-error', ['%model%' => mb_strtolower(Tools::trans('address'))]);
                    return ['saveNewCustomer' => false];
                }
                break;
            }

            $this->dataBase->commit();
        } catch (Throwable $e) {
            $this->dataBase->rollback();
            Tools::log()->error($e->getMessage());
            return ['saveNewCustomer' => false];
        }

        return [
            'saveNewCustomer' => true,
            'codcliente' => $customer->codcliente,
        ];
    }

    /** Devuelve los clientes que ya tienen este cifnif, como 'código - nombre'. */
    private function findCustomersByCifnif(string $cifnif): array
    {
        $names = [];
        $where = [Where::eq('cifnif', $cifnif)];
        foreach (Cliente::all($where, ['LOWER(nombre)' => 'ASC'], 0, 5) as $customer) {
            $names[] = $customer->codcliente . ' - ' . $customer->nombre;
        }

        return $names;
    }

    /**
     * Acción «saveNewMachine»: crea una máquina desde el asistente.
     *
     * @return array datos para la respuesta JSON.
     */
    protected function saveNewMachineAction(): array
    {
        if (false === $this->user->can('EditMaquinaAT', 'update')) {
            Tools::log()->warning('no-update-permission');
            return ['saveNewMachine' => false];
        }

        $machine = new MaquinaAT();
        $machine->activo = (bool)$this->request->input('active', true);
        $machine->codcliente = $this->request->queryOrInput('codcliente');
        $machine->nombre = $this->request->input('name');
        $machine->numserie = $this->request->input('serial_number');
        $machine->descripcion = $this->request->input('description');

        $machine->codfabricante = $this->request->input('manufacturer');
        if (empty($machine->codfabricante)) {
            $machine->codfabricante = null;
        }

        $resultExtension = $this->pipe('saveNewMachine', $machine);
        if ($resultExtension instanceof MaquinaAT) {
            $machine = $resultExtension;
        }

        if (false === $machine->save()) {
            Tools::log()->error('save-error', ['%model%' => mb_strtolower(Tools::trans('machine'))]);
            return ['saveNewMachine' => false];
        }

        // una máquina desactivada no puede asignarse al servicio que se está creando
        if (false === $machine->activo) {
            Tools::log()->warning('inactive-machine-cant-be-selected');
            return ['saveNewMachine' => false];
        }

        return [
            'saveNewMachine' => true,
            'idmaquina' => $machine->idmaquina,
        ];
    }

    /**
     * Acción «saveNewService»: crea el servicio con almacén, cliente y máquina elegidos y devuelve la URL de su ficha. Admite la extensión «saveNewService».
     *
     * @return array datos para la respuesta JSON.
     */
    protected function saveNewServiceAction(): array
    {
        if (false === $this->user->can('EditServicioAT', 'update')) {
            Tools::log()->warning('no-update-permission');
            return ['saveNewService' => false];
        }

        $service = new ServicioAT();
        $service->codalmacen = $this->request->queryOrInput('codalmacen');
        $service->codcliente = $this->request->queryOrInput('codcliente');

        if ($this->request->queryOrInput('idmaquina')) {
            $service->idmaquina = $this->request->queryOrInput('idmaquina');
        }

        if (empty($service->codalmacen)) {
            $service->codalmacen = Tools::settings('default', 'codalmacen');
        }

        $resultExtension = $this->pipe('saveNewService', $service);
        if ($resultExtension instanceof ServicioAT) {
            $service = $resultExtension;
        }

        if (false === $service->save()) {
            Tools::log()->error('save-error', ['%model%' => mb_strtolower(Tools::trans('service'))]);
            return ['saveNewService' => false];
        }

        return [
            'saveNewService' => true,
            'url' => $service->url('edit'),
        ];
    }
}
