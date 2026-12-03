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

namespace FacturaScripts\Plugins\Servicios\Model;

use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Template\ModelTrait;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\User;

/**
 * Description of EstadoAT
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class EstadoAT extends ModelClass
{
    use ModelTrait;

    /** @var string Nick del usuario que se asigna automáticamente al servicio con este estado. */
    public $asignado;

    /** @var string Color con el que se muestra el estado en los listados. */
    public $color;

    /** @var bool Indica si los servicios con este estado son modificables. */
    public $editable;

    /** @var int Clave primaria. Identificador del estado. */
    public $id;

    /** @var string Nombre del estado. */
    public $nombre;

    /** @var bool Indica si se notifica por email al agente al pasar a este estado. */
    public $notificaragente;

    /** @var bool Indica si se notifica por email al usuario asignado al pasar a este estado. */
    public $notificarasignado;

    /** @var bool Indica si se notifica por email al cliente al pasar a este estado. */
    public $notificarcliente;

    /** @var bool Indica si se notifica por email al usuario creador al pasar a este estado. */
    public $notificarusuario;

    /** @var bool Indica si es el estado predeterminado para nuevos servicios. */
    public $predeterminado;

    /**
     * Valores iniciales: editable y sin notificaciones.
     */
    public function clear(): void
    {
        parent::clear();
        $this->editable = true;
        $this->notificaragente = false;
        $this->notificarasignado = false;
        $this->notificarcliente = false;
        $this->notificarusuario = false;
        $this->predeterminado = false;
    }

    /**
     * Elimina el estado. Si era el predeterminado, marca otro estado editable como predeterminado.
     *
     * @return bool
     */
    public function delete(): bool
    {
        if (false === parent::delete()) {
            return false;
        }

        if ($this->predeterminado) {
            // ponemos otro estado como predeterminado
            $where = [Where::eq('editable', true)];
            foreach ($this->all($where) as $item) {
                $item->predeterminado = true;
                if ($item->save()) {
                    break;
                }
            }
        }

        return true;
    }

    /**
     * Fuerza la creación de la tabla de usuarios, de la que depende.
     *
     * @return string
     */
    public function install(): string
    {
        new User();

        return parent::install();
    }

    /**
     * Guarda el estado y, si es el predeterminado, quita la marca a los demás.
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
            foreach ($this->all($where) as $status) {
                $status->predeterminado = false;
                $status->save();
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
        return 'serviciosat_estados';
    }

    /**
     * Limpia el HTML del nombre y el color, y asigna el identificador si falta.
     *
     * @return bool
     */
    public function test(): bool
    {
        $this->color = Tools::noHtml($this->color);
        $this->nombre = Tools::noHtml($this->nombre);

        if (empty($this->id)) {
            $this->id = $this->newCode();
        }

        return parent::test();
    }

    /**
     * URL del estado: la pestaña de ajustes de la lista de servicios.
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
