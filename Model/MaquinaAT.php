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
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\Fabricante;

/**
 * Description of MaquinaAT
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class MaquinaAT extends ModelClass
{
    use ModelTrait;

    /** @var bool Indica si la máquina está activa y puede seleccionarse en nuevos servicios. */
    public $activo;

    /** @var string Código del agente relacionado con la máquina. */
    public $codagente;

    /** @var string Código del cliente propietario de la máquina. */
    public $codcliente;

    /** @var string Código del fabricante de la máquina. */
    public $codfabricante;

    /** @var string Descripción de la máquina. */
    public $descripcion;

    /** @var string Fecha de alta de la máquina. */
    public $fecha;

    /** @var int Clave primaria. Identificador de la máquina. */
    public $idmaquina;

    /** @var string Nombre de la máquina. */
    public $nombre;

    /** @var string Número de serie de la máquina. */
    public $numserie;

    /** @var string Referencia del producto relacionado con la máquina. */
    public $referencia;

    /**
     * Valores iniciales: activa y con la fecha de hoy.
     */
    public function clear(): void
    {
        parent::clear();
        $this->activo = true;
        $this->fecha = Tools::date();
    }

    /**
     * Fabricante de la máquina.
     *
     * @return Fabricante
     */
    public function getFabricante(): Fabricante
    {
        $fabricante = new Fabricante();
        $fabricante->load($this->codfabricante);
        return $fabricante;
    }

    /**
     * Fuerza la creación de las tablas de clientes y fabricantes, de las que depende.
     *
     * @return string
     */
    public function install(): string
    {
        new Cliente();
        new Fabricante();

        return parent::install();
    }

    /**
     * Columna de la clave primaria.
     *
     * @return string
     */
    public static function primaryColumn(): string
    {
        return 'idmaquina';
    }

    /**
     * Columna que describe el registro.
     *
     * @return string
     */
    public function primaryDescriptionColumn(): string
    {
        return 'idmaquina';
    }

    /**
     * Nombre de la tabla.
     *
     * @return string
     */
    public static function tableName(): string
    {
        return 'serviciosat_maquinas';
    }

    /**
     * Limpia el HTML de los textos y exige el nombre de la máquina.
     *
     * @return bool
     */
    public function test(): bool
    {
        $fields = ['descripcion', 'nombre', 'numserie', 'referencia'];
        foreach ($fields as $key) {
            $this->{$key} = Tools::noHtml($this->{$key});
        }

        // el nombre es obligatorio: es lo que identifica a la máquina en el asistente y en los listados
        $this->nombre = trim((string)$this->nombre);
        if ($this->nombre === '') {
            Tools::log()->warning('field-can-not-be-null', [
                '%fieldName%' => 'nombre',
                '%tableName%' => static::tableName()
            ]);
            return false;
        }

        return parent::test();
    }

    /**
     * URL de la máquina: la pestaña de ajustes de la lista de servicios.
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
