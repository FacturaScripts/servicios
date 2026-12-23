<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\Servicios\Lib;

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\Empresa;
use FacturaScripts\Dinamic\Model\FirmaSolicitud;
use FacturaScripts\Plugins\FirmarDocumentos\Lib\FirmaFuenteBase;

/**
 * Datos de un servicio en las plantillas legales de FirmarDocumentos, y sus plantillas de ejemplo.
 * Init la registra sólo si el plugin FirmarDocumentos está activo.
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class FirmaServicios extends FirmaFuenteBase
{
    /** @var string[] Claves que se pueden actualizar con lo que escriba quien firma => columna. */
    const EDITABLE = [
        'servicio_descripcion' => 'descripcion',
        'servicio_material' => 'material',
        'servicio_observaciones' => 'observaciones',
        'servicio_telefono' => 'telefono1',
    ];

    /** @var string Carpeta de los textos de ejemplo. */
    const FOLDER = FS_FOLDER . '/Plugins/Servicios/Data/Plantillas/';

    /**
     * Guarda en el servicio los datos elegidos.
     *
     * @param array $values Clave => valor.
     * @param Cliente $customer Cliente.
     * @param ?object $record Servicio desde el que se envió la plantilla.
     * @param FirmaSolicitud $solicitud Solicitud firmada.
     *
     * @return bool
     */
    public function apply(array $values, Cliente $customer, ?object $record, FirmaSolicitud $solicitud): bool
    {
        // un servicio cerrado no se puede modificar
        if (null === $record || $record->modelClassName() !== 'ServicioAT' || false === $record->editable) {
            Tools::log()->warning('not-allowed-modify');
            return false;
        }

        foreach ($values as $key => $value) {
            $record->{self::EDITABLE[$key]} = $value;
        }

        return $record->save();
    }

    /**
     * Claves que se pueden elegir como dato de la ficha.
     *
     * @return string[]
     */
    public function editableKeys(): array
    {
        return array_keys(self::EDITABLE);
    }

    /**
     * Plantillas de ejemplo: el contrato, para enviar desde el cliente, y la orden de
     * reparación, para enviar desde el servicio.
     *
     * @return array
     */
    public function examples(): array
    {
        $taxId = ['identificador_fiscal', 'Identificador fiscal', 'nif', 'cliente_cifnif', true];

        return [
            'servicios' => [
                'name' => 'Contrato de servicios o mantenimiento (ejemplo)',
                'text' => (string)file_get_contents(self::FOLDER . 'contrato-servicios.md'),
                'fields' => [
                    ['razon_social', 'Nombre o razón social', 'text', 'cliente_razonsocial', true],
                    $taxId,
                    ['direccion', 'Dirección completa', 'text', 'cliente_direccion', true],
                ],
            ],
            'reparacion' => [
                'name' => 'Orden de reparación (ejemplo)',
                'text' => (string)file_get_contents(self::FOLDER . 'orden-reparacion.md'),
                'fields' => [
                    $taxId,
                    ['telefono', 'Teléfono', 'phone', 'servicio_telefono', true],
                    ['equipo', 'Equipo, marca y modelo', 'text', '', true],
                    ['numero_serie', 'Número de serie', 'text', '', false],
                    ['averia', 'Avería o trabajo solicitado', 'text', 'servicio_descripcion', true],
                    ['accesorios', 'Accesorios que entrega', 'text', 'servicio_material', false],
                    ['copia', 'He hecho copia de seguridad de mis datos o no la necesito', 'checkbox', '', true],
                    ['autorizo', 'Autorizo el diagnóstico y acepto las condiciones', 'checkbox', '', true],
                ],
            ],
        ];
    }

    /**
     * Claves que se pueden usar en el texto.
     *
     * @return array Clave => clave de traducción.
     */
    public function keys(): array
    {
        return [
            'servicio_codigo' => 'firma-servicio-codigo',
            'servicio_fecha' => 'firma-servicio-fecha',
            'servicio_equipo' => 'firma-servicio-equipo',
            'servicio_descripcion' => 'firma-servicio-descripcion',
            'servicio_material' => 'firma-servicio-material',
            'servicio_solucion' => 'firma-servicio-solucion',
            'servicio_observaciones' => 'firma-servicio-observaciones',
            'servicio_telefono' => 'firma-servicio-telefono',
        ];
    }

    /**
     * Desde un servicio se pueden enviar plantillas.
     *
     * @return array
     */
    public function models(): array
    {
        return ['ServicioAT' => 'service'];
    }

    /**
     * Título del grupo de claves.
     *
     * @return string
     */
    public function title(): string
    {
        return 'service';
    }

    /**
     * Valores del servicio desde el que se envía la plantilla.
     *
     * @param Empresa $company Empresa.
     * @param ?Cliente $customer Cliente.
     * @param ?object $record Servicio, o null si se envía desde otro sitio.
     *
     * @return array
     */
    public function values(Empresa $company, ?Cliente $customer, ?object $record): array
    {
        if (null === $record || $record->modelClassName() !== 'ServicioAT') {
            return [];
        }

        $machines = array_map(function ($machine): string {
            return Tools::fixHtml($machine->nombre) . ($machine->numserie ? ' (' . Tools::fixHtml($machine->numserie) . ')' : '');
        }, $record->getMachines());

        $values = [
            'servicio_codigo' => (string)Tools::fixHtml($record->codigo),
            'servicio_equipo' => implode(', ', $machines),
            'servicio_fecha' => (string)$record->fecha,
            'servicio_solucion' => (string)Tools::fixHtml($record->solucion),
        ];
        foreach (self::EDITABLE as $key => $column) {
            $values[$key] = (string)Tools::fixHtml($record->{$column});
        }

        return $values;
    }
}
