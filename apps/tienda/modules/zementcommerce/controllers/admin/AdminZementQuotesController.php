<?php

/**
 * Pedidos → Presupuestos: los presupuestos creados con «Calcula tu proyecto» (ZementQuote), los
 * más recientes primero. «Ver» abre el PDF. La pestaña la crea setup-commerce.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../ZementQuote.php';

class AdminZementQuotesController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = ZementQuote::TABLE;
        $this->identifier = 'id_zement_quote';
        $this->className = '';
        $this->lang = false;
        $this->list_no_link = false;
        $this->_defaultOrderBy = 'date_add';
        $this->_defaultOrderWay = 'DESC';
        $this->allow_export = true;

        parent::__construct();

        ZementQuote::ensureTable();
        $this->_select = 'IF(a.mode = \'pro\', \'Profesional\', \'Zement\') AS mode_label';
        $this->fields_list = [
            'reference' => ['title' => 'Número', 'filter_key' => 'a!reference'],
            'date_add' => ['title' => 'Fecha', 'type' => 'datetime', 'filter_key' => 'a!date_add'],
            'mode_label' => ['title' => 'Tipo', 'search' => false],
            'name' => ['title' => 'Nombre o empresa'],
            'email' => ['title' => 'Correo'],
            'total_tax_excl' => ['title' => 'Base', 'type' => 'price', 'align' => 'text-right', 'search' => false],
            'total_tax_incl' => ['title' => 'Total', 'type' => 'price', 'align' => 'text-right', 'search' => false],
            'emailed' => ['title' => 'Enviado', 'type' => 'bool', 'align' => 'center'],
            'valid_until' => ['title' => 'Válido hasta', 'type' => 'date'],
        ];
        $this->addRowAction('view');
    }

    public function initToolbar(): void
    {
        parent::initToolbar();
        unset($this->toolbar_btn['new']);
    }

    /** «Ver»: el PDF del presupuesto, en su idioma. */
    public function renderView(): string
    {
        $token = (string) Db::getInstance()->getValue(
            'SELECT token FROM `' . _DB_PREFIX_ . ZementQuote::TABLE . '` WHERE id_zement_quote = ' . (int) Tools::getValue('id_zement_quote')
        );
        $quote = (new ZementQuote($this->context))->find($token);
        if ($quote === null) {
            return '';
        }

        Tools::redirect((new ZementQuote($this->context))->link($quote));

        return '';
    }
}
