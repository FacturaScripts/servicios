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

namespace FacturaScripts\Plugins\Servicios;

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Controller\ApiRoot;
use FacturaScripts\Core\Kernel;
use FacturaScripts\Core\Lib\AjaxForms\SalesHeaderHTML;
use FacturaScripts\Core\Migrations;
use FacturaScripts\Core\Model\Role;
use FacturaScripts\Core\Model\RoleAccess;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Controller\SendTicket;
use FacturaScripts\Dinamic\Lib\ExportManager;
use FacturaScripts\Dinamic\Lib\FirmaFuentes;
use FacturaScripts\Dinamic\Lib\StockMovementManager;
use FacturaScripts\Dinamic\Lib\Tickets\Service;
use FacturaScripts\Dinamic\Model\AlbaranCliente;
use FacturaScripts\Dinamic\Model\EmailNotification;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Dinamic\Model\PedidoCliente;
use FacturaScripts\Dinamic\Model\PresupuestoCliente;

/**
 * Description of Init
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
final class Init extends InitClass
{
    /**
     * Nombre del rol que se crea para el plugin.
     */
    const ROLE_NAME = 'Servicios';

    /**
     * Registra las rutas de la API, las extensiones, los exportadores, el mod de ventas y, con StockAvanzado, el mod y la extensión de stock. Las extensiones de
     * Randomizer y de WhatsAppClient solo se cargan si esos plugins están activos.
     */
    public function init(): void
    {
        // endpoints de la API para generar documentos de un servicio y calcular las horas de un trabajo
        Kernel::addRoute('/api/3/generarDocumentoServicioAT', 'ApiServiciosAT', -1);
        Kernel::addRoute('/api/3/calcularHorasTrabajoAT', 'ApiServiciosAT', -1);
        ApiRoot::addCustomResource('generarDocumentoServicioAT');
        ApiRoot::addCustomResource('calcularHorasTrabajoAT');

        // extensions
        $this->loadExtension(new Extension\Controller\CopyModel());
        $this->loadExtension(new Extension\Controller\EditCliente());
        $this->loadExtension(new Extension\Controller\EditProducto());
        $this->loadExtension(new Extension\Controller\ListAlbaranCliente());
        $this->loadExtension(new Extension\Controller\ListFacturaCliente());
        $this->loadExtension(new Extension\Controller\ListPedidoCliente());
        $this->loadExtension(new Extension\Controller\ListPresupuestoCliente());

        // tickets
        if (Plugins::isEnabled('Tickets')) {
            SendTicket::addFormat(Service::class, 'ServicioAT', 'service');
        }

        if (Plugins::isEnabled('Randomizer')) {
            $this->loadExtension(new Extension\Controller\Randomizer());
        }

        // bloque de servicios de los clientes en la pantalla de la conversación de WhatsApp
        if (Plugins::isEnabled('WhatsAppClient')) {
            $this->loadExtension(new Extension\Controller\WaClientChat());
        }

        // datos, pestaña Firma y plantillas de ejemplo para FirmarDocumentos 2.0 o superior
        if (Plugins::isEnabled('FirmarDocumentos') && class_exists('FacturaScripts\\Plugins\\FirmarDocumentos\\Lib\\FirmaFuenteBase')) {
            FirmaFuentes::addSource(new Lib\FirmaServicios());
            $this->loadExtension(new Extension\Controller\EditServicioAT());
            $this->loadExtension(new Extension\Model\ServicioAT());
        }

        // export manager
        if (Plugins::isEnabled('PlantillasPDF')) {
            ExportManager::addOptionModel('PlantillasPDFserviciosExport', 'PDF', 'ServicioAT');
            ExportManager::addOptionModel('PlantillasMAILserviciosExport', 'MAIL', 'ServicioAT');
        } else {
            ExportManager::addOptionModel('PDFserviciosExport', 'PDF', 'ServicioAT');
            ExportManager::addOptionModel('MAILserviciosExport', 'MAIL', 'ServicioAT');
        }

        // mod para los documentos de venta
        SalesHeaderHTML::addMod(new Mod\SalesHeaderHTMLMod());

        // mod y extensión para StockAvanzado
        if (Plugins::isEnabled('StockAvanzado')) {
            StockMovementManager::addMod(new Mod\StockMovementMod());
            $this->loadExtension(new Extension\Model\TrabajoAT());
        }
    }

    /**
     * Sin acciones: el plugin no limpia nada al desinstalarse.
     */
    public function uninstall(): void
    {
    }

    /**
     * Repara datos huérfanos, crea las tablas, los ajustes, el rol y las notificaciones, y ejecuta las migraciones.
     */
    public function update(): void
    {
        $this->fixMissingAgents();
        $this->fixMissingCustomers();

        new Model\EstadoAT();
        new Model\MaquinaAT();
        new Model\PrioridadAT();
        new Model\TipoAT();
        new Model\CheckAT();
        new Model\ServicioCheckAT();
        new Model\ServicioAT();
        new Model\TrabajoAT();
        new Model\ServicioATLog();
        new PresupuestoCliente();
        new PedidoCliente();
        new AlbaranCliente();
        new FacturaCliente();

        $this->setupSettings();
        $this->createRoleForPlugin();
        $this->updateEmailNotifications();

        // migraciones de datos
        Migrations::runPluginMigration(new Migration\RebuildDuplicatedWorkMovements());
    }

    /**
     * Crea el rol «Servicios» y sus permisos sobre los controladores del plugin, en una transacción.
     */
    private function createRoleForPlugin(): void
    {
        new Role();
        new RoleAccess();

        $db = new DataBase();
        $db->beginTransaction();

        // creates the role if not exists
        $role = new Role();
        if (false === $role->load(self::ROLE_NAME)) {
            $role->codrole = $role->descripcion = self::ROLE_NAME;
            if (false === $role->save()) {
                // rollback and exit on fail
                $db->rollback();
                return;
            }
        }

        // checks the role permissions
        $nameControllers = [
            'EditCategoriaAT', 'EditMaquinaAT', 'EditServicioAT', 'EditServicioATLog', 'ListServicioAT', 'NewServicioAT'
        ];
        foreach ($nameControllers as $nameController) {
            $roleAccess = new RoleAccess();
            $where = [
                Where::eq('codrole', self::ROLE_NAME),
                Where::eq('pagename', $nameController)
            ];
            if ($roleAccess->loadWhere($where)) {
                // permission exists? Then skip
                continue;
            }

            // creates the permission if not exists
            $roleAccess->allowdelete = true;
            $roleAccess->allowupdate = true;
            $roleAccess->codrole = self::ROLE_NAME;
            $roleAccess->pagename = $nameController;
            $roleAccess->onlyownerdata = false;
            if (false === $roleAccess->save()) {
                // rollback and exit on fail
                $db->rollback();
                return;
            }
        }

        // without problems = Commit
        $db->commit();
    }

    /**
     * Pone a NULL el agente de servicios y trabajos cuando el agente ya no existe.
     */
    private function fixMissingAgents(): void
    {
        // si no existe la tabla, no hacemos nada
        $db = new DataBase();
        foreach (['serviciosat', 'serviciosat_trabajos'] as $table) {
            if (false === $db->tableExists($table)) {
                continue;
            }

            $sql = 'UPDATE ' . $table . ' SET codagente = NULL WHERE codagente IS NOT NULL AND codagente NOT IN (SELECT codagente FROM agentes);';
            $db->exec($sql);
        }
    }

    /**
     * Pone a NULL el cliente de los servicios cuando el cliente ya no existe.
     */
    private function fixMissingCustomers(): void
    {
        // si no existe la tabla, no hacemos nada
        $db = new DataBase();
        if (false === $db->tableExists('serviciosat')) {
            return;
        }

        $db = new DataBase();
        $sql = 'UPDATE serviciosat SET codcliente = NULL WHERE codcliente IS NOT NULL AND codcliente NOT IN (SELECT codcliente FROM clientes);';
        $db->exec($sql);
    }

    /**
     * Guarda los ajustes por defecto del plugin.
     */
    private function setupSettings(): void
    {
        $defaults = [
            'print_ticket_footer_text' => '',
            'print_pdf_footer_text' => '',
            'longnumero' => 6,
            'patron' => 'SER{ANYO}-{NUM}',
            'workstatus' => 1,
            'print_pdf_description' => 1,
            'print_pdf_material' => 1,
            'print_pdf_solution' => 1,
            'print_ticket_description' => 1,
            'print_ticket_material' => 1,
            'print_ticket_solution' => 1,
        ];

        foreach ($defaults as $key => $value) {
            Tools::settings('servicios', $key, $value);
        }
        Tools::settingsSave();
    }

    /**
     * Crea, desactivadas, las notificaciones de correo del plugin que aún no existan
     * y repara los textos guardados mal por versiones anteriores.
     */
    private function updateEmailNotifications(): void
    {
        // nombre de la notificación => clave de traducción de su asunto (el cuerpo es la misma clave con -body).
        // sendmail-ServicioAT lleva el nombre que busca SendMail del core, pero sus traducciones van en minúsculas
        $keys = [
            'new-service-assignee' => 'new-service-assignee',
            'new-service-agent' => 'new-service-agent',
            'new-service-customer' => 'new-service-customer',
            'new-service-status' => 'new-service-status',
            'new-service-user' => 'new-service-user',
            'new-start-service' => 'new-start-service',
            'sendmail-ServicioAT' => 'sendmail-service',
        ];
        foreach ($keys as $name => $transKey) {
            $notificationModel = new EmailNotification();
            if (false === $notificationModel->load($name)) {
                $notificationModel->name = $name;
                $notificationModel->body = Tools::trans($transKey . '-body');
                $notificationModel->subject = Tools::trans($transKey);
                $notificationModel->enabled = false;
                $notificationModel->save();
                continue;
            }

            $this->fixEmailNotification($notificationModel, $transKey);
        }
    }

    /**
     * Repara una notificación ya creada: las versiones anteriores guardaban como asunto y cuerpo
     * la clave sin traducir (sendmail-ServicioAT) y new-service-user usaba {cliente}, que no se sustituye.
     *
     * @param EmailNotification $notification notificación guardada.
     * @param string $transKey clave de traducción de su asunto.
     */
    private function fixEmailNotification(EmailNotification $notification, string $transKey): void
    {
        $changed = false;
        if ($notification->subject === $notification->name) {
            $notification->subject = Tools::trans($transKey);
            $changed = true;
        }

        if ($notification->body === $notification->name . '-body') {
            $notification->body = Tools::trans($transKey . '-body');
            $changed = true;
        }

        if (str_contains((string)$notification->body, '{cliente}')) {
            $notification->body = str_replace('{cliente}', '{customer}', $notification->body);
            $changed = true;
        }

        if ($changed) {
            $notification->save();
        }
    }
}
