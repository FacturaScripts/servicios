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

use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Template\ModelTrait;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Agente;
use FacturaScripts\Dinamic\Model\PresupuestoCliente;
use FacturaScripts\Dinamic\Model\ServicioAT as DinServicioAT;
use FacturaScripts\Dinamic\Model\Stock;
use FacturaScripts\Dinamic\Model\Variante;

/**
 * Description of TrabajoAT
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class TrabajoAT extends ModelClass
{
    use ModelTrait;

    /**
     * Acción: no hacer nada.
     */
    const STATUS_NONE = 0;
    /**
     * Acción: pendiente de facturar.
     */
    const STATUS_MAKE_INVOICE = 1;
    /**
     * Acción: ya facturado.
     */
    const STATUS_INVOICED = 2;
    /**
     * Acción: pendiente de albarán.
     */
    const STATUS_MAKE_DELIVERY_NOTE = 3;
    /**
     * Acción: ya en albarán.
     */
    const STATUS_DELIVERY_NOTE = 4;
    /**
     * Acción: pendiente de presupuesto.
     */
    const STATUS_MAKE_ESTIMATION = 5;
    /**
     * Acción: ya en presupuesto.
     */
    const STATUS_ESTIMATION = 6;
    /**
     * Sin uso en el plugin: se mantiene por compatibilidad con plugins o datos que la usen.
     */
    const STATUS_SUBTRACT_STOCK = -1;

    /** @var float Cantidad del producto o de las unidades del trabajo. */
    public $cantidad;

    /** @var string Código del agente que realiza el trabajo. */
    public $codagente;

    /** @var string Descripción del trabajo realizado. */
    public $descripcion;

    /** @var int Estado de facturación del trabajo. Ver constantes STATUS_*. */
    public $estado;

    /** @var float Porcentaje de descuento que se aplica al precio del trabajo. */
    public $dtopor;

    /** @var string Fecha de finalización del trabajo. */
    public $fechafin;

    /** @var string Fecha de inicio del trabajo. */
    public $fechainicio;

    /** @var string Hora de finalización del trabajo. */
    public $horafin;

    /** @var string Hora de inicio del trabajo. */
    public $horainicio;

    /** @var int Identificador del servicio al que pertenece el trabajo. */
    public $idservicio;

    /** @var int Clave primaria. Identificador del trabajo. */
    public $idtrabajo;

    /** @var string Nick del usuario que realiza el trabajo. */
    public $nick;

    /** @var string Observaciones internas del trabajo. */
    public $observaciones;

    /** @var float Precio unitario del trabajo o producto. */
    public $precio;

    /** @var string Referencia del producto utilizado en el trabajo. */
    public $referencia;

    /** @var string Mensaje para el log del servicio al actualizar el trabajo (vacío: mensaje genérico de actualización). */
    protected $messageLog = '';

    /**
     * Calcula las horas trabajadas: los días entre fechainicio y fechafin por 24 más la
     * diferencia entre horainicio y horafin. Es el cálculo del botón de calcular horas de
     * la ficha del servicio y del endpoint calcularHorasTrabajoAT de la API.
     *
     * @return float horas trabajadas (0 si faltan las fechas y las horas de fin).
     */
    public function calculateHours(): float
    {
        $days = 0;
        if (false === empty($this->fechainicio) && false === empty($this->fechafin)) {
            $diff = strtotime($this->fechafin) - strtotime($this->fechainicio);
            $days = (int)ceil($diff / 86400);
        }

        $hours = 0.0;
        if (false === empty($this->horainicio) && false === empty($this->horafin)) {
            $start = date_parse_from_format('H:i:s', $this->horainicio);
            $end = date_parse_from_format('H:i:s', $this->horafin);
            $ini = ($start['hour'] * 3600) + ($start['minute'] * 60) + $start['second'];
            $fin = ($end['hour'] * 3600) + ($end['minute'] * 60) + $end['second'];
            $hours = round(($fin - $ini) / 3600, 4);
        }

        return ($days * 24) + $hours;
    }

    /**
     * Valores iniciales: cantidad 1, acción por defecto de los ajustes, inicio ahora y precio 0.
     */
    public function clear(): void
    {
        parent::clear();
        $this->cantidad = 1.0;
        $this->dtopor = 0.0;
        $this->estado = (int)Tools::settings('servicios', 'workstatus');
        $this->fechainicio = Tools::date();
        $this->horainicio = Tools::hour();
        $this->precio = 0.0;
    }

    /**
     * Servicio al que pertenece el trabajo.
     *
     * @return DinServicioAT
     */
    public function getServicio(): DinServicioAT
    {
        $servicio = new DinServicioAT();
        $servicio->load($this->idservicio);
        return $servicio;
    }

    /**
     * Acciones disponibles de un trabajo, con su nombre traducido.
     *
     * @return array
     */
    public static function getAvailableStatus(): array
    {
        return [
            self::STATUS_NONE => Tools::trans('do-nothing'),
            self::STATUS_MAKE_INVOICE => Tools::trans('make-invoice'),
            self::STATUS_INVOICED => Tools::trans('invoiced'),
            self::STATUS_MAKE_DELIVERY_NOTE => Tools::trans('make-delivery-note'),
            self::STATUS_DELIVERY_NOTE => Tools::trans('delivery-note'),
            self::STATUS_MAKE_ESTIMATION => Tools::trans('make-estimation'),
            self::STATUS_ESTIMATION => Tools::trans('estimation'),
        ];
    }

    /**
     * Variante del producto indicado por la referencia.
     *
     * @return Variante
     */
    public function getVariante(): Variante
    {
        $variante = new Variante();
        $variante->loadWhereEq('referencia', $this->referencia);
        return $variante;
    }

    /**
     * Fuerza la creación de las tablas de las que depende.
     *
     * @return string
     */
    public function install(): string
    {
        new ServicioAT();
        new Variante();
        new Agente();

        return parent::install();
    }

    /**
     * Columna de la clave primaria.
     *
     * @return string
     */
    public static function primaryColumn(): string
    {
        return 'idtrabajo';
    }

    /**
     * Nombre de la tabla.
     *
     * @return string
     */
    public static function tableName(): string
    {
        return 'serviciosat_trabajos';
    }

    /**
     * Limpia el HTML, normaliza hora de fin y cantidad vacías, y con referencia completa precio y descripción como en un presupuesto del cliente.
     *
     * @return bool
     */
    public function test(): bool
    {
        foreach (['descripcion', 'observaciones', 'referencia'] as $field) {
            $this->{$field} = Tools::noHtml($this->{$field});
        }

        if (empty($this->horafin)) {
            $this->horafin = null;
        }

        // si se deja la cantidad vacía en el formulario, guardamos 0 en lugar de null
        if (empty($this->cantidad)) {
            $this->cantidad = 0.0;
        }

        if (empty($this->dtopor)) {
            $this->dtopor = 0.0;
        }

        if ($this->referencia) {
            // guardamos el precio que le asignaríamos si le hacemos un presupuesto al cliente
            $doc = new PresupuestoCliente();
            $doc->setSubject($this->getServicio()->getSubject());
            $line = $doc->getNewProductLine($this->referencia);
            $this->precio = empty($this->precio) ? $line->pvpunitario : $this->precio;
            $this->descripcion = empty($this->descripcion) ? $line->descripcion : $this->descripcion;
        }

        return parent::test();
    }

    /**
     * URL del trabajo: la del servicio al que pertenece.
     *
     * @param string $type tipo de URL.
     * @param string $list lista de destino.
     *
     * @return string
     */
    public function url(string $type = 'auto', string $list = 'ListServicioAT'): string
    {
        return empty($this->idservicio) ? parent::url($type, $list) : $this->getServicio()->url();
    }

    /**
     * Prepara el mensaje del historial del servicio al cambiar la cantidad del trabajo.
     */
    protected function onChangeCantidad(): void
    {
        // añadimos el cambio al log
        $this->messageLog = Tools::trans('changed-quantity-work-to', [
            // sin referencia, el marcador quedaba sin sustituir en el historial
            '%reference%' => $this->referencia ?: (string)$this->descripcion,
            '%oldQuantity%' => $this->getOriginal('cantidad'),
            '%newQuantity%' => $this->cantidad,
            '%work%' => $this->idtrabajo
        ]);
    }

    /**
     * Prepara el mensaje del historial del servicio al cambiar la referencia del trabajo.
     */
    protected function onChangeReferencia(): void
    {
        // añadimos el cambio al log
        $this->messageLog = Tools::trans('changed-referencia-work-to', [
            '%oldReference%' => $this->getOriginal('referencia') ?: '-',
            '%newReference%' => $this->referencia ?: '-',
            '%work%' => $this->idtrabajo
        ]);
    }

    /**
     * Al borrar el trabajo, devuelve el stock y recalcula el neto del servicio.
     */
    protected function onDelete(): void
    {
        parent::onDelete();

        $this->updateStock($this->referencia, $this->cantidad, $this->estado);

        $this->getServicio()->calculatePriceNet();
    }

    /**
     * Al crear el trabajo, descuenta el stock, recalcula el neto y lo registra en el historial del servicio.
     */
    protected function onInsert(): void
    {
        $this->updateStock($this->referencia, 0 - $this->cantidad, $this->estado);

        $this->getServicio()->calculatePriceNet();

        $log = new ServicioATLog();
        $log->idservicio = $this->idservicio;
        // el registro se guarda en el historial del propio servicio, por eso no se envía su número
        $log->message = Tools::trans('new-work-created', [
            '%key%' => $this->id()
        ]);
        $log->context = $this;
        $log->save();

        parent::onInsert();
    }

    /**
     * Al actualizar el trabajo, recalcula el neto y lo registra en el historial del servicio.
     */
    protected function onUpdate(): void
    {
        $this->getServicio()->calculatePriceNet();

        if ($this->cantidad != $this->getOriginal('cantidad')) {
            $this->onChangeCantidad();
        }

        if ($this->referencia != $this->getOriginal('referencia')) {
            $this->onChangeReferencia();
        }

        $log = new ServicioATLog();
        $log->idservicio = $this->idservicio;
        // sin cambio de cantidad ni de referencia se registra el mensaje genérico, ya traducido
        $log->message = $this->messageLog ?: Tools::trans('updated-model', [
            '%model%' => mb_strtolower(Tools::trans('work')),
            '%key%' => $this->idtrabajo,
            '%desc%' => (string)$this->descripcion
        ]);
        $log->context = $this;
        $log->save();

        // el mensaje es solo para este guardado
        $this->messageLog = '';

        parent::onUpdate();
    }

    /**
     * Actualiza el stock antes de guardar los cambios de un trabajo existente.
     *
     * Se hace aquí y no en onChange() porque onChange() se llama una vez por cada campo modificado,
     * y si cambian a la vez la cantidad, el estado o la referencia el stock se movería varias veces.
     *
     * @return bool
     */
    protected function saveUpdate(): bool
    {
        if ($this->isDirty('cantidad') || $this->isDirty('estado') || $this->isDirty('referencia')) {
            // devolvemos el stock de los valores anteriores y restamos el de los nuevos
            $this->updateStock($this->getOriginal('referencia'), $this->getOriginal('cantidad'), $this->getOriginal('estado'));
            $this->updateStock($this->referencia, 0 - $this->cantidad, $this->estado);
        }

        return parent::saveUpdate();
    }

    /**
     * Suma la cantidad indicada al stock de la referencia en el almacén del servicio,
     * si el estado del trabajo es uno de los que descuentan stock.
     *
     * La cantidad y el estado pueden ser null en los trabajos antiguos o importados:
     * en ese caso no se mueve el stock, porque nunca se llegó a descontar.
     *
     * @param string|null $referencia referencia del producto.
     * @param float|null $cantidad cantidad a sumar (negativa para restar).
     * @param int|null $estado estado del trabajo. Ver constantes STATUS_*.
     */
    protected function updateStock(?string $referencia, ?float $cantidad, ?int $estado): void
    {
        // ¿El control de stock en servicios está desactivado?
        if (Tools::settings('servicios', 'disablestockmanagement', false)) {
            return;
        }

        $restan = [self::STATUS_MAKE_INVOICE, self::STATUS_MAKE_DELIVERY_NOTE, self::STATUS_NONE];
        $sumar = in_array($estado, $restan, true) ? $cantidad : 0;
        if (empty($referencia) || empty($cantidad) || empty($sumar)) {
            return;
        }

        // ¿El producto controla stock? Usamos la referencia recibida, que puede ser la anterior del trabajo
        $variante = new Variante();
        if (false === $variante->loadWhereEq('referencia', $referencia) || $variante->getProducto()->nostock) {
            return;
        }

        $stock = new Stock();
        $where = [
            Where::eq('referencia', $referencia),
            Where::eq('codalmacen', $this->getServicio()->codalmacen)
        ];
        if (false === $stock->loadWhere($where)) {
            // no hay registro de stock, lo creamos
            $stock->referencia = $referencia;
            $stock->codalmacen = $this->getServicio()->codalmacen;
        }

        $stock->cantidad += $sumar;
        $stock->save();
    }
}
