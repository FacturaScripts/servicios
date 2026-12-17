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

use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Cache;
use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\CodeModel;
use FacturaScripts\Dinamic\Model\CodigoPostal;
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
     * Los 50 clientes más recientes sin baja para el modal de búsqueda, limitados al agente del
     * usuario si solo puede ver sus datos. Es la misma lista (y la misma caché por usuario) que
     * muestra el modal de clientes de los documentos de venta del core.
     *
     * @return Cliente[]
     */
    public function getModalCustomers(): array
    {
        $cacheKey = 'model-Cliente-sales-modal-' . $this->user->nick;
        return Cache::remember($cacheKey, function () {
            $order = ['fechaalta' => 'DESC', 'LOWER(nombre)' => 'ASC'];
            return Cliente::all($this->customerWhere(), $order, 0, 50);
        });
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
                case 'autocompleteCustomer':
                    $data = $this->autocompleteCustomer();
                    break;

                case 'autocompleteMachine':
                    $data = $this->autocompleteMachine();
                    break;

                case 'findZipCode':
                    $data = $this->findZipCodeAction();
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
     * Filas HTML del modal de clientes, con el mismo formato que SalesModalHTML::renderCustomerList()
     * del core: el nombre (y la razón social si es distinta) a la izquierda y el CIF/NIF y el código
     * a la derecha, con lo buscado en negrita. Sin búsqueda muestra los clientes más recientes.
     *
     * @param string $query texto buscado.
     *
     * @return string HTML de las filas.
     */
    public function renderCustomerList(string $query = ''): string
    {
        $query = trim($query);
        $customers = '' === $query ? $this->getModalCustomers() : $this->findCustomers($query);

        $html = '';
        foreach ($customers as $cli) {
            $name = $this->highlight($cli->nombre, $query);
            if ($cli->nombre !== $cli->razonsocial) {
                $name .= ' <small>(' . $this->highlight($cli->razonsocial, $query) . ')</small>';
            }

            $html .= '<tr class="clickableRow" data-codcliente="' . $this->html($cli->codcliente) . '">'
                . '<td><i class="fa-solid fa-user fa-fw"></i> ' . $name . '</td>'
                . '<td class="text-end text-nowrap small text-muted">'
                . $this->highlight($cli->cifnif, $query)
                . '<span class="ms-2">' . $this->highlight($cli->codcliente, $query) . '</span>'
                . '</td>'
                . '</tr>';
        }

        return '' === $html
            ? '<tr><td colspan="2" class="text-muted">' . Tools::trans('no-data') . '</td></tr>'
            : $html;
    }

    /**
     * Filas HTML del modal de máquinas, con el mismo formato que el modal de clientes: el nombre
     * (y la descripción) a la izquierda y el número de serie y la referencia a la derecha, con lo
     * buscado en negrita. Primero van las máquinas activas del cliente y después, bajo su propio
     * encabezado, las activas sin cliente.
     *
     * @param string $codcliente código del cliente elegido.
     * @param string $query      texto buscado.
     *
     * @return string HTML de las filas.
     */
    public function renderMachineList(string $codcliente, string $query = ''): string
    {
        $query = trim($query);
        $html = $this->renderMachineRows($this->findMachines([Where::eq('codcliente', $codcliente)], $query), $query);

        // después, las máquinas sin cliente bajo su propio encabezado
        $anonymousMachines = $this->findMachines([Where::isNull('codcliente')], $query);
        if (false === empty($anonymousMachines)) {
            $html .= '<tr class="table-info"><td class="text-center" colspan="2">'
                . Tools::trans('anonymous-machines')
                . '</td></tr>'
                . $this->renderMachineRows($anonymousMachines, $query);
        }

        return '' === $html
            ? '<tr><td colspan="2" class="text-muted">' . Tools::trans('no-data') . '</td></tr>'
            : $html;
    }

    /**
     * Acción «autocompleteCustomer»: filas HTML del modal de clientes que coinciden con lo escrito
     * en el buscador (parámetro query), como la acción find-customer-list del core.
     *
     * @return array datos para la respuesta JSON.
     */
    protected function autocompleteCustomer(): array
    {
        $query = (string)$this->request->queryOrInput('query', '');
        return ['html' => $this->renderCustomerList($query)];
    }

    /**
     * Acción «autocompleteMachine»: filas HTML del modal de máquinas del cliente recibido en
     * codcliente que coinciden con lo escrito en el buscador (parámetro query).
     *
     * @return array datos para la respuesta JSON.
     */
    protected function autocompleteMachine(): array
    {
        $customer = $this->loadRequestCustomer();
        if (null === $customer) {
            return ['html' => ''];
        }

        $query = (string)$this->request->queryOrInput('query', '');
        return ['html' => $this->renderMachineList($customer->codcliente, $query)];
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
     * Filtros de los clientes que puede ver el usuario, igual que el modal de clientes de los
     * documentos de venta del core: excluye los de baja y, si el usuario solo puede ver sus datos
     * y ningún rol le deja ver todos los clientes, solo los de su agente.
     *
     * @return array
     */
    protected function customerWhere(): array
    {
        $where = [Where::isNull('fechabaja')];
        if (false === $this->permissions->onlyOwnerData) {
            return $where;
        }

        foreach (RoleAccess::allFromUser($this->user->nick, 'EditCliente') as $access) {
            if (false === $access->onlyownerdata) {
                return $where;
            }
        }

        $where[] = Where::eq('codagente', $this->user->codagente);
        $where[] = Where::isNotNull('codagente');
        return $where;
    }

    /**
     * Busca, como el modal de clientes del core, los clientes que puede ver el usuario por CIF/NIF,
     * código, email, nombre, observaciones, razón social o teléfonos (50 como máximo).
     *
     * @param string $query texto buscado.
     *
     * @return Cliente[]
     */
    protected function findCustomers(string $query): array
    {
        $fields = 'cifnif|codcliente|email|nombre|observaciones|razonsocial|telefono1|telefono2';
        $where = array_merge(
            [Where::like($fields, Tools::noHtml(mb_strtolower($query, 'UTF8')))],
            $this->customerWhere()
        );
        return Cliente::all($where, ['LOWER(nombre)' => 'ASC'], 0, 50);
    }

    /**
     * Acción «findZipCode»: ciudades y provincias del código postal recibido en codpostal (y, si
     * llega, del país recibido en codpais), para rellenar la dirección del nuevo cliente como la
     * acción find-zip-code de los documentos de venta del core.
     *
     * @return array datos para la respuesta JSON.
     */
    protected function findZipCodeAction(): array
    {
        return ['places' => CodigoPostal::findPlaces(
            (string)$this->request->queryOrInput('codpostal', ''),
            (string)$this->request->queryOrInput('codpais', '')
        )];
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
     * Máquinas activas que cumplen los filtros recibidos y, si hay texto buscado, que lo contienen
     * en el nombre, el número de serie, la referencia o la descripción.
     *
     * @param array  $where filtros de la búsqueda (el cliente de las máquinas).
     * @param string $query texto buscado.
     *
     * @return MaquinaAT[]
     */
    protected function findMachines(array $where, string $query): array
    {
        $where[] = Where::eq('activo', true);
        if ('' !== $query) {
            $fields = 'descripcion|nombre|numserie|referencia';
            $where[] = Where::like($fields, Tools::noHtml(mb_strtolower($query, 'UTF8')));
        }

        return MaquinaAT::all($where, ['LOWER(nombre)' => 'ASC']);
    }

    /**
     * Devuelve el texto escapado, con las coincidencias con la búsqueda en negrita
     * (como SalesModalHTML::highlight() del core).
     *
     * @param string|null $text  texto a pintar.
     * @param string      $query texto buscado.
     *
     * @return string
     */
    protected function highlight(?string $text, string $query): string
    {
        $decoded = html_entity_decode($text ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = '' === $query ?
            false :
            preg_split('/(' . preg_quote($query, '/') . ')/iu', $decoded, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (false === $parts) {
            return $this->html($decoded);
        }

        $html = '';
        foreach ($parts as $num => $part) {
            $escaped = htmlspecialchars($part, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= $num % 2 === 1 ? '<strong>' . $escaped . '</strong>' : $escaped;
        }
        return $html;
    }

    /**
     * Devuelve el texto escapado para pintarlo en HTML (sin escaparlo dos veces).
     *
     * @param string|null $text texto a pintar.
     *
     * @return string
     */
    protected function html(?string $text): string
    {
        $decoded = html_entity_decode($text ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return htmlspecialchars($decoded, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Prepara los datos de la plantilla del asistente (almacenes, máquinas y cliente elegidos).
     */
    protected function load(): void
    {
        $this->pipeFalse('load');
    }

    /**
     * Carga el cliente recibido en codcliente. Si no llega o no existe, registra el error.
     *
     * @return Cliente|null
     */
    protected function loadRequestCustomer(): ?Cliente
    {
        $codcliente = $this->request->queryOrInput('codcliente');
        if (empty($codcliente)) {
            Tools::log()->error('select-customer');
            return null;
        }

        $customer = new Cliente();
        if (false === $customer->load($codcliente)) {
            // escapamos el código: llega de la URL y el mensaje se pinta como HTML en el toast
            Tools::log()->error('customer-not-found', ['%customer%' => Tools::noHtml($codcliente)]);
            return null;
        }

        return $customer;
    }

    /**
     * Devuelve el HTML con las máquinas activas del cliente recibido en codcliente.
     * Si no llega cliente o no existe, registra el error y no renderiza nada.
     *
     * @return array
     */
    protected function renderCustomerMachinesAction(): array
    {
        $customer = $this->loadRequestCustomer();
        if (null === $customer) {
            return [
                'renderCustomerMachines' => false,
                'html' => ''
            ];
        }

        return [
            'renderCustomerMachines' => true,
            'html' => $this->renderMachineList($customer->codcliente)
        ];
    }

    /**
     * Filas de la tabla de máquinas del asistente, una por máquina: el nombre y la descripción a la
     * izquierda y el número de serie y la referencia a la derecha, con lo buscado en negrita.
     *
     * @param MaquinaAT[] $machines máquinas a pintar.
     * @param string      $query    texto buscado.
     *
     * @return string HTML de las filas.
     */
    protected function renderMachineRows(array $machines, string $query = ''): string
    {
        $html = '';
        foreach ($machines as $machine) {
            $name = $this->highlight($machine->nombre, $query);
            if (false === empty($machine->descripcion)) {
                $name .= ' <small class="text-muted">(' . $this->highlight($machine->descripcion, $query) . ')</small>';
            }

            // número de serie y referencia, separados como el CIF/NIF y el código en el modal de clientes
            $codes = '';
            foreach ([$machine->numserie, $machine->referencia] as $code) {
                if (empty($code)) {
                    continue;
                }

                $codes .= '' === $codes
                    ? $this->highlight($code, $query)
                    : '<span class="ms-2">' . $this->highlight($code, $query) . '</span>';
            }

            $html .= '<tr class="clickableRow" data-idmaquina="' . (int)$machine->idmaquina . '">'
                . '<td><i class="fa-solid fa-laptop-medical fa-fw"></i> ' . $name . '</td>'
                . '<td class="text-end text-nowrap small text-muted">' . $codes . '</td>'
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
