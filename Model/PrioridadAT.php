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

namespace FacturaScripts\Plugins\Servicios\Model;

use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Template\ModelTrait;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;

/**
 * Description of PrioridadAT
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class PrioridadAT extends ModelClass
{
    use ModelTrait;

    /** @var int Clave primaria. Identificador de la prioridad. */
    public $id;

    /** @var string Nombre de la prioridad. */
    public $nombre;

    /** @var bool Indica si es la prioridad predeterminada para nuevos servicios. */
    public $predeterminado;

    /**
     * Valores iniciales: no predeterminada.
     */
    public function clear(): void
    {
        parent::clear();
        $this->predeterminado = false;
    }

    /**
     * Elimina la prioridad. Si era la predeterminada, marca otra como predeterminada.
     *
     * @return bool
     */
    public function delete(): bool
    {
        if (false === parent::delete()) {
            return false;
        }

        if ($this->predeterminado) {
            // ponemos alguna prioridad como predeterminada
            foreach ($this->all() as $item) {
                $item->predeterminado = true;
                if ($item->save()) {
                    break;
                }
            }
        }

        return true;
    }

    /**
     * Guarda la prioridad y, si es la predeterminada, quita la marca a las demás.
     *
     * @return bool
     */
    public function save(): bool
    {
        if (false === parent::save()) {
            return false;
        }

        if ($this->predeterminado) {
            $where = [
                Where::eq('predeterminado', true),
                Where::notEq('id', $this->id)
            ];
            foreach ($this->all($where) as $priority) {
                $priority->predeterminado = false;
                $priority->save();
            }
        }

        return true;
    }

    /**
     * Nombre de la tabla.
     *
     * @return string
     */
    public static function tableName(): string
    {
        return 'serviciosat_prioridades';
    }

    /**
     * Limpia el HTML del nombre y asigna el identificador si falta.
     *
     * @return bool
     */
    public function test(): bool
    {
        $this->nombre = Tools::noHtml($this->nombre);

        if (empty($this->id)) {
            $this->id = $this->newCode();
        }

        return parent::test();
    }

    /**
     * URL de la prioridad: la pestaña de ajustes de la lista de servicios.
     *
     * @param string $type tipo de URL.
     * @param string $list lista de destino.
     *
     * @return string
     */
    public function url(string $type = 'auto', string $list = 'ListServicioAT?activetab=List'): string
    {
        return parent::url($type, $list);
    }
}
