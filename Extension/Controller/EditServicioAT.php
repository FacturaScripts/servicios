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

namespace FacturaScripts\Plugins\Servicios\Extension\Controller;

use Closure;
use FacturaScripts\Plugins\FirmarDocumentos\Lib\DocSignatureTrait;

/**
 * Añade la pestaña Firma, para enviar plantillas legales desde un servicio. Sólo se carga con el
 * plugin FirmarDocumentos activo.
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class EditServicioAT
{
    use DocSignatureTrait;

    /**
     * Crea la pestaña.
     *
     * @return Closure
     */
    public function createViews(): Closure
    {
        return function () {
            $this->createViewFirmaDocumento();
        };
    }

    /**
     * Atiende las acciones de la pestaña.
     *
     * @return Closure
     */
    public function execPreviousAction(): Closure
    {
        return function ($action) {
            return $this->execFirmaAction($action);
        };
    }

    /**
     * Carga las solicitudes de firma y las plantillas.
     *
     * @return Closure
     */
    public function loadData(): Closure
    {
        return function ($viewName, $view) {
            $this->loadDataFirmaDocumento($viewName, $view, true);
        };
    }
}
