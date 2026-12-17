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

namespace FacturaScripts\Plugins\Servicios\Model;

use FacturaScripts\Core\DataSrc\Agentes;
use FacturaScripts\Core\Model\Base\CompanyRelationTrait;
use FacturaScripts\Core\Session;
use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Template\ModelTrait;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\CodePatterns;
use FacturaScripts\Dinamic\Lib\Email\MailNotifier;
use FacturaScripts\Dinamic\Model\Agente;
use FacturaScripts\Dinamic\Model\Almacen;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\Empresa;
use FacturaScripts\Dinamic\Model\TrabajoAT as DinTrabajoAT;
use FacturaScripts\Dinamic\Model\User;

/**
 * Description of ServicioAT
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class ServicioAT extends ModelClass
{
    use CompanyRelationTrait;
    use ModelTrait;

    /** @var string Nick del usuario asignado para realizar el servicio. */
    public $asignado;

    /** @var string Código del agente relacionado con el servicio. */
    public $codagente;

    /** @var string Código del almacén donde se realiza el servicio. */
    public $codalmacen;

    /** @var string Código del cliente del servicio. */
    public $codcliente;

    /** @var string Código identificativo del servicio, generado según el patrón configurado. */
    public $codigo;

    /** @var string Descripción del problema o trabajo a realizar. */
    public $descripcion;

    /** @var bool Indica si el servicio es modificable. Se sincroniza con su estado. */
    public $editable;

    /** @var string Fecha de creación del servicio. */
    public $fecha;

    /** @var string Fecha hasta la que está en garantía la reparación. */
    public $fechagarantia;

    /** @var string Hora de creación del servicio. */
    public $hora;

    /** @var int Identificador del estado del servicio. */
    public $idestado;

    /** @var int Identificador de la primera máquina del servicio. */
    public $idmaquina;

    /** @var int Identificador de la segunda máquina del servicio. */
    public $idmaquina2;

    /** @var int Identificador de la tercera máquina del servicio. */
    public $idmaquina3;

    /** @var int Identificador de la cuarta máquina del servicio. */
    public $idmaquina4;

    /** @var int Identificador de la prioridad del servicio. */
    public $idprioridad;

    /** @var int Clave primaria. Identificador del servicio. */
    public $idservicio;

    /** @var int Identificador del tipo de servicio. */
    public $idtipo;

    /** @var string Material entregado por el cliente junto con la máquina. */
    public $material;

    /** @var double Importe neto del servicio. Suma de precio por cantidad de sus trabajos. */
    public $neto;

    /** @var string Nick del usuario creador del servicio. */
    public $nick;

    /** @var string Observaciones internas del servicio. */
    public $observaciones;

    /** @var string Descripción de la solución aplicada. */
    public $solucion;

    /** @var string Teléfono de contacto principal. Si está vacío, se toma del cliente. */
    public $telefono1;

    /** @var string Teléfono de contacto secundario. Si está vacío, se toma del cliente. */
    public $telefono2;

    /**
     * Recalcula el neto como la suma de precio por cantidad, menos su descuento, de los trabajos y guarda el servicio. Admite la extensión «calculatePriceNet».
     */
    public function calculatePriceNet(): void
    {
        $this->neto = 0.0;
        foreach ($this->getTrabajos() as $trabajo) {
            $this->neto += $trabajo->precio * $trabajo->cantidad * (100 - $trabajo->dtopor) / 100;
        }
        $this->pipe('calculatePriceNet');
        $this->save();
    }

    /**
     * Valores iniciales: fecha, hora, neto 0, usuario actual y estado, prioridad y tipo predeterminados.
     */
    public function clear(): void
    {
        parent::clear();

        $this->fecha = Tools::date();
        $this->hora = Tools::hour();
        $this->neto = 0.0;
        $this->nick = Session::user()->nick;

        // set default status
        foreach ($this->getAvailableStatus() as $status) {
            if ($status->predeterminado) {
                $this->idestado = $status->id;
                $this->editable = $status->editable;
                if ($status->asignado) {
                    $this->asignado = $status->asignado;
                }
                break;
            }
        }

        // set default priority
        foreach ($this->getAvailablePriority() as $priority) {
            if ($priority->predeterminado) {
                $this->idprioridad = $priority->id;
                break;
            }
        }

        // set default type
        foreach ($this->getAvailableTypes() as $type) {
            if ($type->default) {
                $this->idtipo = $type->id;
                break;
            }
        }
    }

    /**
     * Elimina el servicio y sus trabajos, y deja el borrado en el historial. Si falla un trabajo, no borra el servicio.
     *
     * @return bool
     */
    public function delete(): bool
    {
        foreach ($this->getTrabajos() as $trabajo) {
            if (false === $trabajo->delete()) {
                return false;
            }
        }

        if (false === parent::delete()) {
            return false;
        }

        // añadimos el cambio al log
        $messageLog = Tools::trans('deleted-service');
        if (false === $this->log($messageLog)) {
            Tools::log()->error('save-error', ['%model%' => mb_strtolower(Tools::trans('history'))]);
        }

        return true;
    }

    /**
     * Agente del servicio, o el indicado.
     *
     * @param string|null $codagente código del agente; por defecto el del servicio.
     *
     * @return Agente
     */
    public function getAgent(?string $codagente = null): Agente
    {
        $codagente = is_null($codagente) ? $this->codagente : $codagente;
        return Agentes::get($codagente);
    }

    /**
     * Usuario asignado al servicio, o el indicado.
     *
     * @param string|null $asignado nick del usuario; por defecto el asignado.
     *
     * @return User
     */
    public function getAsignado(?string $asignado = null): User
    {
        $asignado = is_null($asignado) ? $this->asignado : $asignado;
        $user = new User();
        $user->load($asignado);
        return $user;
    }

    /**
     * @return PrioridadAT[]
     */
    public function getAvailablePriority(): array
    {
        return PrioridadAT::all();
    }

    /**
     * @return EstadoAT[]
     */
    public function getAvailableStatus(): array
    {
        return EstadoAT::all();
    }

    /**
     * @return TipoAT[]
     */
    public function getAvailableTypes(): array
    {
        return TipoAT::all();
    }

    /**
     * Cliente del servicio, o el indicado.
     *
     * @param string|null $codcliente código del cliente; por defecto el del servicio.
     *
     * @return Cliente
     */
    public function getCustomer(?string $codcliente = null): Cliente
    {
        $codcliente = is_null($codcliente) ? $this->codcliente : $codcliente;
        $customer = new Cliente();
        $customer->load($codcliente);
        return $customer;
    }

    /**
     * @return MaquinaAT[]
     */
    public function getMachines(): array
    {
        $result = [];
        $machines = [$this->idmaquina, $this->idmaquina2, $this->idmaquina3, $this->idmaquina4];
        foreach ($machines as $code) {
            if (empty($code)) {
                continue;
            }

            $machine = new MaquinaAT();
            $machine->load($code);
            $result[] = $machine;
        }

        return $result;
    }

    /**
     * Prioridad del servicio.
     *
     * @return PrioridadAT
     */
    public function getPriority(): PrioridadAT
    {
        $priority = new PrioridadAT();
        $priority->load($this->idprioridad);
        return $priority;
    }

    /**
     * Estado del servicio, o el indicado.
     *
     * @param int|null $idestado identificador del estado; por defecto el del servicio.
     *
     * @return EstadoAT
     */
    public function getStatus(?int $idestado = null): EstadoAT
    {
        $idestado = $idestado ?? $this->idestado;
        $status = new EstadoAT();
        $status->load($idestado);
        return $status;
    }

    /**
     * Cliente del servicio (cuando se necesita el interlocutor de los documentos).
     *
     * @return Cliente
     */
    public function getSubject(): Cliente
    {
        $cliente = new Cliente();
        $cliente->load($this->codcliente);
        return $cliente;
    }

    /**
     * @return TrabajoAT[]
     */
    public function getTrabajos(): array
    {
        $where = [Where::eq('idservicio', $this->idservicio)];
        $order = ['fechainicio' => 'ASC', 'horainicio' => 'ASC'];
        return DinTrabajoAT::all($where, $order);
    }

    /**
     * Tipo del servicio.
     *
     * @return TipoAT
     */
    public function getType(): TipoAT
    {
        $type = new TipoAT();
        $type->load($this->idtipo);
        return $type;
    }

    /**
     * Usuario creador del servicio, o el indicado.
     *
     * @param string|null $nick nick del usuario; por defecto el creador.
     *
     * @return User
     */
    public function getUser(?string $nick = null): User
    {
        $nick = is_null($nick) ? $this->nick : $nick;
        $user = new User();
        $user->load($nick);
        return $user;
    }

    /**
     * Fuerza la creación de las tablas de las que depende.
     *
     * @return string
     */
    public function install(): string
    {
        new Agente();
        new Almacen();
        new Cliente();
        new MaquinaAT();
        new Empresa();
        new EstadoAT();
        new User();
        new PrioridadAT();
        new TipoAT();

        // no creamos aquí PedidoCliente: su tabla tiene idservicio con clave ajena a serviciosat,
        // así que se crea después (Init::update())
        return parent::install();
    }

    /**
     * Añade un mensaje al historial del servicio, con una copia del servicio.
     *
     * @param string $message mensaje.
     *
     * @return bool
     */
    public function log(string $message): bool
    {
        $log = new ServicioATLog();
        $log->idservicio = $this->idservicio;
        $log->message = $message;
        $log->context = $this;
        return $log->save();
    }

    /**
     * Columna de la clave primaria.
     *
     * @return string
     */
    public static function primaryColumn(): string
    {
        return 'idservicio';
    }

    /**
     * Columna que describe el registro.
     *
     * @return string
     */
    public function primaryDescriptionColumn(): string
    {
        return 'codigo';
    }

    /**
     * Nombre de la tabla.
     *
     * @return string
     */
    public static function tableName(): string
    {
        return 'serviciosat';
    }

    /**
     * Genera el código con el patrón de ajustes, rellena los teléfonos con los del cliente, limpia el HTML, sincroniza editable y asignado con el estado y obtiene la empresa del almacén.
     *
     * @return bool
     */
    public function test(): bool
    {
        if (empty($this->codigo)) {
            // obtenemos el patrón de la configuración
            $pattern = Tools::settings('servicios', 'patron', 'SER-{NUM}');

            // si no tenemos id, asignamos uno nuevo
            if (empty($this->idservicio)) {
                $this->idservicio = $this->newCode();
            }

            // generamos el código
            $this->codigo = CodePatterns::trans($pattern, $this, [
                'numero' => 'idservicio',
                'long' => Tools::settings('servicios', 'longnumero', 6)
            ]);
        }

        // si los teléfonos están vacíos, los rellenamos con los del cliente
        if ($this->editable && empty($this->telefono1) && empty($this->telefono2)) {
            $customer = $this->getSubject();
            $this->telefono1 = $customer->telefono1;
            $this->telefono2 = $customer->telefono2;
        } elseif ($this->exists() && $this->codcliente != $this->getOriginal('codcliente')) {
            // si cambiamos el cliente y los teléfonos no se han modificado manualmente,
            // los actualizamos con los del nuevo cliente
            $oldCustomer = $this->getCustomer($this->getOriginal('codcliente') ?? '');
            $customer = $this->getSubject();
            if ($this->telefono1 == $oldCustomer->telefono1) {
                $this->telefono1 = $customer->telefono1;
            }
            if ($this->telefono2 == $oldCustomer->telefono2) {
                $this->telefono2 = $customer->telefono2;
            }
        }

        $fields = ['codigo', 'descripcion', 'material', 'observaciones', 'solucion', 'telefono1', 'telefono2'];
        foreach ($fields as $key) {
            $this->{$key} = Tools::noHtml($this->{$key});
        }

        // comprobamos que editable y asignado se corresponda con el estado
        $status = $this->getStatus();
        if ($this->editable != $status->editable) {
            $this->editable = $status->editable;
        }
        if (!empty($status->asignado) && $this->asignado != $status->asignado) {
            $this->asignado = $status->asignado;
        }

        // si tenemos almacén, pero no empresa, obtenemos la empresa del almacén
        if (false === empty($this->codalmacen) && empty($this->codempresa)) {
            $warehouse = new Almacen();
            if ($warehouse->load($this->codalmacen)) {
                $this->idempresa = $warehouse->idempresa;
            }
        }

        return parent::test();
    }

    /**
     * URL del servicio; el tipo «new» lleva al asistente NewServicioAT.
     *
     * @param string $type tipo de URL.
     * @param string $list lista de destino.
     *
     * @return string
     */
    public function url(string $type = 'auto', string $list = 'List'): string
    {
        return $type === 'new' ? 'NewServicioAT' : parent::url($type, $list);
    }

    /**
     * Registra el mensaje en el historial y, si falla, avisa del error sin abortar el guardado:
     * solo el cambio de estado exige su registro (ver Doc/Context/Decisiones/0003).
     *
     * @param string $message mensaje del historial.
     */
    protected function logOrWarn(string $message): void
    {
        if (false === $this->log($message)) {
            Tools::log()->error('save-error', ['%model%' => mb_strtolower(Tools::trans('history'))]);
        }
    }

    /**
     * Envía la notificación al agente. No envía nada si no hay destinatario.
     *
     * @param string $notification nombre de la notificación.
     */
    protected function notifyAgent(string $notification): void
    {
        $agent = new Agente();
        if (false === $agent->load($this->codagente) || empty($agent->email)) {
            return;
        }

        MailNotifier::send($notification, $agent->email, $agent->nombre, [
            'number' => $this->idservicio,
            'code' => $this->codigo,
            'date' => $this->fecha,
            'customer' => $this->getSubject()->nombre,
            'author' => $this->nick,
            'status' => $this->getStatus()->nombre,
            'url' => Tools::siteUrl() . '/EditServicioAT?code=' . $this->idservicio
        ]);
    }

    /**
     * Envía la notificación al usuario asignado. No envía nada si no hay destinatario.
     *
     * @param string $notification nombre de la notificación.
     */
    protected function notifyAssignedUser(string $notification): void
    {
        $assigned = new User();
        if (false === $assigned->load($this->asignado)) {
            return;
        }

        MailNotifier::send($notification, $assigned->email, $assigned->nick, [
            'number' => $this->idservicio,
            'code' => $this->codigo,
            'date' => $this->fecha,
            'customer' => $this->getSubject()->nombre,
            'author' => $this->nick,
            'status' => $this->getStatus()->nombre,
            'url' => Tools::siteUrl() . '/EditServicioAT?code=' . $this->idservicio
        ]);
    }

    /**
     * Envía la notificación al cliente. No envía nada si no hay destinatario.
     *
     * @param string $notification nombre de la notificación.
     */
    protected function notifyCustomer(string $notification): void
    {
        $customer = $this->getSubject();
        if (empty($customer) || empty($customer->email)) {
            return;
        }

        MailNotifier::send($notification, $customer->email, $customer->nombre, [
            'number' => $this->idservicio,
            'code' => $this->codigo,
            'date' => $this->fecha,
            'customer' => $customer->nombre,
            'author' => $this->nick,
            'status' => $this->getStatus()->nombre,
            'url' => Tools::siteUrl() . '/EditServicioAT?code=' . $this->idservicio
        ]);
    }

    /**
     * Envía la notificación al usuario creador. No envía nada si no hay destinatario.
     *
     * @param string $notification nombre de la notificación.
     */
    protected function notifyUser(string $notification): void
    {
        $user = new User();
        if (false === $user->load($this->nick)) {
            return;
        }

        MailNotifier::send($notification, $user->email, $user->nick, [
            'number' => $this->idservicio,
            'code' => $this->codigo,
            'date' => $this->fecha,
            'customer' => $this->getSubject()->nombre,
            // el texto de new-service-user en la forja usa {cliente} y no se puede cambiar desde aquí
            'cliente' => $this->getSubject()->nombre,
            'author' => $this->nick,
            'status' => $this->getStatus()->nombre,
            'url' => Tools::siteUrl() . '/EditServicioAT?code=' . $this->idservicio
        ]);
    }

    /**
     * Al cambiar el estado, sincroniza editable y asignado y lo registra en el historial. Si el registro falla, devuelve false y el cambio no se guarda.
     *
     * @param string $field campo modificado.
     *
     * @return bool
     */
    protected function onChange(string $field): bool
    {
        if ($field == 'idestado') {
            $newStatus = $this->getStatus();

            // asignamos el valor de editable
            $this->editable = $newStatus->editable;

            // si el estado tiene un asignado, lo asignamos
            if ($newStatus->asignado) {
                $this->asignado = $newStatus->asignado;
            }

            // añadimos el cambio al log
            $messageLog = Tools::trans('changed-status-to', [
                '%oldStatus%' => $this->getStatus($this->getOriginal('idestado'))->nombre,
                '%newStatus%' => $newStatus->nombre
            ]);
            if (false === $this->log($messageLog)) {
                return false;
            }
        }

        return parent::onChange($field);
    }

    /**
     * Tras crear el servicio, notifica a asignado, agente y cliente y registra la creación en el historial.
     */
    protected function onInsert(): void
    {
        // enviamos notificaciones
        if ($this->asignado) {
            $this->notifyAssignedUser('new-service-assignee');
        }
        if ($this->codagente) {
            $this->notifyAgent('new-service-agent');
        }
        if ($this->codcliente) {
            $this->notifyCustomer('new-service-customer');
        }

        // el registro se guarda en el historial del propio servicio, por eso no se envía su número
        $message = Tools::trans('new-service-created', [
            '%status%' => $this->getStatus()->nombre
        ]);
        if (false === $this->log($message)) {
            Tools::log()->error('save-error', ['%model%' => mb_strtolower(Tools::trans('history'))]);
        }

        parent::onInsert();
    }

    /**
     * Tras actualizar el servicio, trata los cambios de asignado, agente, cliente, creador y estado.
     */
    protected function onUpdate(): void
    {
        if ($this->asignado != $this->getOriginal('asignado')) {
            $this->onUpdateAsignado();
        }

        if ($this->codagente != $this->getOriginal('codagente')) {
            $this->onUpdateCodagente();
        }

        if ($this->codcliente != $this->getOriginal('codcliente')) {
            $this->onUpdateCodcliente();
        }

        if ($this->nick != $this->getOriginal('nick')) {
            $this->onUpdateUser();
        }

        if ($this->idestado != $this->getOriginal('idestado')) {
            $this->onUpdateStatus();
        }

        parent::onUpdate();
    }

    /**
     * Registra el cambio de usuario asignado y se lo notifica al nuevo.
     */
    protected function onUpdateAsignado(): void
    {
        $newAssigned = $this->getAsignado();
        $oldAssigned = $this->getAsignado($this->getOriginal('asignado') ?? '');

        // añadimos el cambio al log
        $messageLog = Tools::trans('changed-assigned-to', [
            '%oldAssigned%' => $oldAssigned->nick ?? '-',
            '%newAssigned%' => $newAssigned->nick ?? '-'
        ]);
        $this->logOrWarn($messageLog);

        // enviamos las notificaciones
        if ($this->asignado) {
            $this->notifyAssignedUser('new-service-assignee');
        }
    }

    /**
     * Registra el cambio de agente y se lo notifica al nuevo.
     */
    protected function onUpdateCodagente(): void
    {
        $newAgent = $this->getAgent();
        $oldAgent = $this->getAgent($this->getOriginal('codagente') ?? '');

        // añadimos el cambio al log
        $messageLog = Tools::trans('changed-agent-to', [
            '%oldAgent%' => $oldAgent->nombre ?? '-',
            '%newAgent%' => $newAgent->nombre ?? '-'
        ]);
        $this->logOrWarn($messageLog);

        // enviamos las notificaciones
        if ($this->codagente) {
            $this->notifyAgent('new-service-agent');
        }
    }

    /**
     * Registra el cambio de cliente y se lo notifica al nuevo.
     */
    protected function onUpdateCodcliente(): void
    {
        $newCustomer = $this->getCustomer();
        $oldCustomer = $this->getCustomer($this->getOriginal('codcliente') ?? '');

        // añadimos el cambio al log
        $messageLog = Tools::trans('changed-customer-to', [
            '%oldCustomer%' => $oldCustomer->nombre ?? '-',
            '%newCustomer%' => $newCustomer->nombre ?? '-'
        ]);
        $this->logOrWarn($messageLog);

        // enviamos las notificaciones
        if ($this->codcliente) {
            $this->notifyCustomer('new-service-customer');
        }
    }

    /**
     * Notifica el cambio de estado a quien marque el nuevo estado (agente, asignado, cliente o creador).
     */
    protected function onUpdateStatus(): void
    {
        $notification = 'new-service-status';

        // obtenemos el estado
        $newStatus = $this->getStatus();

        // notificamos al agente
        if ($newStatus->notificaragente) {
            $this->notifyAgent($notification);
        }

        // notificamos al asignado
        if ($newStatus->notificarasignado) {
            $this->notifyAssignedUser($notification);
        }

        // notificamos al cliente
        if ($newStatus->notificarcliente) {
            $this->notifyCustomer($notification);
        }

        // notificamos al usuario
        if ($newStatus->notificarusuario) {
            $this->notifyUser($notification);
        }
    }

    /**
     * Registra el cambio de usuario creador y se lo notifica al nuevo.
     */
    protected function onUpdateUser(): void
    {
        $newUser = $this->getUser();
        $oldUser = $this->getUser($this->getOriginal('nick') ?? '');

        // añadimos el cambio al log
        $messageLog = Tools::trans('changed-user-to', [
            '%oldUser%' => $oldUser->nick ?? '-',
            '%newUser%' => $newUser->nick ?? '-'
        ]);
        $this->logOrWarn($messageLog);

        // enviamos las notificaciones
        if ($this->nick) {
            $this->notifyUser('new-service-user');
        }
    }
}
