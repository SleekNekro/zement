<?php

/**
 * Herramientas de venta de Zement en la tienda (fase 1 del plan comercial):
 *
 * - Tarjeta «escaparate» en los listados: para qué sirve (una línea), precio «desde», envases
 *   que se eligen en la propia tarjeta y botón de compra (el dato técnico, en la vista Tabla).
 * - Sellos de norma (EN 13813, EN 13501-1) junto al resumen del producto (P8).
 * - «Completa tu sistema»: los productos del sistema en orden de aplicación (P1).
 * - Asesor «¿Qué va a hacer?» en la portada (P10) y enlace «Profesionales» en la barra (P14).
 * - Enlaces estables /z/p/<clave> y /z/c/<familia> para la web de marca (P19).
 * - Fase 2: barra de confianza con datos reales en ficha, carrito y pedido, y aviso de envío
 *   gratuito en el carrito. Datos: ZEMENT_COMPANY (apps/tienda/config/company.php).
 * - Presupuesto: mientras un producto no se vende, «Solicitar presupuesto» abre el formulario
 *   de contacto con el producto y el formato ya escritos.
 * - Productos sin foto: placa de marca con el nombre y el envase en lugar de la imagen vacía.
 * - Listados de familia: filtros rápidos por capa y tipo, y vista en tabla para comparar.
 * - Subfamilias como filtro de su familia (?sub=<clave>, ZementSubfamilies): las URL antiguas de
 *   subfamilia redirigen (301), y migas de pan, «Volver a…» y enlaces estables llevan al filtro.
 * - Descuentos: un solo descuento por línea, el mayor entre la tarifa y el cupón
 *   (ZementBestDiscount).
 * - Fase 3: aviso de cookies (packages/consent, copiado en views/consent con pnpm consent:sync).
 *   Google Analytics 4 (ZEMENT_GA4_ID) solo se carga si el visitante acepta la analítica.
 *
 * Datos: data/commerce.json, generado con apps/tienda/catalog/scripts/build_commerce.py desde
 * las fichas técnicas y apps/tienda/catalog/commerce.json. Los productos se reconocen por su
 * URL amigable en español (= clave del catálogo), que no cambia entre instalaciones.
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/ZementCommerceStrings.php';
require_once __DIR__ . '/ZementBestDiscount.php';
require_once __DIR__ . '/ZementSubfamilies.php';
require_once __DIR__ . '/ZementSupportPhoto.php';
require_once __DIR__ . '/ZementZoneReview.php';
require_once __DIR__ . '/ZementAssistant.php';
require_once __DIR__ . '/ZementAssistantBubble.php';

class ZementCommerce extends Module
{
    public const HOOKS = [
        'displayProductListReviews',
        'displayZementProductBadges',
        'displayZementProductTools',
        'displayZementHomeProjects',
        'displayNav1',
        'actionFrontControllerSetMedia',
        'moduleRoutes',
        'displayReassurance',
        'displayShoppingCart',
        'displayAfterBodyOpeningTag',
        'displayBeforeBodyClosingTag',
        'displayZementQuote',
        'displayZementNoPhoto',
        'displayZementListingTools',
        'displayZementCardBuy',
        'displayProductActions',
        'displayZementPallet',
        'displayCartExtraProductInfo',
        'displayZementCartSwap',
        'displayZementSheetShare',
        'actionFrontControllerInitBefore',
        'actionFrontControllerSetVariables',
        'actionApplyCartRule',
        'actionGetCartRuleContextualValue',
    ];

    /** Sube al añadir finalidades nuevas al aviso de cookies: se vuelve a pedir el consentimiento. */
    private const CONSENT_VERSION = 1;

    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    /** @var array<int, string>|null id_product => clave */
    private static ?array $productKeys = null;

    /** @var array<string, mixed>|false|null filtro de subfamilia de la página (false: no hay) */
    private array|false|null $subfamilyFilter = null;

    public function __construct()
    {
        $this->name = 'zementcommerce';
        $this->tab = 'front_office_features';
        $this->version = '0.6.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Zement · Venta';
        $this->description = 'Sistema completo, datos de ficha en los listados, asesor de proyecto y enlaces estables.';
    }

    public function install(): bool
    {
        return parent::install() && $this->registerHook(self::HOOKS);
    }

    /**
     * Configurar (Módulos › Zement · Venta): la clave de la API de Claude para «Sube una foto del
     * soporte» en la calculadora y para el asistente (ZementAssistant). Vacía, la calculadora no
     * ofrece la foto y el asistente no contesta. En modo desarrollo, también las respuestas
     * simuladas para probar sin clave. Debajo, el canal de WhatsApp del asistente (ZementWhatsApp).
     */
    public function getContent(): string
    {
        require_once __DIR__ . '/ZementWhatsApp.php';
        $output = $this->saveWhatsApp();
        if (Tools::isSubmit('submitZementPhoto')) {
            $key = trim((string) Tools::getValue(ZementSupportPhoto::KEY_SETTING));
            if ($key !== '' || Tools::getValue('clearKey')) {
                Configuration::updateValue(ZementSupportPhoto::KEY_SETTING, $key);
            }
            if (_PS_MODE_DEV_) {
                $mock = (string) Tools::getValue(ZementSupportPhoto::MOCK_SETTING);
                Configuration::updateValue(ZementSupportPhoto::MOCK_SETTING, in_array($mock, ZementSupportPhoto::MOCKS, true) ? $mock : '');
                Configuration::updateValue(ZementAssistant::MOCK_SETTING, Tools::getValue(ZementAssistant::MOCK_SETTING) ? '1' : '');
                $reviewMock = (string) Tools::getValue(ZementZoneReview::MOCK_SETTING);
                Configuration::updateValue(ZementZoneReview::MOCK_SETTING, in_array($reviewMock, ZementZoneReview::MOCKS, true) ? $reviewMock : '');
            }
            $output .= $this->displayConfirmation($this->trans('Settings updated', [], 'Admin.Notifications.Success'));
        }

        $hasKey = trim((string) Configuration::get(ZementSupportPhoto::KEY_SETTING)) !== '';
        $vendor = is_file(__DIR__ . '/vendor/autoload.php');
        $inputs = [
            [
                'type' => 'password',
                'name' => ZementSupportPhoto::KEY_SETTING,
                'label' => 'Clave de la API de Claude',
                'desc' => ($hasKey ? 'Hay una clave guardada. Escribe otra para cambiarla.' : 'Sin clave, la calculadora no ofrece subir una foto del soporte y el asistente no contesta.')
                    . ($vendor ? '' : ' Falta el SDK: ejecuta composer install en la carpeta del módulo.'),
            ],
            [
                'type' => 'switch',
                'name' => 'clearKey',
                'label' => 'Borrar la clave guardada',
                'is_bool' => true,
                'values' => [['id' => 'clearKey_on', 'value' => 1, 'label' => 'Sí'], ['id' => 'clearKey_off', 'value' => 0, 'label' => 'No']],
            ],
        ];
        if (_PS_MODE_DEV_) {
            $inputs[] = [
                'type' => 'select',
                'name' => ZementSupportPhoto::MOCK_SETTING,
                'label' => 'Respuesta simulada (desarrollo)',
                'desc' => 'Para probar sin clave: la foto no se manda a la API.',
                'options' => [
                    'query' => array_map(static fn (string $mock): array => ['id' => $mock, 'name' => $mock], ['', ...ZementSupportPhoto::MOCKS]),
                    'id' => 'id',
                    'name' => 'name',
                ],
            ];
            $inputs[] = [
                'type' => 'select',
                'name' => ZementZoneReview::MOCK_SETTING,
                'label' => 'Observaciones simuladas (desarrollo)',
                'desc' => 'Para probar la revisión de observaciones de la calculadora sin clave: no llama a la API.',
                'options' => [
                    'query' => array_map(static fn (string $mock): array => ['id' => $mock, 'name' => $mock], ['', ...ZementZoneReview::MOCKS]),
                    'id' => 'id',
                    'name' => 'name',
                ],
            ];
            $inputs[] = [
                'type' => 'switch',
                'name' => ZementAssistant::MOCK_SETTING,
                'label' => 'Asistente simulado (desarrollo)',
                'desc' => 'Para probar el chat sin clave en ' . $this->context->link->getModuleLink($this->name, 'assistant') . ': no llama a la API.',
                'is_bool' => true,
                'values' => [['id' => 'assistantMock_on', 'value' => 1, 'label' => 'Sí'], ['id' => 'assistantMock_off', 'value' => 0, 'label' => 'No']],
            ];
        }

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitZementPhoto';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->fields_value = [
            ZementSupportPhoto::KEY_SETTING => '',
            'clearKey' => 0,
            ZementSupportPhoto::MOCK_SETTING => (string) Configuration::get(ZementSupportPhoto::MOCK_SETTING),
            ZementAssistant::MOCK_SETTING => (int) (Configuration::get(ZementAssistant::MOCK_SETTING) === '1'),
            ZementZoneReview::MOCK_SETTING => (string) Configuration::get(ZementZoneReview::MOCK_SETTING),
        ];

        return $output . $helper->generateForm([[
            'form' => [
                'legend' => ['title' => 'Claude: foto del soporte, observaciones y asistente'],
                'input' => $inputs,
                'submit' => ['title' => $this->trans('Save', [], 'Admin.Actions')],
            ],
        ]]) . $this->whatsAppForm();
    }

    /** Guarda los datos de WhatsApp. El token y el secreto solo cambian si se escribe otro. */
    private function saveWhatsApp(): string
    {
        if (!Tools::isSubmit('submitZementWhatsApp')) {
            return '';
        }
        Configuration::updateValue(ZementWhatsApp::ENABLED, Tools::getValue(ZementWhatsApp::ENABLED) ? '1' : '');
        foreach ([ZementWhatsApp::PHONE_ID, ZementWhatsApp::VERIFY_TOKEN] as $key) {
            Configuration::updateValue($key, trim((string) Tools::getValue($key)));
        }
        foreach ([ZementWhatsApp::TOKEN, ZementWhatsApp::APP_SECRET] as $key) {
            $value = trim((string) Tools::getValue($key));
            if ($value !== '') {
                Configuration::updateValue($key, $value);
            }
        }
        if (_PS_MODE_DEV_) {
            Configuration::updateValue(ZementWhatsApp::GRAPH_URL, trim((string) Tools::getValue(ZementWhatsApp::GRAPH_URL)));
        }
        ZementWhatsApp::ensureTable();

        return $this->displayConfirmation($this->trans('Settings updated', [], 'Admin.Notifications.Success'));
    }

    private function whatsAppForm(): string
    {
        $saved = static fn (string $key): bool => trim((string) Configuration::get($key)) !== '';
        $verify = trim((string) Configuration::get(ZementWhatsApp::VERIFY_TOKEN));
        $switch = static fn (string $name): array => [['id' => $name . '_on', 'value' => 1, 'label' => 'Sí'], ['id' => $name . '_off', 'value' => 0, 'label' => 'No']];
        $inputs = [
            [
                'type' => 'switch',
                'name' => ZementWhatsApp::ENABLED,
                'label' => 'Contestar por WhatsApp',
                'desc' => 'Con todos los datos de abajo, el asistente contesta los mensajes que lleguen al número. Necesita también la clave de Claude.',
                'is_bool' => true,
                'values' => $switch('waEnabled'),
            ],
            [
                'type' => 'text',
                'name' => ZementWhatsApp::PHONE_ID,
                'label' => 'ID del número de teléfono',
                'desc' => 'Meta for Developers › tu app › WhatsApp › Configuración de la API («Phone number ID»; no es el número).',
            ],
            [
                'type' => 'password',
                'name' => ZementWhatsApp::TOKEN,
                'label' => 'Token de acceso',
                'desc' => ($saved(ZementWhatsApp::TOKEN) ? 'Hay uno guardado. Escribe otro para cambiarlo. ' : '')
                    . 'El permanente de un usuario del sistema (Meta Business › Usuarios del sistema), con whatsapp_business_messaging.',
            ],
            [
                'type' => 'password',
                'name' => ZementWhatsApp::APP_SECRET,
                'label' => 'Clave secreta de la app',
                'desc' => ($saved(ZementWhatsApp::APP_SECRET) ? 'Hay una guardada. Escribe otra para cambiarla. ' : '')
                    . 'Meta for Developers › tu app › Configuración de la app › Básica. Sirve para comprobar que los mensajes vienen de Meta.',
            ],
            [
                'type' => 'text',
                'name' => ZementWhatsApp::VERIFY_TOKEN,
                'label' => 'Token de verificación',
                'desc' => 'Inventado por ti; se escribe igual en Meta al dar de alta el webhook. URL del webhook: '
                    . $this->context->link->getModuleLink($this->name, 'whatsapp'),
            ],
        ];
        if (_PS_MODE_DEV_) {
            $inputs[] = [
                'type' => 'text',
                'name' => ZementWhatsApp::GRAPH_URL,
                'label' => 'API de Meta simulada (desarrollo)',
                'desc' => 'Vacío = la de Meta. Para probar sin enviar mensajes de verdad.',
            ];
        }

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name . '-whatsapp';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitZementWhatsApp';
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->fields_value = [
            ZementWhatsApp::ENABLED => (int) (bool) Configuration::get(ZementWhatsApp::ENABLED),
            ZementWhatsApp::PHONE_ID => (string) Configuration::get(ZementWhatsApp::PHONE_ID),
            ZementWhatsApp::TOKEN => '',
            ZementWhatsApp::APP_SECRET => '',
            ZementWhatsApp::VERIFY_TOKEN => $verify !== '' ? $verify : bin2hex(random_bytes(16)),
            ZementWhatsApp::GRAPH_URL => (string) Configuration::get(ZementWhatsApp::GRAPH_URL),
        ];

        return $helper->generateForm([[
            'form' => [
                'legend' => ['title' => 'WhatsApp: asistente'],
                'input' => $inputs,
                'submit' => ['title' => $this->trans('Save', [], 'Admin.Actions')],
            ],
        ]]);
    }

    /** Gancho que ya no pinta nada: el palé se pide aparte (displayZementPallet). */
    public function hookDisplayProductActions(array $params): string
    {
        return '';
    }

    /**
     * Ficha: «Desde 36 uds. (un palé), nuestro equipo comercial te envía el precio» con el enlace
     * para pedirlo, si el envase elegido tiene unidades por palé (commerce.json → pallets). El
     * precio de palé no se publica (decisión del 15/12/2026). Va en el bloque de descuentos, que
     * PrestaShop vuelve a pintar al cambiar de envase.
     */
    public function hookDisplayZementPallet(array $params): string
    {
        $product = $params['product'] ?? null;
        if (!$product || empty($product['show_price'])) {
            return '';
        }
        $productId = (int) $product['id_product'];
        $units = $this->palletUnits($productId, (int) ($product['id_product_attribute'] ?? 0));
        if ($units === 0) {
            return '';
        }
        $strings = ZementCommerceStrings::forLanguage($this->context->language->iso_code);

        $this->context->smarty->assign([
            'zementPallet' => [
                'text' => sprintf($strings['palletAsk'], $units),
                'url' => $this->palletRequestUrl($productId, (string) $product['name'], array_column($product['attributes'] ?? [], 'name'), null),
            ],
            'zementStrings' => $strings,
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/pallet.tpl');
    }

    /**
     * Unidades por palé del envase de una combinación (0 si no tiene): las del formato principal,
     * y solo si la combinación es de ese formato.
     */
    private function palletUnits(int $productId, int $attributeId): int
    {
        $key = $this->keyOf($productId);
        $pallet = $key === null ? null : ($this->data()['pallets'][$key] ?? null);
        if ($pallet === null) {
            return 0;
        }
        $formatGroup = (int) ((json_decode((string) Configuration::get('ZEMENT_ATTRIBUTE_GROUPS'), true) ?: [])['format'] ?? 0);
        if ($attributeId && $formatGroup) {
            $format = Db::getInstance()->getValue('SELECT al.name FROM `' . _DB_PREFIX_ . 'product_attribute_combination` pac
                INNER JOIN `' . _DB_PREFIX_ . 'attribute` a ON a.id_attribute = pac.id_attribute AND a.id_attribute_group = ' . $formatGroup . '
                INNER JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute AND al.id_lang = ' . (int) Language::getIdByIso('es') . '
                WHERE pac.id_product_attribute = ' . $attributeId);
            if ($format !== false && $format !== $pallet['format']) {
                return 0;
            }
        }

        return (int) $pallet['units'];
    }

    /**
     * Formulario de contacto con la petición de precio de palé escrita (producto, envase, cantidad
     * si se sabe y línea de entrega). En una sola línea: la redirección canónica de PrestaShop no
     * admite saltos de línea en la URL; el formulario los vuelve a poner (contactform.tpl).
     *
     * @param list<string> $attributes
     */
    private function palletRequestUrl(int $productId, string $name, array $attributes, ?int $quantity): string
    {
        $strings = ZementCommerceStrings::forLanguage($this->context->language->iso_code);
        $lines = [$strings['palletRequest'], $strings['quoteProduct'] . ': ' . $name];
        if ($attributes !== []) {
            $lines[] = $strings['quoteFormat'] . ': ' . implode(' · ', $attributes);
        }
        if ($quantity !== null) {
            $lines[] = $strings['quoteQuantity'] . ': ' . $quantity;
        }
        $lines[] = $strings['quoteDelivery'] . ': ';

        return $this->context->link->getPageLink('contact') . '?id_product=' . $productId
            . '&message=' . rawurlencode(implode(' | ', $lines));
    }

    /**
     * Sin páginas de familia: las de familia y subfamilia (también las direcciones antiguas)
     * llevan (301) a la portada con la familia filtrada en el catálogo.
     */
    public function hookActionFrontControllerInitBefore(array $params): void
    {
        $controller = $params['controller'] ?? null;
        if (!$controller instanceof CategoryController || Tools::getValue('ajax')) {
            return;
        }
        // El idioma aún no está en el contexto: el de la URL (lo deja el Dispatcher en id_lang).
        $idLang = (int) Tools::getValue('id_lang') ?: null;
        $url = ZementSubfamilies::homeUrl($this->context->link, (int) Tools::getValue('id_category'), $idLang);
        if ($url !== null) {
            Tools::redirect($url, __PS_BASE_URI__, null, ['HTTP/1.1 301 Moved Permanently']);
        }
    }

    /**
     * Sin páginas de familia, en todas las páginas: las migas de pan (ficha de producto) de una
     * familia o subfamilia llevan a la portada con la familia filtrada, y las plantillas reciben
     * esa dirección por id de categoría (`homeUrls`, para «Volver a productos»), y el nombre de
     * la familia (`familyNames`, sobre el nombre del producto en la ficha). También si el cliente
     * es profesional (`isPro`): sin «Ofertas especiales» ni sellos de descuento, que serían su tarifa.
     *
     * @return array<string, mixed> en las plantillas, $modules.zementcommerce
     */
    public function hookActionFrontControllerSetVariables(array $params): array
    {
        $link = $this->context->link;
        $links = [];
        $urls = [];
        $families = [];
        $keys = json_decode((string) Configuration::get('ZEMENT_CATEGORIES'), true) ?: [];
        foreach (array_map('intval', $keys) as $id) {
            $home = ZementSubfamilies::homeUrl($link, $id);
            if ($home !== null) {
                $urls[$id] = $home;
                $links[$link->getCategoryLink($id)] = $home;
                $families[$id] = ZementSubfamilies::familyOf($id);
            }
        }
        // Nombre de la familia por id de categoría (también de sus subfamilias), para las
        // tarjetas y la ficha («Microcemento» sobre el nombre del producto).
        $names = $families === [] ? [] : array_column(Db::getInstance()->executeS(
            'SELECT id_category, name FROM `' . _DB_PREFIX_ . 'category_lang`
            WHERE id_lang = ' . (int) $this->context->language->id . '
                AND id_shop = ' . (int) $this->context->shop->id . '
                AND id_category IN (' . implode(',', array_unique($families)) . ')'
        ) ?: [], 'name', 'id_category');
        $familyNames = array_filter(array_map(fn (int $family): ?string => $names[$family] ?? null, $families));

        if (isset($params['templateVars']['breadcrumb']['links'])) {
            foreach ($params['templateVars']['breadcrumb']['links'] as &$crumb) {
                $crumb['url'] = $links[$crumb['url']] ?? $crumb['url'];
            }
            unset($crumb);
        }

        $filter = $this->subfamilyFilter();
        if ($filter !== null && $filter['activeName'] !== null) {
            $params['templateVars']['page']['meta']['title'] = $filter['familyName'] . ' · ' . $filter['activeName'];
        }

        // Grupo de atributos «Formato» (import-catalog.php): la ficha lo rotula «Envase».
        $formatGroup = (int) ((json_decode((string) Configuration::get('ZEMENT_ATTRIBUTE_GROUPS'), true) ?: [])['format'] ?? 0);

        return ['homeUrls' => $urls, 'familyNames' => $familyNames, 'subfamilyFilter' => $filter, 'formatGroup' => $formatGroup, 'isPro' => $this->isProCustomer()];
    }

    /**
     * Carrito: en una línea que llega a un palé (commerce.json → pallets), «Con 36 uds. ya es un
     * palé» y el enlace para pedir su precio a los comerciales. Se puede seguir comprando así.
     */
    public function hookDisplayCartExtraProductInfo(array $params): string
    {
        $line = $params['product'] ?? null;
        if (!$line) {
            return '';
        }
        $productId = (int) $line['id_product'];
        $units = $this->palletUnits($productId, (int) ($line['id_product_attribute'] ?? 0));
        $quantity = (int) ($line['quantity'] ?? $line['cart_quantity'] ?? 0);
        if ($units < 2 || $quantity < $units) {
            return '';
        }

        $strings = ZementCommerceStrings::forLanguage($this->context->language->iso_code);
        $attributes = array_values(array_filter(array_map('strval', $line['attributes'] ?? [])));
        $url = $this->palletRequestUrl($productId, (string) $line['name'], $attributes, $quantity);

        return '<p class="zm-line__pallet zm-line__pallet--on">'
            . htmlspecialchars(sprintf($strings['cartPalletAsk'], $units), ENT_QUOTES) . ' '
            . '<a class="zm-line__pallet-link" href="' . htmlspecialchars($url, ENT_QUOTES) . '">'
            . htmlspecialchars($strings['palletAskLink'], ENT_QUOTES) . '</a></p>';
    }

    /**
     * Carrito (lateral y página): en cada línea de un producto con varias combinaciones, un
     * desplegable para cambiar de envase o de color sin quitarla y volver a añadirla. Cada opción
     * es una combinación («Cubo de 20 kg · Gold», en el orden de la ficha); el precio por unidad ya
     * sale en la línea.
     * El cambio lo hace views/js/cart-swap.js: añade la nueva con la misma cantidad y quita la
     * vieja. Sin JavaScript no se ofrece (el tema enseña el envase y el color como texto).
     */
    public function hookDisplayZementCartSwap(array $params): string
    {
        $line = $params['product'] ?? null;
        if (!$line || !empty($line['is_gift']) || (int) ($line['id_customization'] ?? 0) > 0) {
            return '';
        }
        $productId = (int) $line['id_product'];
        $current = (int) ($line['id_product_attribute'] ?? 0);
        if ($current === 0) {
            return '';
        }

        $idLang = (int) $this->context->language->id;
        $rows = Db::getInstance()->executeS(
            'SELECT pa.id_product_attribute, agl.name AS group_name, al.name
            FROM `' . _DB_PREFIX_ . 'product_attribute` pa
            JOIN `' . _DB_PREFIX_ . 'product_attribute_shop` pas ON pas.id_product_attribute = pa.id_product_attribute
                AND pas.id_shop = ' . (int) $this->context->shop->id . '
            JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pac ON pac.id_product_attribute = pa.id_product_attribute
            JOIN `' . _DB_PREFIX_ . 'attribute` a ON a.id_attribute = pac.id_attribute
            JOIN `' . _DB_PREFIX_ . 'attribute_group` ag ON ag.id_attribute_group = a.id_attribute_group
            JOIN `' . _DB_PREFIX_ . 'attribute_group_lang` agl ON agl.id_attribute_group = ag.id_attribute_group
                AND agl.id_lang = ' . $idLang . '
            JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute
                AND al.id_lang = ' . $idLang . '
            WHERE pa.id_product = ' . $productId . '
            ORDER BY ag.position, a.position, pa.id_product_attribute'
        ) ?: [];

        // Combinaciones en el orden de la ficha: la del primer grupo manda (envase y luego color).
        $combinations = [];
        $groups = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_product_attribute'];
            $combinations[$id][] = (string) $row['name'];
            $groups[(string) $row['group_name']] = true;
        }
        if (count($combinations) < 2 || !isset($combinations[$current])) {
            return '';
        }

        $options = [];
        foreach ($combinations as $id => $names) {
            $options[] = ['id' => $id, 'label' => implode(' · ', $names)];
        }

        $this->context->smarty->assign('zementCartSwap', [
            'productId' => $productId,
            'current' => $current,
            'quantity' => (int) $line['quantity'],
            'label' => implode(' · ', array_keys($groups)),
            'name' => (string) $line['name'],
            'options' => $options,
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/cart-swap.tpl');
    }

    /** Cupones de porcentaje: completan la línea hasta su porcentaje, sin sumarse a la tarifa. */
    public function hookActionApplyCartRule(array $params): void
    {
        ZementBestDiscount::apply($params);
    }

    /** Importe del cupón que se muestra: el mismo cálculo que en el carrito. */
    public function hookActionGetCartRuleContextualValue(array $params): void
    {
        ZementBestDiscount::contextualValue($params);
    }

    /**
     * Enlaces estables: /z/p/<clave-de-producto> y /z/c/<clave-de-familia>. «Calcula tu
     * proyecto» en /calculadora (controlador planner).
     */
    public function hookModuleRoutes(): array
    {
        return [
            'module-zementcommerce-planner' => [
                'controller' => 'planner',
                'rule' => 'calculadora',
                'keywords' => [],
                'params' => ['fc' => 'module', 'module' => $this->name],
            ],
            'module-zementcommerce-quote' => [
                'controller' => 'quote',
                'rule' => 'presupuesto',
                'keywords' => [],
                'params' => ['fc' => 'module', 'module' => $this->name],
            ],
            'module-zementcommerce-go' => [
                'controller' => 'go',
                'rule' => 'z/{kind}/{key}',
                'keywords' => [
                    'kind' => ['regexp' => '[pc]', 'param' => 'kind'],
                    'key' => ['regexp' => '[a-z0-9-]+', 'param' => 'key'],
                ],
                'params' => ['fc' => 'module', 'module' => $this->name],
            ],
        ];
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        $this->fingerprintAssets();

        $this->context->controller->registerStylesheet(
            'zementcommerce-consent',
            'modules/' . $this->name . '/views/consent/consent.css',
            ['media' => 'all', 'priority' => 250]
        );
        $this->context->controller->registerJavascript(
            'zementcommerce-consent',
            'modules/' . $this->name . '/views/consent/consent.js',
            ['position' => 'bottom', 'priority' => 10]
        );

        // Tarjetas de producto (portada, familias, búsqueda, relacionados): elegir envase y
        // ventana de cantidad al añadir.
        $this->context->controller->registerJavascript(
            'zementcommerce-card',
            'modules/' . $this->name . '/views/js/card.js',
            ['position' => 'bottom', 'priority' => 200]
        );
        $this->context->controller->registerJavascript(
            'zementcommerce-card-dialog',
            'modules/' . $this->name . '/views/js/card-dialog.js',
            ['position' => 'bottom', 'priority' => 200]
        );

        // Carrito (lateral en todas las páginas y página del carrito): cambiar envase o color.
        $this->context->controller->registerJavascript(
            'zementcommerce-cart-swap',
            'modules/' . $this->name . '/views/js/cart-swap.js',
            ['position' => 'bottom', 'priority' => 200]
        );

        // Burbuja del asistente: solo el botón; el chat se carga al abrirla (ZementAssistantBubble).
        if ((new ZementAssistantBubble($this->context, $this))->visible()) {
            $this->context->controller->registerStylesheet(
                'zementcommerce-assistant-bubble',
                'modules/' . $this->name . '/views/css/assistant-bubble.css',
                ['media' => 'all', 'priority' => 260]
            );
            $this->context->controller->registerJavascript(
                'zementcommerce-assistant-bubble',
                'modules/' . $this->name . '/views/js/assistant-bubble.js',
                ['position' => 'bottom', 'priority' => 240]
            );
        }

        if ($this->context->controller->php_self === 'category') {
            $this->context->controller->registerJavascript(
                'zementcommerce-listing',
                'modules/' . $this->name . '/views/js/listing.js',
                ['position' => 'bottom', 'priority' => 200]
            );
        }

        if ($this->context->controller->php_self === 'product') {
            $this->context->controller->registerJavascript(
                'zementcommerce-quote',
                'modules/' . $this->name . '/views/js/quote.js',
                ['position' => 'bottom', 'priority' => 200]
            );
            $this->context->controller->registerJavascript(
                'zementcommerce-product-bar',
                'modules/' . $this->name . '/views/js/product-bar.js',
                ['position' => 'bottom', 'priority' => 210]
            );
            $this->context->controller->registerStylesheet(
                'zementcommerce-sheet-share',
                'modules/' . $this->name . '/views/css/sheet-share.css',
                ['media' => 'all', 'priority' => 210]
            );
            $this->context->controller->registerJavascript(
                'zementcommerce-sheet-share',
                'modules/' . $this->name . '/views/js/sheet-share.js',
                ['position' => 'bottom', 'priority' => 210]
            );
        }
    }

    /** Miniatura: para qué sirve el producto, en una línea (sale en el hueco de las reseñas). */
    public function hookDisplayProductListReviews(array $params): string
    {
        $info = $this->productInfo($this->productId($params));

        if ($info === null || empty($info['pitch'])) {
            return '';
        }

        $this->context->smarty->assign(['zementInfo' => $info]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/miniature.tpl');
    }

    public function hookDisplayZementProductBadges(array $params): string
    {
        $info = $this->productInfo($this->productId($params));

        if ($info === null || !$info['norms']) {
            return '';
        }

        // Solo en la ficha (con su valor); las tarjetas no las llevan sobre la foto.
        $this->context->smarty->assign(['zementNorms' => $info['norms']]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/badges.tpl');
    }

    /** Ficha: «Completa tu sistema». */
    public function hookDisplayZementProductTools(array $params): string
    {
        $productId = $this->productId($params);
        $key = $this->keyOf($productId);

        if ($key === null) {
            return '';
        }

        $system = $this->systemFor($key);

        if ($system === null) {
            return '';
        }

        $this->context->smarty->assign([
            'zementStrings' => ZementCommerceStrings::forLanguage($this->context->language->iso_code),
            'zementSystem' => $system,
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/tools.tpl');
    }

    /** Portada: asesor «¿Qué va a hacer?», un acceso por proyecto a su familia. */
    public function hookDisplayZementHomeProjects(): string
    {
        $iso = $this->context->language->iso_code;
        $link = $this->context->link;
        $projects = [];

        foreach ($this->data()['projects'] as $project) {
            // Un proyecto con sistema lleva a su ficha principal («Complete su sistema»); el resto, a su familia.
            $target = $project['target'];
            $url = isset($target['product'])
                ? $this->stableUrl('p', $target['product'])
                : $this->stableUrl('c', $target['category'] ?? '');
            if ($url === null) {
                continue;
            }
            $projects[] = [
                'label' => $project['label'][$iso] ?? $project['label']['en'],
                'url' => $url,
                'image' => $this->projectPhoto($project['key'])
                    ?? ($project['image'] ? $this->coverUrl($this->idOf($project['image']), null) : null),
            ];
        }

        $this->context->smarty->assign([
            'zementProjects' => $projects,
            'zementStrings' => ZementCommerceStrings::forLanguage($iso),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/projects.tpl');
    }

    /**
     * Barra superior: «Volver a la web» (portada de la web) y «Profesionales» (sección de
     * profesionales de la web), en el idioma de la tienda. En móvil pasan al menú lateral.
     */
    public function hookDisplayNav1(): string
    {
        $idLang = (int) $this->context->language->id;
        $webUrl = (string) Configuration::get('ZEMENT_WEB_HOME_URL', $idLang);
        $professionalsUrl = (string) Configuration::get('ZEMENT_PROFESSIONALS_URL', $idLang);

        if ($webUrl === '' && $professionalsUrl === '') {
            return '';
        }

        require_once __DIR__ . '/ZementPlannerStrings.php';
        $this->context->smarty->assign([
            'zementWebUrl' => $webUrl,
            // A quien ya es profesional no se le ofrece la tarifa ni el alta.
            'zementProfessionalsUrl' => $this->isProCustomer() ? null : $professionalsUrl,
            'zementPlannerUrl' => $this->context->link->getModuleLink($this->name, 'planner'),
            'zementPlannerLabel' => ZementPlannerStrings::forLanguage($this->context->language->iso_code)['title'],
            'zementStrings' => ZementCommerceStrings::forLanguage($this->context->language->iso_code),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/nav.tpl');
    }

    /**
     * «Enviar por correo» junto a «Descargar ficha técnica» (catalog/_partials/zement-sheet.tpl):
     * la tienda manda el PDF adjunto a otra dirección (ZementSheetMail, controllers/front/sheet.php).
     */
    public function hookDisplayZementSheetShare(array $params): string
    {
        $part = ($params['part'] ?? '') === 'form' ? 'form' : 'panel';
        $idAttachment = (int) ($params['id_attachment'] ?? 0);
        if ($part === 'panel' && $idAttachment <= 0) {
            return '';
        }

        require_once __DIR__ . '/ZementSheetMail.php';
        $strings = ZementSheetMail::strings($this->context->language->iso_code);
        $result = (string) Tools::getValue('zm_sheet');
        $result = in_array($result, ['sent', 'invalid', 'limit', 'error'], true) ? $result : '';

        $this->context->smarty->assign([
            'zementSheetPart' => $part,
            'zementSheetStrings' => $strings,
            'zementSheetAction' => $this->context->link->getModuleLink($this->name, 'sheet'),
            'zementSheetAttachment' => $idAttachment,
            'zementSheetResult' => $result,
            'zementSheetMessage' => $result === '' ? '' : $strings[$result === 'sent' ? 'sentShort' : $result],
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/sheet-share.tpl');
    }

    /**
     * Barra de confianza en la ficha, el carrito y el pedido: solo datos reales de Zement
     * (config/company.php). Lo pendiente (null) no se muestra.
     */
    public function hookDisplayReassurance(): string
    {
        $company = $this->company();
        $iso = $this->context->language->iso_code;
        $strings = ZementCommerceStrings::forLanguage($iso);
        $local = static fn (?array $values): ?string => $values === null ? null : ($values[$iso] ?? $values['en'] ?? null);
        $items = [];

        if (!empty($company['phone'])) {
            $items[] = [
                'label' => $strings['trustAdvice'],
                'value' => $company['phone'],
                'href' => 'tel:' . preg_replace('/[^0-9+]/', '', (string) $company['phone']),
                'detail' => $local($company['hours'] ?? null),
            ];
        }
        if ($response = $local($company['responseTime'] ?? null)) {
            $items[] = ['label' => $strings['trustResponse'], 'value' => $response, 'href' => null, 'detail' => null];
        }
        if ($area = $local($company['area'] ?? null)) {
            $items[] = ['label' => $strings['trustArea'], 'value' => $area, 'href' => null, 'detail' => null];
        }
        if ($threshold = $this->freeShippingThreshold()) {
            $items[] = [
                'label' => sprintf($strings['freeShippingFrom'], $this->formatPrice($threshold)),
                'value' => null,
                'href' => null,
                'detail' => null,
            ];
        }
        if ($delivery = $local($company['delivery'] ?? null)) {
            $items[] = ['label' => $strings['trustDelivery'], 'value' => $delivery, 'href' => null, 'detail' => null];
        }
        if ($returns = $local($company['returns'] ?? null)) {
            $items[] = ['label' => $strings['trustReturns'], 'value' => $returns, 'href' => null, 'detail' => null];
        }

        if (!$items) {
            return '';
        }

        $this->context->smarty->assign(['zementTrust' => $items, 'zementStrings' => $strings]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/trust.tpl');
    }

    /**
     * Carrito: cuánto falta para el envío gratuito (si hay importe configurado) y, al cliente de un
     * grupo con descuento desde un importe del pedido (ZEMENT_ORDER_DISCOUNTS, p. ej. Distribuidor),
     * cuánto le falta sin IVA para que se aplique.
     */
    public function hookDisplayShoppingCart(): string
    {
        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart) || !$cart->nbProducts()) {
            return '';
        }

        $strings = ZementCommerceStrings::forLanguage($this->context->language->iso_code);
        $goals = [];

        $order = $this->orderDiscount();
        if ($order !== null) {
            $total = (float) $cart->getOrderTotal(false, Cart::ONLY_PRODUCTS);
            $minimum = (float) Tools::convertPrice($order['minOrder'], $this->context->currency);
            $percent = rtrim(rtrim(number_format($order['percent'], 2, ',', ''), '0'), ',');
            $missing = max(0.0, $minimum - $total);
            $goals[] = [
                'text' => $missing > 0 ? sprintf($strings['proDiscountLeft'], $this->formatPrice($missing), $percent) : sprintf($strings['proDiscountDone'], $percent),
                'progress' => (int) round(min(1, $total / $minimum) * 100),
            ];
        }

        $threshold = $this->freeShippingThreshold();
        if ($threshold) {
            $total = (float) $cart->getOrderTotal(true, Cart::BOTH_WITHOUT_SHIPPING);
            $missing = max(0.0, $threshold - $total);
            $goals[] = [
                'text' => $missing > 0 ? sprintf($strings['freeShippingLeft'], $this->formatPrice($missing)) : $strings['freeShippingDone'],
                'progress' => (int) round(min(1, $total / $threshold) * 100),
            ];
        }

        if ($goals === []) {
            return '';
        }

        $this->context->smarty->assign('zementCartGoals', $goals);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/free-shipping.tpl');
    }

    /** Cliente con sesión en un grupo profesional (ZEMENT_PRO_GROUPS, módulo zementpro). */
    private function isProCustomer(): bool
    {
        $customer = $this->context->customer;
        if (!$customer || !$customer->isLogged()) {
            return false;
        }
        $groups = array_map('intval', json_decode((string) Configuration::get('ZEMENT_PRO_GROUPS'), true) ?: []);

        return in_array((int) $customer->id_default_group, $groups, true);
    }

    /**
     * Descuento del grupo del cliente que solo se aplica desde un importe del pedido (regla de
     * carrito de la importación del catálogo), o null.
     *
     * @return array{percent: float, minOrder: float}|null
     */
    private function orderDiscount(): ?array
    {
        $customer = $this->context->customer;
        if (!$customer || !$customer->isLogged()) {
            return null;
        }
        $rules = json_decode((string) Configuration::get('ZEMENT_ORDER_DISCOUNTS'), true) ?: [];
        $rule = $rules[(int) $customer->id_default_group] ?? null;

        return $rule === null ? null : ['percent' => (float) $rule['percent'], 'minOrder' => (float) $rule['minOrder']];
    }

    /**
     * Configuración del aviso de cookies (la lee views/consent/consent.js): textos del idioma,
     * política de cookies de la web en ese idioma e identificador de Google Analytics 4.
     */
    public function hookDisplayAfterBodyOpeningTag(): string
    {
        $iso = $this->context->language->iso_code;
        $strings = json_decode((string) file_get_contents(__DIR__ . '/views/consent/strings.json'), true) ?: [];
        $config = [
            'version' => self::CONSENT_VERSION,
            'gaId' => (string) Configuration::get('ZEMENT_GA4_ID'),
            'policyUrl' => (string) Configuration::get('ZEMENT_COOKIES_URL', (int) $this->context->language->id),
            'strings' => $strings[$iso] ?? $strings['en'] ?? null,
        ];

        // JSON en <script>: «</» escapado para que el texto no pueda cerrar la etiqueta.
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return '<script type="application/json" id="zm-consent-config">' . $json . '</script>';
    }

    /** Burbuja del asistente (ZementAssistantBubble): botón flotante y hueco para el chat. */
    public function hookDisplayBeforeBodyClosingTag(): string
    {
        $bubble = new ZementAssistantBubble($this->context, $this);
        if (!$bubble->visible()) {
            return '';
        }
        $config = $bubble->config();
        $this->context->smarty->assign([
            'zementBubble' => $config,
            'zementBubbleJson' => json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_THROW_ON_ERROR),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/assistant-bubble.tpl');
    }

    /**
     * Ficha de un producto que aún no se vende: «Solicitar presupuesto». El enlace lleva el mensaje
     * escrito (producto y línea de entrega); views/js/quote.js le añade el formato elegido en cuanto
     * cambia.
     */
    public function hookDisplayZementQuote(array $params): string
    {
        $productId = $this->productId($params);
        $iso = $this->context->language->iso_code;
        $strings = ZementCommerceStrings::forLanguage($iso);
        $name = (string) Product::getProductName($productId, null, (int) $this->context->language->id);
        $lines = [$strings['quoteRequest'], $strings['quoteProduct'] . ': ' . $name];

        $this->context->smarty->assign([
            'zementQuote' => [
                'url' => $this->context->link->getPageLink('contact'),
                'productId' => $productId,
                'base' => $lines,
                'delivery' => $strings['quoteDelivery'] . ': ',
                // En una sola línea: la redirección canónica de PrestaShop no admite saltos de línea
                // en la URL (se perdería el mensaje). El formulario los vuelve a poner (contactform.tpl).
                'message' => implode(' | ', [...$lines, $strings['quoteDelivery'] . ': ']),
                'labels' => [
                    'format' => $strings['quoteFormat'],
                ],
            ],
            'zementStrings' => $strings,
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/quote.tpl');
    }

    /**
     * Producto sin foto (TODO: fotos reales): en lugar de la imagen por defecto, una casilla con lo
     * que lo identifica, el código de su capa en el sistema (Z.01…) o su capa, y su envase.
     * `variant`: «product» (ficha) o «miniature» (tarjeta).
     */
    public function hookDisplayZementNoPhoto(array $params): string
    {
        $productId = $this->productId($params);
        $key = $this->keyOf($productId);
        $info = $this->productInfo($productId);

        $code = null;
        foreach ($key === null ? [] : $this->data()['systems'] as $system) {
            foreach ($system['steps'] as $step) {
                if ($step['product'] === $key && str_starts_with($step['code'], 'Z.')) {
                    $code = $step['code'];
                }
            }
        }

        $this->context->smarty->assign([
            'zementNoPhoto' => [
                'variant' => ($params['variant'] ?? 'product') === 'miniature' ? 'miniature' : 'product',
                'label' => $code ?? ($info['layer'] ?? null),
                'name' => Product::getProductName($productId, null, (int) $this->context->language->id),
                'format' => $info['formats'] ?? $info['format'] ?? null,
                'logo' => $this->context->link->getBaseLink() . 'themes/zement/assets/img/zement-logo-navy.svg',
            ],
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/no-photo.tpl');
    }

    /**
     * Tarjeta de producto: precio, envases y botón de compra.
     *
     * - Precio con o sin IVA según la cuenta (como el resto de la tienda), con descuentos de grupo.
     * - Los envases salen en el orden de la ficha. Si se eligen en la tarjeta, va marcado el mismo
     *   que abre la ficha (la combinación por defecto) con su precio; con JavaScript
     *   (views/js/card.js) se cambia y con él el precio y la combinación del formulario.
     * - Si no se eligen en la tarjeta (llevan color o acabado), «desde» y el precio más barato.
     * - Con color o acabado (segundo atributo), el botón lleva a la ficha para elegirlo.
     * - Sin precio, «Pídenos presupuesto» con el producto ya escrito en el formulario de contacto.
     */
    public function hookDisplayZementCardBuy(array $params): string
    {
        $product = $params['product'] ?? null;
        $productId = $this->productId($params);
        $info = $this->productInfo($productId);

        if ($info === null || $product === null) {
            return '';
        }

        $iso = $this->context->language->iso_code;
        $strings = ZementCommerceStrings::forLanguage($iso);
        $name = (string) $product['name'];
        $showPrice = (bool) $product['show_price'];
        $orderable = $showPrice && !empty($product['add_to_cart_url']);
        $taxIncluded = (int) Product::getTaxCalculationMethod((int) $this->context->cookie->id_customer) !== PS_TAX_EXC;

        [$formats, $variant] = $this->cardFormats($productId);
        if ($formats === []) {
            $label = $info['format'] ?? null;
            $formats = $label === null ? [] : [['id' => 0, 'label' => $label]];
        }
        foreach ($formats as &$format) {
            $amount = Product::getPriceStatic($productId, $taxIncluded, $format['id'] ?: null);
            $format['amount'] = $amount;
            $format['price'] = $this->formatPrice($amount);
        }
        unset($format);

        $selectable = $orderable && $variant === null && count($formats) > 1;
        $default = (int) Product::getDefaultAttribute($productId);
        $selected = null;
        foreach ($formats as $format) {
            if ($selectable && $format['id'] === $default) {
                $selected = $format;
                break;
            }
        }
        if ($selected === null) {
            foreach ($formats as $format) {
                if ($selected === null || $format['amount'] < $selected['amount']) {
                    $selected = $format;
                }
            }
        }
        $distinctPrices = count(array_unique(array_column($formats, 'amount')));

        $quoteLines = [$strings['quoteRequest'], $strings['quoteProduct'] . ': ' . $name, $strings['quoteDelivery'] . ': '];
        $minimal = max(1, (int) ($product['minimal_quantity'] ?? 1));

        $this->context->smarty->assign([
            'zementBuy' => [
                'productId' => $productId,
                'name' => $name,
                'url' => $product['url'],
                'showPrice' => $showPrice && $selected !== null,
                'orderable' => $orderable,
                'from' => !$selectable && $distinctPrices > 1,
                'price' => $selected['price'] ?? null,
                'selected' => $selected['id'] ?? 0,
                'formats' => $formats,
                'selectable' => $selectable,
                'variant' => $variant === null ? null : $strings[$variant === 'color' ? 'cardChooseColor' : 'cardChooseFinish'],
                'tax' => $params['tax'] ?? '',
                'minimal' => $minimal,
                // Ventana de cantidad (views/js/card.js): envases con su precio por tramo de cantidad.
                'dialog' => $orderable && $variant === null && $selected !== null ? [
                    'name' => $name,
                    'min' => $minimal,
                    'strings' => [
                        'formats' => $strings['cardFormats'],
                        'qty' => $strings['dialogQty'],
                        'less' => $strings['dialogLess'],
                        'more' => $strings['dialogMore'],
                        'unit' => $strings['dialogUnit'],
                        'total' => $strings['dialogTotal'],
                        'close' => $strings['dialogClose'],
                        'tiers' => $strings['dialogTiers'],
                        'tier' => $strings['dialogTier'],
                        'pallet' => $strings['dialogPallet'],
                    ],
                    'formats' => array_map(fn (array $format): array => [
                        'id' => $format['id'],
                        'label' => $format['label'],
                        'tiers' => $this->priceTiers($productId, $format['id'], $format['amount'], $taxIncluded),
                    ], $formats),
                ] : null,
                'quote' => $this->context->link->getPageLink('contact') . '?id_product=' . $productId
                    . '&message=' . rawurlencode(implode(' | ', $quoteLines)),
            ],
            'zementStrings' => $strings,
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/card-buy.tpl');
    }

    /**
     * Precio por unidad de un envase según la cantidad: el normal desde 1 y, por cada descuento
     * por cantidad (p. ej. palé), el precio desde esa cantidad. Los mismos tramos que la ficha.
     *
     * @return list<array{qty: int, price: float}>
     */
    private function priceTiers(int $productId, int $attributeId, float $basePrice, bool $taxIncluded): array
    {
        $context = $this->context;
        $groupId = (int) ($context->customer->id_default_group ?? Configuration::get('PS_UNIDENTIFIED_GROUP'));
        $countryId = (int) ($context->country->id ?? Configuration::get('PS_COUNTRY_DEFAULT'));
        $discounts = SpecificPrice::getQuantityDiscounts(
            $productId,
            (int) $context->shop->id,
            (int) $context->currency->id,
            $countryId,
            $groupId,
            $attributeId ?: null,
            false,
            (int) ($context->customer->id ?? 0)
        ) ?: [];

        $tiers = [['qty' => 1, 'price' => round($basePrice, 2)]];
        $quantities = array_unique(array_map(fn (array $row): int => (int) $row['from_quantity'], $discounts));
        sort($quantities);
        foreach ($quantities as $quantity) {
            if ($quantity > 1) {
                $price = Product::getPriceStatic($productId, $taxIncluded, $attributeId ?: null, 6, null, false, true, $quantity);
                $tiers[] = ['qty' => $quantity, 'price' => round($price, 2)];
            }
        }

        return $tiers;
    }

    /**
     * Envases del producto (atributo «Formato») con su primera combinación, en el orden de la
     * ficha, y si además tiene color o acabado («color» / «finish»).
     *
     * @return array{0: list<array{id: int, label: string}>, 1: string|null}
     */
    private function cardFormats(int $productId): array
    {
        $groups = json_decode((string) Configuration::get('ZEMENT_ATTRIBUTE_GROUPS'), true) ?: [];
        $formatGroup = (int) ($groups['format'] ?? 0);
        $rows = Db::getInstance()->executeS(
            'SELECT pa.id_product_attribute, a.id_attribute, a.id_attribute_group, al.name
            FROM `' . _DB_PREFIX_ . 'product_attribute` pa
            JOIN `' . _DB_PREFIX_ . 'product_attribute_combination` pac ON pac.id_product_attribute = pa.id_product_attribute
            JOIN `' . _DB_PREFIX_ . 'attribute` a ON a.id_attribute = pac.id_attribute
            JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute
                AND al.id_lang = ' . (int) $this->context->language->id . '
            WHERE pa.id_product = ' . $productId . '
            ORDER BY a.position, pa.id_product_attribute'
        ) ?: [];

        // Mismo orden que los botones de la ficha (posición del valor en su grupo).
        $formats = [];
        $variant = null;
        foreach ($rows as $row) {
            $group = (int) $row['id_attribute_group'];
            if ($group === $formatGroup) {
                $formats[(int) $row['id_attribute']] ??= ['id' => (int) $row['id_product_attribute'], 'label' => (string) $row['name']];
            } elseif ($variant === null) {
                $variant = $group === (int) ($groups['finish'] ?? -1) ? 'finish' : 'color';
            }
        }

        return [array_values($formats), $variant];
    }

    /**
     * Listado de una familia: filtros rápidos (capa, tipo) y la vista en tabla con los datos de
     * ficha de cada producto. Un filtro solo sale si separa la familia en grupos de dos o más
     * productos; una columna, si algún producto tiene el dato.
     */
    public function hookDisplayZementListingTools(array $params): string
    {
        $category = $params['category'] ?? null;
        $categoryId = (int) (is_array($category) ? ($category['id'] ?? 0) : ($category->id ?? 0));

        if ($categoryId === 0) {
            return '';
        }

        $idLang = (int) $this->context->language->id;
        // Subfamilia de cada producto (filtro «Gama»), si la familia tiene subfamilias.
        $subOf = [];
        foreach ($this->subfamilyFilter()['items'] ?? [] as $item) {
            foreach ($item['ids'] as $id) {
                $subOf[$id] = $item['key'];
            }
        }

        $products = [];
        foreach ($this->activeProductIds($categoryId) as $id) {
            $info = $this->productInfo($id);
            if ($info === null) {
                continue;
            }
            $products[] = [
                'id' => $id,
                'name' => Product::getProductName($id, null, $idLang),
                'url' => $this->context->link->getProductLink($id),
                'type' => $info['subtitle'] ?? null,
                'layer' => $info['layer'] ?? null,
                'aggregate' => $info['aggregateValue'] ?? null,
                'thickness' => $info['thickness'] ?? null,
                'formats' => $info['formats'] ?? $info['format'] ?? null,
                'sub' => $subOf[$id] ?? null,
            ];
        }

        if (count($products) < 2) {
            return '';
        }

        $strings = ZementCommerceStrings::forLanguage($this->context->language->iso_code);

        $facets = [];
        foreach (['layer' => 'filterLayer', 'type' => 'filterType'] as $field => $label) {
            $counts = array_count_values(array_filter(array_column($products, $field), 'is_string'));
            if (count($counts) >= 2 && count($counts) <= 5 && min($counts) >= 2
                && array_sum($counts) === count($products)) {
                $values = array_map('strval', array_keys($counts));
                $facets[] = [
                    'field' => $field,
                    'label' => $strings[$label],
                    'values' => array_combine($values, $this->shortLabels($values)),
                ];
            }
        }

        $columns = [];
        foreach (['type' => 'colType', 'layer' => 'colLayer', 'aggregate' => 'colAggregate',
            'thickness' => 'colThickness', 'formats' => 'colFormats'] as $field => $label) {
            if (array_filter(array_column($products, $field))) {
                $columns[] = ['field' => $field, 'label' => $strings[$label]];
            }
        }

        $this->context->smarty->assign([
            'zementListing' => [
                'id' => $categoryId,
                'facets' => $facets,
                'columns' => $columns,
                'products' => $products,
                // Para filtrar las tarjetas del tema (data-id-product) sin tocar su plantilla.
                'index' => json_encode(
                    array_map(fn ($p) => ['id' => $p['id'], 'layer' => $p['layer'], 'type' => $p['type'], 'sub' => $p['sub']], $products),
                    JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
                ),
                'strings' => $strings,
                // Contador y orden del tema (catalog/_partials/products-top.tpl): van en la misma
                // barra que los filtros y la vista (una sola barra sobre los productos).
                'top' => (string) ($params['top'] ?? ''),
            ],
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/listing.tpl');
    }

    /**
     * Etiquetas cortas para los filtros: quita las palabras que comparten todos los valores, estén
     * donde estén («MICROCEMENTO BICOMPONENTE» → «Bicomponente»; «TOKOMPONENTS MIKROSEMENT KLAR
     * TIL BRUK» → «Tokomponents klar til bruk»), y el final común de los compuestos con guion
     * («ZWEIKOMPONENTEN-MIKROZEMENT» → «Zweikomponenten»). Lo que queda son adjetivos: va en
     * minúscula con la inicial en mayúscula (y la del compuesto, que en alemán es sustantivo).
     *
     * @param list<string> $values
     *
     * @return list<string>
     */
    private function shortLabels(array $values): array
    {
        $words = array_map(fn (string $value) => preg_split('/\s+/u', trim($value)), $values);
        $shared = array_values(array_intersect(...array_map('array_unique', $words)));

        if ($shared) {
            $trimmed = array_map(fn ($w) => array_values(array_diff($w, $shared)), $words);
            if (min(array_map('count', $trimmed)) > 0) {
                $words = $trimmed;
            }
        }

        $labels = array_map(fn ($w) => implode(' ', $w), $words);
        $compound = false;

        $suffixes = array_map(fn ($label) => preg_match('/(-[^\s-]+)$/u', $label, $m) ? $m[1] : null, $labels);
        if ($suffixes[0] !== null && count(array_unique($suffixes)) === 1) {
            $labels = array_map(fn ($label) => mb_substr($label, 0, -mb_strlen($suffixes[0])), $labels);
            $compound = true;
        }

        if ($labels === $values) {
            return $values;
        }

        $capital = fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)) . mb_substr($word, 1);

        return array_map(function (string $label) use ($capital, $compound): string {
            $label = $capital(mb_strtolower($label));
            if ($compound) {
                $label = preg_replace_callback('/(\S+)$/u', fn ($m) => $capital($m[1]), $label);
            }

            return $label;
        }, $labels);
    }

    /**
     * Huella de los paquetes CSS y JS del tema (CCC). PrestaShop los nombra por la lista de
     * archivos más un número de versión que solo sube al vaciar la caché desde el back office: si
     * cambia el contenido pero no la lista, el nombre no cambia y el navegador sigue usando el
     * paquete viejo (y la tienda, el paquete ya generado). Aquí la versión de esta petición lleva
     * además la fecha y el tamaño de nuestros CSS y JS: al editar un archivo o cambiar de rama, el
     * nombre cambia, la tienda genera el paquete nuevo y el navegador lo descarga.
     */
    private function fingerprintAssets(): void
    {
        $roots = [
            _PS_THEME_DIR_ . 'assets',
            _PS_MODULE_DIR_ . 'zementcommerce/views',
            _PS_MODULE_DIR_ . 'zementhome/views',
        ];
        $files = ['css' => [], 'js' => []];

        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                $extension = $file->getExtension();
                if (isset($files[$extension]) && !str_contains($file->getPathname(), '/assets/cache/')) {
                    $files[$extension][] = $file->getPathname() . ':' . $file->getMTime() . ':' . $file->getSize();
                }
            }
        }

        foreach (['css' => 'PS_CCCCSS_VERSION', 'js' => 'PS_CCCJS_VERSION'] as $extension => $key) {
            sort($files[$extension]);
            $base = (string) Configuration::get($key);
            // Solo en esta petición (no se guarda): se conserva el número del back office delante.
            Configuration::set($key, $base . '-' . substr(sha1(implode('|', $files[$extension])), 0, 8));
        }
    }

    /** URL de la ficha o de la familia a partir de su clave (controlador «go»). */
    public function stableUrl(string $kind, string $key): ?string
    {
        if ($kind === 'p') {
            $id = $this->idOf($key);

            return $id ? $this->context->link->getProductLink($id) : null;
        }

        $id = $this->categoryId($key);

        return $id ? ZementSubfamilies::homeUrl($this->context->link, $id) : null;
    }

    /**
     * Filtro de subfamilias de la familia que se está viendo (página de categoría con
     * subfamilias), o null. `hide`: productos que no se ven con la subfamilia elegida (los oculta
     * ya el servidor, para que funcione sin JavaScript).
     *
     * @return array<string, mixed>|null
     */
    private function subfamilyFilter(): ?array
    {
        if ($this->subfamilyFilter !== null) {
            return $this->subfamilyFilter ?: null;
        }
        $this->subfamilyFilter = false;

        $controller = $this->context->controller;
        if (!$controller instanceof CategoryController) {
            return null;
        }
        $family = $controller->getCategory();
        if (!Validate::isLoadedObject($family)) {
            return null;
        }

        $idLang = (int) $this->context->language->id;
        $wanted = (string) Tools::getValue(ZementSubfamilies::PARAM);
        $items = [];
        $active = null;
        foreach (ZementSubfamilies::ofFamily((int) $family->id) as $id) {
            $ids = $this->activeProductIds($id);
            if ($ids === []) {
                continue;
            }
            $key = ZementSubfamilies::all()[$id]['key'];
            $subfamily = new Category($id, $idLang);
            $item = [
                'key' => $key,
                'name' => (string) $subfamily->name,
                // HTML que genera la importación del catálogo (texto escapado): se pinta tal cual.
                'description' => trim((string) $subfamily->description),
                'url' => ZementSubfamilies::url($this->context->link, $id),
                'ids' => $ids,
                'active' => $key === $wanted,
            ];
            $items[] = $item;
            if ($item['active']) {
                $active = $item;
            }
        }
        if ($items === []) {
            return null;
        }

        $all = $this->activeProductIds((int) $family->id);
        $strings = ZementCommerceStrings::forLanguage($this->context->language->iso_code);
        $this->subfamilyFilter = [
            'label' => $strings['filterSub'],
            'allLabel' => $strings['filterAll'],
            'familyName' => (string) (is_array($family->name) ? ($family->name[$idLang] ?? '') : $family->name),
            'allUrl' => $this->context->link->getCategoryLink($family),
            'active' => $active['key'] ?? null,
            'activeName' => $active['name'] ?? null,
            'items' => $items,
            'hide' => $active === null ? [] : array_values(array_diff($all, $active['ids'])),
            'shown' => $active === null ? '' : sprintf(str_replace(['%1$s', '%2$s'], ['%1$d', '%2$d'], $strings['shown']), count($active['ids']), count($all)),
        ];

        return $this->subfamilyFilter;
    }

    /**
     * Productos activos y visibles en el catálogo de una categoría, en su orden.
     *
     * @return list<int>
     */
    private function activeProductIds(int $categoryId): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT cp.id_product FROM `' . _DB_PREFIX_ . 'category_product` cp
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                ON ps.id_product = cp.id_product AND ps.id_shop = ' . (int) $this->context->shop->id . '
            WHERE cp.id_category = ' . $categoryId . ' AND ps.active = 1 AND ps.visibility IN ("both", "catalog")
            ORDER BY cp.position'
        ) ?: [];

        return array_map('intval', array_column($rows, 'id_product'));
    }

    /** @return array<string, mixed> Datos de empresa (config/company.php vía setup-commerce). */
    private function company(): array
    {
        $json = (string) Configuration::get('ZEMENT_COMPANY');

        return $json === '' ? [] : (json_decode($json, true) ?: []);
    }

    /** Importe para el envío gratuito en la moneda del cliente (0 = no hay envío gratuito). */
    private function freeShippingThreshold(): float
    {
        $threshold = (float) Configuration::get('PS_SHIPPING_FREE_PRICE');

        return $threshold > 0 ? (float) Tools::convertPrice($threshold, $this->context->currency) : 0.0;
    }

    private function formatPrice(float $amount): string
    {
        return $this->context->getCurrentLocale()->formatPrice($amount, $this->context->currency->iso_code);
    }

    /** @return array<string, mixed> */
    private function data(): array
    {
        if (self::$data === null) {
            $json = (string) file_get_contents(__DIR__ . '/data/commerce.json');
            self::$data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        }

        return self::$data;
    }

    private function productId(array $params): int
    {
        $product = $params['product'] ?? null;

        if (is_object($product) && isset($product->id)) {
            return (int) $product->id;
        }

        return (int) ($product['id_product'] ?? $product['id'] ?? 0);
    }

    /** @return array<int, string> */
    private function productKeys(): array
    {
        if (self::$productKeys === null) {
            // Solo los productos activos: los que no se venden de momento no salen en sistemas,
            // asesor ni enlaces estables.
            $shop = (int) $this->context->shop->id;
            $rows = Db::getInstance()->executeS(
                'SELECT pl.id_product, pl.link_rewrite FROM `' . _DB_PREFIX_ . 'product_lang` pl
                INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.id_product = pl.id_product AND ps.id_shop = ' . $shop . '
                WHERE ps.active = 1 AND pl.id_lang = ' . (int) Language::getIdByIso('es') . ' AND pl.id_shop = ' . $shop
            ) ?: [];
            self::$productKeys = array_column($rows, 'link_rewrite', 'id_product');
        }

        return self::$productKeys;
    }

    private function keyOf(int $productId): ?string
    {
        $key = $this->productKeys()[$productId] ?? null;

        return $key !== null && isset($this->data()['products'][$key]) ? $key : null;
    }

    private function idOf(string $key): ?int
    {
        $id = array_search($key, $this->productKeys(), true);

        return $id === false ? null : (int) $id;
    }

    private function categoryId(string $key): ?int
    {
        // Familias y subfamilias por su clave (las guarda import-catalog.php); antes, por el nombre.
        $known = json_decode((string) Configuration::get('ZEMENT_CATEGORIES'), true) ?: [];
        if (isset($known[$key])) {
            $category = new Category((int) $known[$key]);

            return Validate::isLoadedObject($category) && $category->active ? (int) $category->id : null;
        }

        $name = $this->data()['categories'][$key] ?? null;

        if ($name === null) {
            return null;
        }

        $row = Category::searchByNameAndParentCategoryId(
            (int) Language::getIdByIso('es'),
            $name,
            (int) Configuration::get('PS_HOME_CATEGORY')
        );

        return $row ? (int) $row['id_category'] : null;
    }

    /** @return array<string, mixed>|null */
    private function productInfo(int $productId): ?array
    {
        $key = $this->keyOf($productId);

        if ($key === null) {
            return null;
        }

        $languages = $this->data()['products'][$key];

        return $languages[$this->context->language->iso_code] ?? $languages['en'];
    }

    /** Sistema al que pertenece el producto, con nombre, enlace y formato de cada paso. */
    private function systemFor(string $key): ?array
    {
        $iso = $this->context->language->iso_code;
        $idLang = (int) $this->context->language->id;
        $data = $this->data();

        foreach ($data['systems'] as $system) {
            if (!in_array($key, array_column($system['steps'], 'product'), true)) {
                continue;
            }

            $steps = [];
            foreach ($system['steps'] as $step) {
                $id = $this->idOf($step['product']);
                if ($id === null) {
                    continue;
                }
                $info = $data['products'][$step['product']][$iso] ?? $data['products'][$step['product']]['en'];
                $steps[] = [
                    'code' => $step['code'],
                    'key' => $step['product'],
                    'name' => Product::getProductName($id, null, $idLang),
                    'subtitle' => $info['subtitle'],
                    'format' => $info['format'],
                    'url' => $this->context->link->getProductLink($id),
                    'image' => $this->coverUrl($id),
                    'current' => $step['product'] === $key,
                ];
            }

            return [
                'name' => $system['name'][$iso] ?? $system['name']['en'],
                'steps' => $steps,
            ];
        }

        return null;
    }

    /**
     * Foto de un proyecto del asesor: la del tema (assets/img/proyectos/<clave>.jpg) o, si no
     * está, la portada del producto de `image` en commerce.json.
     */
    private function projectPhoto(string $key): ?string
    {
        $path = 'themes/' . _THEME_NAME_ . '/assets/img/proyectos/' . $key . '.jpg';

        return is_file(_PS_ROOT_DIR_ . '/' . $path) ? $this->context->link->getBaseLink() . $path : null;
    }

    /**
     * Foto de portada del producto. Sin tipo ($type = null), la original: los tipos de imagen
     * rellenan con blanco las fotos que no son cuadradas y aquí se recortan con object-fit.
     */
    private function coverUrl(?int $productId, ?string $type = 'small_default'): ?string
    {
        if (!$productId) {
            return null;
        }

        $cover = Product::getCover($productId);

        if (!$cover) {
            return null;
        }

        $rewrite = $this->productKeys()[$productId] ?? '';

        return $this->context->link->getImageLink($rewrite, $productId . '-' . (int) $cover['id_image'], $type);
    }
}
