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

namespace FacturaScripts\Plugins\Servicios\Controller\Informes;

use DateTime;
use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\Template\Controller;
use FacturaScripts\Dinamic\Model\Empresa;

/**
 * Informe de servicios: abiertos totales, del último mes, del último año y desglose por estado.
 *
 * Controlador condicional: al estar en Controller/Informes solo se despliega
 * en Dinamic/Controller cuando el plugin Informes está activado.
 *
 * @author Esteban Sánchez Martínez <esteban@factura.city>
 */
class ReportServicioAT extends Controller
{
    /** @var array */
    public $amountsByMonth = [];

    /** @var array */
    public $amountsByYear = [];

    /** @var Empresa[] */
    public $empresas = [];

    /** @var int */
    public $idempresa;

    /** @var int */
    public $openServices;

    /** @var int */
    public $openServicesLastMonth;

    /** @var int */
    public $openServicesLastYear;

    /** @var array */
    public $servicesByAgent = [];

    /** @var array */
    public $servicesByAssigned = [];

    /** @var array */
    public $servicesByClient = [];

    /** @var array */
    public $servicesByMonth = [];

    /** @var array */
    public $servicesByNick = [];

    /** @var array */
    public $servicesByStatus;

    /** @var array */
    public $servicesByYear = [];

    /** @var int */
    public $totalServices;

    /**
     * Datos de la página: menú de informes, título «services».
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'reports';
        $data['title'] = 'services';
        $data['icon'] = 'fa-solid fa-headset';
        return $data;
    }

    /**
     * Carga la empresa elegida y todas las estadísticas, y muestra la plantilla del informe.
     */
    public function run(): void
    {
        parent::run();

        $this->empresas = Empresas::all();
        $this->idempresa = (int)$this->request()->get('idempresa', Empresas::default()->idempresa);

        $this->loadTotalServices();
        $this->loadOpenServices();
        $this->loadOpenServicesLastMonth();
        $this->loadOpenServicesLastYear();
        $this->loadServicesByStatus();
        $this->loadServicesByMonth();
        $this->loadServicesByYear();
        $this->loadServicesByNick();
        $this->loadServicesByAgent();
        $this->loadServicesByAssigned();
        $this->loadServicesByClient();

        $this->pipe('run');
        $this->view('ReportServicioAT.html.twig');
    }

    /**
     * Cuenta los servicios abiertos (editables) de la empresa.
     */
    protected function loadOpenServices(): void
    {
        $sql = 'SELECT COUNT(*) as total FROM serviciosat'
            . ' WHERE editable = ' . $this->db()->var2str(true)
            . ' AND idempresa = ' . $this->db()->var2str($this->idempresa);
        $result = $this->db()->select($sql);
        $this->openServices = (int)($result[0]['total'] ?? 0);
    }

    /**
     * Cuenta los servicios abiertos creados en el último mes.
     */
    protected function loadOpenServicesLastMonth(): void
    {
        $since = date('Y-m-d', strtotime('-1 month'));
        $sql = "SELECT COUNT(*) as total FROM serviciosat WHERE fecha >= '" . $since . "'"
            . ' AND editable = ' . $this->db()->var2str(true)
            . ' AND idempresa = ' . $this->db()->var2str($this->idempresa);
        $result = $this->db()->select($sql);
        $this->openServicesLastMonth = (int)($result[0]['total'] ?? 0);
    }

    /**
     * Cuenta los servicios abiertos creados en el último año.
     */
    protected function loadOpenServicesLastYear(): void
    {
        $since = date('Y-m-d', strtotime('-1 year'));
        $sql = "SELECT COUNT(*) as total FROM serviciosat WHERE fecha >= '" . $since . "'"
            . ' AND editable = ' . $this->db()->var2str(true)
            . ' AND idempresa = ' . $this->db()->var2str($this->idempresa);
        $result = $this->db()->select($sql);
        $this->openServicesLastYear = (int)($result[0]['total'] ?? 0);
    }

    /**
     * Cuenta los servicios por agente.
     */
    protected function loadServicesByAgent(): void
    {
        $sql = 'SELECT s.codagente, a.nombre, COUNT(s.idservicio) as total'
            . ' FROM serviciosat s'
            . ' LEFT JOIN agentes a ON a.codagente = s.codagente'
            . ' WHERE s.idempresa = ' . $this->db()->var2str($this->idempresa)
            . ' GROUP BY s.codagente, a.nombre'
            . ' ORDER BY total DESC';
        $this->servicesByAgent = $this->db()->select($sql);
    }

    /**
     * Cuenta los servicios por usuario asignado.
     */
    protected function loadServicesByAssigned(): void
    {
        $sql = 'SELECT asignado, COUNT(*) as total'
            . ' FROM serviciosat'
            . ' WHERE idempresa = ' . $this->db()->var2str($this->idempresa)
            . ' GROUP BY asignado'
            . ' ORDER BY total DESC';
        $this->servicesByAssigned = $this->db()->select($sql);
    }

    /**
     * Cuenta los servicios por cliente.
     */
    protected function loadServicesByClient(): void
    {
        $sql = 'SELECT s.codcliente, c.nombre, COUNT(s.idservicio) as total'
            . ' FROM serviciosat s'
            . ' LEFT JOIN clientes c ON c.codcliente = s.codcliente'
            . ' WHERE s.idempresa = ' . $this->db()->var2str($this->idempresa)
            . ' GROUP BY s.codcliente, c.nombre'
            . ' ORDER BY total DESC';
        $this->servicesByClient = $this->db()->select($sql);
    }

    /**
     * Calcula cuántos servicios y qué importe hay por mes.
     */
    protected function loadServicesByMonth(): void
    {
        // genera los 12 meses completos con valor 0 para no dejar huecos en el gráfico
        // partimos del día 1: restando meses a un día 29, 30 o 31 se saltarían los meses más cortos
        $now = new DateTime('first day of this month');
        for ($i = 11; $i >= 0; $i--) {
            $date = clone $now;
            $date->modify("-$i months");
            $this->servicesByMonth[$date->format('Y-m')] = 0;
            $this->amountsByMonth[$date->format('Y-m')] = 0.0;
        }

        $since = (clone $now)->modify('-11 months')->format('Y-m-01');
        // EXTRACT() funciona igual en MySQL y en PostgreSQL (DATE_FORMAT() solo existe en MySQL)
        $sql = 'SELECT EXTRACT(YEAR FROM fecha) as anyo, EXTRACT(MONTH FROM fecha) as mes, COUNT(*) as total,'
            . ' COALESCE(SUM(neto), 0) as neto'
            . ' FROM serviciosat'
            . " WHERE fecha >= '" . $since . "'"
            . ' AND idempresa = ' . $this->db()->var2str($this->idempresa)
            . ' GROUP BY EXTRACT(YEAR FROM fecha), EXTRACT(MONTH FROM fecha)';
        foreach ($this->db()->select($sql) as $row) {
            $periodo = sprintf('%04d-%02d', (int)$row['anyo'], (int)$row['mes']);
            if (isset($this->servicesByMonth[$periodo])) {
                $this->servicesByMonth[$periodo] = (int)$row['total'];
                $this->amountsByMonth[$periodo] = (float)$row['neto'];
            }
        }
    }

    /**
     * Cuenta los servicios por usuario creador.
     */
    protected function loadServicesByNick(): void
    {
        $sql = 'SELECT nick, COUNT(*) as total'
            . ' FROM serviciosat'
            . ' WHERE idempresa = ' . $this->db()->var2str($this->idempresa)
            . ' GROUP BY nick'
            . ' ORDER BY total DESC';
        $this->servicesByNick = $this->db()->select($sql);
    }

    /**
     * Calcula cuántos servicios y qué importe hay por estado.
     */
    protected function loadServicesByStatus(): void
    {
        $sql = 'SELECT e.id, e.nombre, e.color, e.editable, COUNT(s.idservicio) as total,'
            . ' COALESCE(SUM(s.neto), 0) as neto'
            . ' FROM serviciosat_estados e'
            . ' LEFT JOIN serviciosat s ON s.idestado = e.id'
            . ' AND s.idempresa = ' . $this->db()->var2str($this->idempresa)
            . ' GROUP BY e.id, e.nombre, e.color, e.editable'
            . ' ORDER BY total DESC';
        $this->servicesByStatus = $this->db()->select($sql);
    }

    /**
     * Calcula cuántos servicios y qué importe hay por año.
     */
    protected function loadServicesByYear(): void
    {
        // EXTRACT() funciona igual en MySQL y en PostgreSQL (YEAR() solo existe en MySQL)
        $sql = 'SELECT EXTRACT(YEAR FROM fecha) as periodo, COUNT(*) as total,'
            . ' COALESCE(SUM(neto), 0) as neto'
            . ' FROM serviciosat'
            . ' WHERE idempresa = ' . $this->db()->var2str($this->idempresa)
            . ' AND fecha IS NOT NULL'
            . ' GROUP BY EXTRACT(YEAR FROM fecha)'
            . ' ORDER BY periodo ASC';
        foreach ($this->db()->select($sql) as $row) {
            // PostgreSQL devuelve el año como numérico: lo pasamos a entero para usarlo de clave
            $periodo = (string)(int)$row['periodo'];
            $this->servicesByYear[$periodo] = (int)$row['total'];
            $this->amountsByYear[$periodo] = (float)$row['neto'];
        }
    }

    /**
     * Cuenta los servicios de la empresa.
     */
    protected function loadTotalServices(): void
    {
        $sql = 'SELECT COUNT(*) as total FROM serviciosat'
            . ' WHERE idempresa = ' . $this->db()->var2str($this->idempresa);
        $result = $this->db()->select($sql);
        $this->totalServices = (int)($result[0]['total'] ?? 0);
    }
}
