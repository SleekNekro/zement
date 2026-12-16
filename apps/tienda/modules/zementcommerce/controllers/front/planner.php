<?php

/**
 * «Calcula tu proyecto» (/calculadora): el cliente describe sus zonas (dónde, cuántos m²,
 * soporte, acabado y protección) y obtiene el sistema de cada una y la lista de compra con
 * envases, agua de obra y partidas pendientes. Datos: ZementPlanner; cálculo e interfaz:
 * views/js/planner-calc.js y views/js/planner.js.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementPlanner.php';
require_once __DIR__ . '/../../ZementPlannerStrings.php';
require_once __DIR__ . '/../../ZementQuote.php';
require_once __DIR__ . '/../../ZementSupportPhoto.php';
require_once __DIR__ . '/../../ZementZoneReview.php';

class ZementCommercePlannerModuleFrontController extends ModuleFrontController
{
    public function setMedia(): void
    {
        parent::setMedia();

        $path = 'modules/' . $this->module->name . '/views/';
        $this->registerStylesheet('zementcommerce-planner', $path . 'css/planner.css', ['media' => 'all', 'priority' => 260]);
        $this->registerJavascript('zementcommerce-planner-calc', $path . 'js/planner-calc.js', ['position' => 'bottom', 'priority' => 220]);
        $this->registerJavascript('zementcommerce-planner', $path . 'js/planner.js', ['position' => 'bottom', 'priority' => 230]);
    }

    public function initContent(): void
    {
        parent::initContent();

        $strings = ZementPlannerStrings::forLanguage($this->context->language->iso_code);
        $config = (new ZementPlanner($this->context))->config();
        $config['strings'] = $strings + ZementQuoteStrings::forLanguage($this->context->language->iso_code);
        $config['quote'] = $this->quoteConfig();
        // Foto del soporte: solo con clave de API (o respuesta simulada en desarrollo).
        $config['photo'] = (new ZementSupportPhoto($this->context))->enabled() ? [
            'url' => $this->context->link->getModuleLink($this->module->name, 'supportphoto'),
            'maxSide' => ZementSupportPhoto::MAX_SIDE,
        ] : null;
        // Observaciones de cada zona: siempre se pueden escribir; Claude las revisa si hay clave.
        $config['review'] = (new ZementZoneReview($this->context))->enabled() ? [
            'url' => $this->context->link->getModuleLink($this->module->name, 'zonereview'),
        ] : null;
        $config['notesMax'] = ZementZoneReview::MAX_NOTES;
        $config['sheets'] = $this->context->link->getModuleLink($this->module->name, 'sheets');
        // «Guardar en tu cuenta»: lo ofrece el módulo del área de cliente si está activo.
        $account = Module::isEnabled('zementaccount') ? Module::getInstanceByName('zementaccount') : null;
        $config['account'] = $account !== false && $account !== null && method_exists($account, 'plannerConfig')
            ? $account->plannerConfig()
            : null;

        $this->context->smarty->assign([
            'zementPlannerStrings' => $strings,
            'zementPlannerJson' => json_encode(
                $config,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR
            ),
        ]);
        $this->setTemplate('module:' . $this->module->name . '/views/templates/front/planner.tpl');
    }

    /**
     * Creador de presupuestos: dirección, validez y, con sesión iniciada, los datos del cliente
     * para no tener que escribirlos.
     *
     * @return array<string, mixed>
     */
    private function quoteConfig(): array
    {
        $customer = $this->context->customer;
        $logged = $customer->isLogged();

        return [
            'url' => $this->context->link->getModuleLink($this->module->name, 'quote'),
            'validDays' => ZementQuote::VALID_DAYS,
            'customer' => $logged ? [
                'name' => trim($customer->firstname . ' ' . $customer->lastname),
                'email' => $customer->email,
                'company' => (string) $customer->company,
                'taxId' => (string) $customer->siret,
            ] : null,
        ];
    }

    public function getTemplateVarPage(): array
    {
        $page = parent::getTemplateVarPage();
        $strings = ZementPlannerStrings::forLanguage($this->context->language->iso_code);
        $page['meta']['title'] = $strings['title'];
        $page['meta']['description'] = $strings['lead'];
        $page['body_classes']['zm-planner-page'] = true;

        return $page;
    }

    protected function getBreadcrumbLinks(): array
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => ZementPlannerStrings::forLanguage($this->context->language->iso_code)['title'],
            'url' => $this->context->link->getModuleLink($this->module->name, 'planner'),
        ];

        return $breadcrumb;
    }
}
