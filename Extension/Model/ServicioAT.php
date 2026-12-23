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

namespace FacturaScripts\Plugins\Servicios\Extension\Model;

use Closure;
use FacturaScripts\Dinamic\Lib\FirmaSolicitudManager;

/**
 * Sólo se carga con el plugin FirmarDocumentos activo.
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class ServicioAT
{
    /**
     * Al borrar el servicio invalida sus enlaces de firma pendientes. Lo firmado se conserva.
     *
     * @return Closure
     */
    public function onDelete(): Closure
    {
        return function () {
            FirmaSolicitudManager::releaseModel($this->modelClassName(), (string)$this->primaryColumnValue());
        };
    }
}
