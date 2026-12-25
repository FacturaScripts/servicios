<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2020-2023 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\Servicios\Extension\Model;

use Closure;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Plugins\StockAvanzado\Model\MovimientoStock;

/**
 * Extensión del propio modelo TrabajoAT que solo se carga con StockAvanzado activado (ver Init::init()):
 * crea, actualiza y borra el movimiento de stock de cada trabajo en la tabla de movimientos de StockAvanzado.
 */
class TrabajoAT
{
    /**
     * Borra el movimiento de stock del trabajo, si existe.
     *
     * @return Closure
     */
    protected function deleteStockMovement(): Closure
    {
        return function () {
            $movement = new MovimientoStock();
            $where = [
                Where::eq('docid', $this->idtrabajo),
                Where::eq('docmodel', 'TrabajoAT'),
            ];
            if ($movement->loadWhere($where)) {
                $movement->delete();
            }
        };
    }

    /**
     * Fuerza la creación de la tabla de movimientos de stock.
     *
     * @return Closure
     */
    public function install(): Closure
    {
        return function () {
            new MovimientoStock();
        };
    }

    /**
     * Al borrar el trabajo, borra su movimiento de stock.
     *
     * @return Closure
     */
    protected function onDelete(): Closure
    {
        return function () {
            $this->deleteStockMovement();
        };
    }

    /**
     * Al crear el trabajo, genera su movimiento de stock.
     *
     * @return Closure
     */
    protected function onInsert(): Closure
    {
        return function () {
            $this->setStockMovement();
        };
    }

    /**
     * Al actualizar el trabajo, actualiza su movimiento de stock.
     *
     * @return Closure
     */
    protected function onUpdate(): Closure
    {
        return function () {
            $this->setStockMovement();
        };
    }

    /**
     * Crea o actualiza el movimiento de stock del trabajo. Si el estado no descuenta stock, el producto no controla stock o la gestión está desactivada, no deja movimiento.
     *
     * @return Closure
     */
    protected function setStockMovement(): Closure
    {
        return function () {
            // si la gestión de stock en servicios está desactivada, no generamos movimientos
            if (Tools::settings('servicios', 'disablestockmanagement', false)) {
                return;
            }

            // solamente algunos estados modifican el stock
            $estados = [
                \FacturaScripts\Plugins\Servicios\Model\TrabajoAT::STATUS_NONE,
                \FacturaScripts\Plugins\Servicios\Model\TrabajoAT::STATUS_MAKE_INVOICE,
                \FacturaScripts\Plugins\Servicios\Model\TrabajoAT::STATUS_MAKE_DELIVERY_NOTE
            ];
            if (empty($this->referencia) || empty($this->cantidad) || false === in_array($this->estado, $estados)) {
                $this->deleteStockMovement();
                return;
            }

            // ¿El producto controla stock?
            $producto = $this->getVariante()->getProducto();
            if ($producto->nostock) {
                $this->deleteStockMovement();
                return;
            }

            // buscamos el movimiento de stock
            $movement = new MovimientoStock();
            $where = [
                Where::eq('docid', $this->idtrabajo),
                Where::eq('docmodel', 'TrabajoAT'),
            ];
            if (false === $movement->loadWhere($where)) {
                // si no existe, lo creamos
                $movement->docid = $this->idtrabajo;
                $movement->docmodel = 'TrabajoAT';
                $movement->documento = Tools::trans('service') . ' #' . $this->idservicio;
            }

            // la referencia del trabajo puede haber cambiado, así que se actualiza siempre junto a su producto
            $movement->referencia = $this->referencia;
            $movement->idproducto = $producto->idproducto;
            $movement->cantidad = 0 - $this->cantidad;
            $movement->codalmacen = $this->getServicio()->codalmacen;
            $movement->fecha = $this->fechainicio;
            $movement->hora = $this->horainicio;
            $movement->save();
        };
    }
}
