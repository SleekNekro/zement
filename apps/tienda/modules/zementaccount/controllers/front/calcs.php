<?php

/**
 * Mi cuenta → Mis cálculos y presupuestos (/mi-cuenta/calculos).
 *
 * - GET: los cálculos guardados (abrir en la calculadora o borrar) y los presupuestos creados con
 *   la sesión iniciada (PDF).
 * - POST ajax=1 (desde la calculadora, JSON {name, project, token}): guarda un cálculo.
 * - POST delete=<id> (formulario de esta página): borra un cálculo del cliente.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../zementaccount.php';

class ZementAccountCalcsModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $auth = true;

    /** @var bool */
    public $guestAllowed = false;

    public function init(): void
    {
        // La calculadora guarda por AJAX: sin sesión responde JSON, no redirige a la página de acceso.
        if (Tools::getValue('ajax')) {
            $this->auth = false;
        }
        // Tras iniciar sesión, de vuelta aquí.
        $this->authRedirection = $this->context->link->getModuleLink('zementaccount', 'calcs');
        parent::init();
    }

    public function postProcess(): void
    {
        if (!Tools::isSubmit('ajax') && !Tools::isSubmit('delete')) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        if (Tools::getValue('ajax')) {
            $this->save();
        }

        $customerId = (int) $this->context->customer->id;
        if (Tools::getValue('token') === Tools::getToken(false)
            && ZementAccountCalc::delete($customerId, (int) Tools::getValue('delete'))) {
            $this->success[] = ZementAccountStrings::forLanguage($this->context->language->iso_code)['calcDeleted'];
        }
        $this->redirectWithNotifications($this->context->link->getModuleLink($this->module->name, 'calcs'));
    }

    public function initContent(): void
    {
        parent::initContent();

        $strings = ZementAccountStrings::forLanguage($this->context->language->iso_code);
        $customerId = (int) $this->context->customer->id;
        $plannerUrl = $this->context->link->getModuleLink('zementcommerce', 'planner');

        $calcs = array_map(fn (array $calc): array => [
            'id' => $calc['id'],
            'name' => $calc['name'] !== '' ? $calc['name'] : Tools::displayDate($calc['date_add'], true),
            'date' => Tools::displayDate($calc['date_add'], true),
            'zones' => sprintf($strings['calcZones'], $calc['zones']),
            'openUrl' => ZementAccountCalc::openUrl($plannerUrl, $calc['data']),
        ], ZementAccountCalc::forCustomer($customerId));

        $this->context->smarty->assign([
            'zementAccountStrings' => $strings,
            'zementCalcs' => $calcs,
            'zementQuotes' => $this->quotes($customerId, $strings),
            'zementPlannerUrl' => $plannerUrl,
            'zementCalcsUrl' => $this->context->link->getModuleLink($this->module->name, 'calcs'),
            'zementToken' => Tools::getToken(false),
        ]);
        $this->setTemplate('module:' . $this->module->name . '/views/templates/front/calcs.tpl');
    }

    public function getTemplateVarPage(): array
    {
        $page = parent::getTemplateVarPage();
        $page['meta']['title'] = ZementAccountStrings::forLanguage($this->context->language->iso_code)['calcsLink'];
        $page['meta']['robots'] = 'noindex';

        return $page;
    }

    public function getBreadcrumbLinks(): array
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = $this->addMyAccountToBreadcrumb();
        $breadcrumb['links'][] = [
            'title' => ZementAccountStrings::forLanguage($this->context->language->iso_code)['calcsLink'],
            'url' => $this->context->link->getModuleLink($this->module->name, 'calcs'),
        ];

        return $breadcrumb;
    }

    /** Guarda el cálculo que manda la calculadora y responde JSON. */
    private function save(): never
    {
        $customer = $this->context->customer;
        // Como objetos, para que {} siga siendo {} al guardarlo (la calculadora lo espera así).
        $body = json_decode((string) file_get_contents('php://input'), false);
        $body = $body instanceof stdClass ? $body : new stdClass();

        if (!$customer->isLogged() || $customer->isGuest()) {
            $this->json(401, ['error' => 'login']);
        }
        if (($body->token ?? '') !== Tools::getToken(false)) {
            $this->json(403, ['error' => 'token']);
        }

        $name = is_string($body->name ?? null) ? $body->name : '';
        $id = ZementAccountCalc::add((int) $customer->id, $name, $body->project ?? null);
        match (true) {
            $id === -1 => $this->json(409, ['error' => 'full']),
            $id === 0 => $this->json(422, ['error' => 'invalid']),
            default => $this->json(200, ['id' => $id]),
        };
    }

    /** @param array<string, mixed> $data */
    private function json(int $code, array $data): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data);
        exit;
    }

    /**
     * Presupuestos de «Calcula tu proyecto» creados con la sesión iniciada (zementcommerce).
     *
     * @param array<string, string> $strings
     *
     * @return list<array<string, string>>
     */
    private function quotes(int $customerId, array $strings): array
    {
        $file = _PS_MODULE_DIR_ . 'zementcommerce/ZementQuote.php';
        if (!Module::isEnabled('zementcommerce') || !is_file($file)) {
            return [];
        }
        require_once $file;
        ZementQuote::ensureTable();

        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . ZementQuote::TABLE . '`
            WHERE id_customer = ' . $customerId . ' ORDER BY date_add DESC LIMIT 50'
        ) ?: [];
        $quote = new ZementQuote($this->context);

        return array_map(fn (array $row): array => [
            'reference' => (string) $row['reference'],
            'date' => Tools::displayDate($row['date_add']),
            'total' => Tools::getContextLocale($this->context)->formatPrice(
                (float) $row['total_tax_incl'],
                (new Currency((int) $row['id_currency']))->iso_code ?: $this->context->currency->iso_code
            ),
            'valid' => sprintf($strings['quoteValid'], Tools::displayDate($row['valid_until'])),
            'isExpired' => $row['valid_until'] < date('Y-m-d') ? '1' : '',
            'pdfUrl' => $quote->link($row),
        ], $rows);
    }
}
