<?php

/**
 * Alta profesional de Zement (fase 1 de cuentas y compra):
 *
 * - En el registro (y en «Información» de la cuenta), la casilla «Soy profesional» con el tipo
 *   (Distribuidor o Aplicador), la razón social y el CIF / NIF-IVA, obligatorios si se marca.
 * - Verificación del NIF-IVA (ZementProVat, ZementProDocument): se consulta en VIES. Si VIES lo da
 *   por válido, basta. Si es español y VIES no lo encuentra (o no responde), la solicitud se envía
 *   igual y se revisa a mano; puede subir, si quiere, el certificado de situación censal o el
 *   modelo 036/037. De otro país: si VIES dice que no es válido, no se puede pedir; si no responde
 *   o no cubre el país, se revisa a mano. Para todos, una web o red social opcional que ayuda a
 *   revisar. El formulario lo comprueba al salir del campo (controlador vat), pero manda la
 *   comprobación al enviar.
 * - El documento se descarga solo desde el panel y se borra al decidir, al borrar el cliente o a
 *   los 60 días en revisión.
 * - Distribuidor (−40 % en pedidos desde 1.000 € sin IVA): además, tipo de negocio, dirección de la tienda o almacén y persona de
 *   contacto con teléfono, obligatorios, para poder comprobar el negocio.
 * - «Quiero ser distribuidor de Zement» (tipo candidate): solicitud comercial aparte que no activa
 *   ninguna tarifa ni grupo (contacto y por qué le interesa). El NIF pasa por VIES solo como
 *   dato informativo. En el panel se marca como contestada o descartada, con nota interna.
 * - Cada alta profesional queda como solicitud en revisión; el cliente compra con precios públicos
 *   hasta que se aprueba. Aviso por correo a la tienda (PS_SHOP_EMAIL).
 * - Panel → Clientes → Solicitudes profesionales: aprobar pasa al cliente a su grupo (tarifa sin
 *   IVA) y le escribe en su idioma; rechazar también le avisa; retirar devuelve una cuenta aprobada
 *   a los precios públicos y le avisa.
 * - «Mi cuenta» muestra el estado de la cuenta profesional según el grupo real del cliente (si se
 *   cambia el grupo a mano en la ficha del cliente, también cuadra).
 *
 * Grupos y descuentos: config/pro.php, aplicados con `pnpm tienda:pro` (guarda ZEMENT_PRO_GROUPS).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/ZementProStrings.php';
require_once __DIR__ . '/classes/ZementProRequest.php';
require_once __DIR__ . '/classes/ZementProVat.php';
require_once __DIR__ . '/classes/ZementProDocument.php';

class ZementPro extends Module
{
    public const HOOKS = [
        'additionalCustomerFormFields',
        'validateCustomerFormFields',
        'actionCustomerAccountAdd',
        'actionCustomerAccountUpdate',
        'displayCustomerAccountTop',
        'actionFrontControllerSetMedia',
        'actionObjectCustomerDeleteAfter',
    ];

    /** Páginas con el formulario de cliente en las que se puede pedir la cuenta profesional. */
    private const FORM_PAGES = ['registration', 'authentication', 'identity'];

    private const ADMIN_TAB = 'AdminZementProRequests';

    /** Campos del distribuidor y del candidato (nombre del campo → propiedad de la solicitud). */
    private const DISTRIBUTOR_FIELDS = [
        'zm_pro_business' => 'business_type',
        'zm_pro_business_other' => 'business_other',
        'zm_pro_street' => 'address_street',
        'zm_pro_postcode' => 'address_postcode',
        'zm_pro_city' => 'address_city',
        'zm_pro_country' => 'address_country',
    ];
    private const CONTACT_FIELDS = [
        'zm_pro_contact' => 'contact_name',
        'zm_pro_phone' => 'contact_phone',
    ];
    private const CANDIDATE_FIELDS = [
        'zm_pro_reason' => 'motivation',
    ];

    /** Longitud máxima de cada campo de texto (la misma que en la tabla). */
    private const MAX_LENGTH = [
        'zm_pro_business_other' => 100,
        'zm_pro_street' => 128,
        'zm_pro_postcode' => 12,
        'zm_pro_city' => 64,
        'zm_pro_contact' => 100,
        'zm_pro_phone' => 32,
        'zm_pro_reason' => 1000,
    ];

    /**
     * Resultado de la verificación de esta petición (validateCustomerFormFields → createRequest).
     *
     * @var array{vat: string, verification: string, vies: array<string, string>}|null
     */
    private static ?array $verified = null;

    public function __construct()
    {
        $this->name = 'zementpro';
        $this->tab = 'administration';
        $this->version = '0.3.0';
        $this->author = 'Zement';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = 'Zement · Profesionales';
        $this->description = 'Alta de distribuidores y aplicadores con solicitud y aprobación en el panel, y solicitudes para ser distribuidor.';
    }

    public function install(): bool
    {
        return parent::install()
            && ZementProRequest::createTable()
            && $this->registerHook(self::HOOKS)
            && $this->installTab();
    }

    public function uninstall(): bool
    {
        $idTab = (int) Tab::getIdFromClassName(self::ADMIN_TAB);
        if ($idTab) {
            (new Tab($idTab))->delete();
        }

        // Las solicitudes se conservan: son el registro de qué cliente pidió qué y quién lo aprobó.
        return parent::uninstall();
    }

    private function installTab(): bool
    {
        if (Tab::getIdFromClassName(self::ADMIN_TAB)) {
            return true;
        }

        $tab = new Tab();
        $tab->class_name = self::ADMIN_TAB;
        $tab->module = $this->name;
        $tab->id_parent = (int) Tab::getIdFromClassName('AdminParentCustomer');
        $tab->active = true;
        foreach (Language::getLanguages(false) as $language) {
            $tab->name[(int) $language['id_lang']] = $language['iso_code'] === 'es'
                ? 'Solicitudes profesionales'
                : 'Professional requests';
        }

        return (bool) $tab->add();
    }

    /* ---------- Formulario de cliente ---------- */

    /**
     * Añade «Soy profesional» y el tipo justo antes de la razón social (modo B2B), y pone a la razón
     * social y al número fiscal nombres claros. Solo en registro e «Información», y solo si el
     * cliente no tiene ya una solicitud en revisión o aprobada.
     *
     * @param array{fields: array<string, FormField>} $params
     */
    public function hookAdditionalCustomerFormFields(array $params): array
    {
        $strings = $this->strings();
        $fields = &$params['fields'];

        if (isset($fields['company'])) {
            $fields['company']->setLabel($strings['company']);
        }
        if (isset($fields['siret'])) {
            $fields['siret']->setLabel($strings['vat']);
        }

        if (!$this->canRequest()) {
            return [];
        }

        $pro = (new FormField())
            ->setName('zm_pro')
            ->setType('checkbox')
            ->setLabel($strings['pro'])
            ->setValue((bool) Tools::getValue('zm_pro'));
        $type = (new FormField())
            ->setName('zm_pro_type')
            ->setType('radio-buttons')
            ->setLabel($strings['type'])
            ->addAvailableValue(ZementProRequest::DISTRIBUTOR, $strings['distributor'])
            ->addAvailableValue(ZementProRequest::APPLICATOR, $strings['applicator'])
            ->addAvailableValue(ZementProRequest::CANDIDATE, $strings['candidate'])
            ->setValue((string) Tools::getValue('zm_pro_type'));

        $web = (new FormField())
            ->setName('zm_pro_web')
            ->setType('url')
            ->setLabel($strings['web'])
            ->setMaxLength(255)
            ->setAutocompleteAttribute('url')
            ->setAvailableValues(['comment' => $strings['webHelp'], 'placeholder' => 'https://'])
            ->setAttr(['data-zm-own-optional' => '1'])
            ->setValue((string) Tools::getValue('zm_pro_web'));
        $document = (new FormField())
            ->setName(ZementProDocument::FIELD)
            ->setType('file')
            ->setLabel($strings['document'])
            ->setAvailableValues(['comment' => $strings['documentHelp'] . ' ' . $strings['documentAgain']])
            ->setAttr(['accept' => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png']);

        // Delante de la razón social; el núcleo las validaría al final, así que van marcadas como
        // campos de este módulo para recibir validateCustomerFormFields. La web y el documento,
        // tras el CIF / NIF-IVA.
        $pro->moduleName = $this->name;
        $type->moduleName = $this->name;
        $web->moduleName = $this->name;
        $document->moduleName = $this->name;
        $fields = $this->insertBefore($fields, 'company', [$this->name . '_zm_pro' => $pro, $this->name . '_zm_pro_type' => $type]);
        $fields = $this->insertAfter($fields, 'siret', [
            $this->name . '_zm_pro_web' => $web,
            $this->name . '_' . ZementProDocument::FIELD => $document,
        ] + $this->extraFields($strings));

        // Títulos y explicación de los bloques que dependen del tipo (customer-form.tpl del tema).
        $this->context->smarty->assign('zementProGroups', [
            'distributor' => ['title' => $strings['groupDistributor'], 'note' => $strings['groupDistributorNote']],
            'contact' => ['title' => $strings['groupContact'], 'note' => $strings['groupContactNote']],
            'candidate' => ['title' => $strings['groupCandidate'], 'note' => $strings['groupCandidateNote']],
        ]);

        return [];
    }

    /**
     * Datos del distribuidor (negocio y dirección), contacto (distribuidor y candidato) y solicitud
     * para ser distribuidor (por qué le interesa). No son «required» para el núcleo: dependen del tipo y
     * los exige validateCustomerFormFields. El tema hijo los agrupa en bloques con su explicación.
     *
     * @param array<string, string> $strings
     *
     * @return array<string, FormField>
     */
    private function extraFields(array $strings): array
    {
        $text = function (string $name, string $label, string $autocomplete = '', string $type = 'text') use ($strings): FormField {
            $field = (new FormField())
                ->setName($name)
                ->setType($type)
                ->setLabel($label)
                ->setMaxLength(self::MAX_LENGTH[$name])
                ->setValue((string) Tools::getValue($name));
            if ($autocomplete !== '') {
                $field->setAutocompleteAttribute($autocomplete);
            }

            return $field;
        };

        $business = (new FormField())
            ->setName('zm_pro_business')
            ->setType('select')
            ->setLabel($strings['business'])
            ->setValue((string) Tools::getValue('zm_pro_business'));
        foreach (ZementProRequest::BUSINESS_TYPES as $value) {
            $business->addAvailableValue($value, $strings['business' . ucfirst($value)]);
        }

        $country = (new FormField())
            ->setName('zm_pro_country')
            ->setType('select')
            ->setLabel($strings['country'])
            ->setAutocompleteAttribute('country')
            ->setValue(strtoupper((string) Tools::getValue('zm_pro_country')));
        foreach ($this->countries() as $iso => $name) {
            $country->addAvailableValue($iso, $name);
        }

        $reason = $text('zm_pro_reason', $strings['reason'], '', 'textarea');
        $reason->setAvailableValues(['rows' => 4]);

        $extra = [
            $business,
            $text('zm_pro_business_other', $strings['businessOtherLabel']),
            $text('zm_pro_street', $strings['street'], 'address-line1'),
            $text('zm_pro_postcode', $strings['postcode'], 'postal-code'),
            $text('zm_pro_city', $strings['city'], 'address-level2'),
            $country,
            $text('zm_pro_contact', $strings['contact'], 'name'),
            $text('zm_pro_phone', $strings['phone'], 'tel', 'tel'),
            $reason,
        ];

        $fields = [];
        foreach ($extra as $field) {
            $field->moduleName = $this->name;
            $fields[$this->name . '_' . $field->getName()] = $field;
        }

        return $fields;
    }

    /** Países activos de la tienda (ISO → nombre en el idioma actual), para la dirección. */
    private function countries(): array
    {
        $countries = [];
        foreach (Country::getCountries((int) $this->context->language->id, true) as $country) {
            $countries[(string) $country['iso_code']] = (string) $country['name'];
        }
        asort($countries);

        return $countries;
    }

    /**
     * @param array<string, FormField> $fields
     * @param array<string, FormField> $insert
     *
     * @return array<string, FormField>
     */
    private function insertBefore(array $fields, string $key, array $insert, int $offset = 0): array
    {
        $position = array_search($key, array_keys($fields), true);

        return $position === false
            ? $fields + $insert
            : array_slice($fields, 0, $position + $offset, true) + $insert + array_slice($fields, $position + $offset, null, true);
    }

    /**
     * @param array<string, FormField> $fields
     * @param array<string, FormField> $insert
     *
     * @return array<string, FormField>
     */
    private function insertAfter(array $fields, string $key, array $insert): array
    {
        return $this->insertBefore($fields, $key, $insert, 1);
    }

    /**
     * Si se marca «Soy profesional», el tipo, la razón social y el número fiscal son obligatorios.
     * Los dos últimos son campos del núcleo: el error se muestra en el tipo, que es de este módulo.
     * El distribuidor necesita además negocio, dirección y contacto; el candidato, contacto
     * y por qué (self::extraErrors).
     *
     * @param array{fields: FormField[]} $params
     */
    public function hookValidateCustomerFormFields(array $params): array
    {
        if (!Tools::getValue('zm_pro')) {
            return $params['fields'];
        }

        $strings = $this->strings();
        $vat = trim((string) Tools::getValue('siret'));
        $type = (string) Tools::getValue('zm_pro_type');
        $extraErrors = self::extraErrors($type, self::submittedExtra(), array_keys($this->countries()));
        foreach ($params['fields'] as $field) {
            if (isset($extraErrors[$field->getName()])) {
                $field->addError($strings[$extraErrors[$field->getName()]]);
            }
            if ($field->getName() === 'zm_pro_type') {
                if (!in_array($type, ZementProRequest::REQUEST_TYPES, true)) {
                    $field->addError($strings['errorType']);
                }
                if (trim((string) Tools::getValue('company')) === '') {
                    $field->addError($strings['errorCompany']);
                }
                if ($vat === '') {
                    $field->addError($strings['errorVat']);
                }
            }
            if ($field->getName() === 'zm_pro_web' && !self::isWebsite((string) Tools::getValue('zm_pro_web'))) {
                $field->addError($strings['errorWeb']);
            }
            // El error de verificación va en el documento, justo debajo del CIF / NIF-IVA.
            if ($field->getName() === ZementProDocument::FIELD && $vat !== '') {
                $error = $this->verify($vat, $_FILES[ZementProDocument::FIELD] ?? null, $type === ZementProRequest::CANDIDATE);
                if ($error !== null) {
                    $field->addError($strings[$error]);
                }
            }
        }

        return $params['fields'];
    }

    /**
     * Datos extra enviados (nombre del campo → texto recortado; el país, en mayúsculas).
     *
     * @return array<string, string>
     */
    private static function submittedExtra(): array
    {
        $values = [];
        foreach (array_keys(self::DISTRIBUTOR_FIELDS + self::CONTACT_FIELDS + self::CANDIDATE_FIELDS) as $name) {
            $values[$name] = trim((string) Tools::getValue($name));
        }
        $values['zm_pro_country'] = strtoupper($values['zm_pro_country']);

        return $values;
    }

    /**
     * Errores de los datos extra según el tipo (campo → clave del texto del error). El aplicador no
     * necesita ninguno. Pública y sin contexto para poder probarla desde la línea de comandos.
     *
     * @param array<string, string> $values campos enviados (submittedExtra)
     * @param string[] $countries ISO de los países admitidos
     *
     * @return array<string, string>
     */
    public static function extraErrors(string $type, array $values, array $countries): array
    {
        $errors = [];
        $missing = fn (string $name): bool => ($values[$name] ?? '') === '';
        $tooLong = fn (string $name): bool => Tools::strlen($values[$name] ?? '') > self::MAX_LENGTH[$name];

        if ($type === ZementProRequest::DISTRIBUTOR) {
            $business = $values['zm_pro_business'] ?? '';
            if (!in_array($business, ZementProRequest::BUSINESS_TYPES, true)) {
                $errors['zm_pro_business'] = 'errorBusiness';
            } elseif ($business === 'other' && ($missing('zm_pro_business_other') || $tooLong('zm_pro_business_other'))) {
                $errors['zm_pro_business_other'] = 'errorBusinessOther';
            }
            if ($missing('zm_pro_street') || $tooLong('zm_pro_street')) {
                $errors['zm_pro_street'] = 'errorStreet';
            }
            if ($missing('zm_pro_postcode') || $tooLong('zm_pro_postcode') || !Validate::isPostCode($values['zm_pro_postcode'])) {
                $errors['zm_pro_postcode'] = 'errorPostcode';
            }
            if ($missing('zm_pro_city') || $tooLong('zm_pro_city')) {
                $errors['zm_pro_city'] = 'errorCity';
            }
            if (!in_array($values['zm_pro_country'] ?? '', $countries, true)) {
                $errors['zm_pro_country'] = 'errorCountry';
            }
        }

        if (in_array($type, [ZementProRequest::DISTRIBUTOR, ZementProRequest::CANDIDATE], true)) {
            if ($missing('zm_pro_contact') || $tooLong('zm_pro_contact') || !Validate::isGenericName($values['zm_pro_contact'])) {
                $errors['zm_pro_contact'] = 'errorContact';
            }
            if ($missing('zm_pro_phone') || $tooLong('zm_pro_phone') || !Validate::isPhoneNumber($values['zm_pro_phone'])) {
                $errors['zm_pro_phone'] = 'errorPhone';
            }
        }

        if ($type === ZementProRequest::CANDIDATE) {
            if ($missing('zm_pro_reason') || $tooLong('zm_pro_reason')) {
                $errors['zm_pro_reason'] = 'errorReason';
            }
        }

        return $errors;
    }

    /** Web o red social opcional: vacía, o una dirección http(s) de 255 caracteres como máximo. */
    public static function isWebsite(string $url): bool
    {
        $url = trim($url);

        return $url === ''
            || (strlen($url) <= 255
                && filter_var($url, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true));
    }

    /**
     * Decide cómo se verifica la empresa (y guarda el resultado para createRequest), o devuelve la
     * clave del error que impide enviar la solicitud.
     *
     * - VIES válido: verificada (si subió documento, se ignora: no hace falta guardarlo).
     * - España sin VIES (no lo encuentra o no responde): se envía; documento si lo sube (opcional),
     *   si no, revisión a mano.
     * - Otro país: VIES no válido impide enviarla; sin respuesta o país fuera de VIES, a mano.
     * - Candidato a distribuidor ($informative): VIES solo informa, nunca bloquea, y no hay documento.
     *
     * @param array<string, mixed>|null $file entrada de $_FILES del documento
     */
    public function verify(string $vat, ?array $file, bool $informative = false): ?string
    {
        self::$verified = null;
        $normalized = ZementProVat::normalize($vat);
        $vies = ZementProVat::check($vat);
        $hasDocument = !$informative && ZementProDocument::isUploaded($file);
        $verification = match (true) {
            $vies['status'] === ZementProVat::VALID => ZementProRequest::VERIFY_VIES,
            $informative => ZementProRequest::VERIFY_MANUAL,
            ZementProVat::isSpanish($normalized['country']) && $hasDocument => ZementProRequest::VERIFY_DOCUMENT,
            ZementProVat::isSpanish($normalized['country']) => ZementProRequest::VERIFY_MANUAL,
            $vies['status'] === ZementProVat::INVALID => null,
            default => ZementProRequest::VERIFY_MANUAL,
        };

        if ($verification === null) {
            return 'errorVatInvalid';
        }
        if ($verification === ZementProRequest::VERIFY_DOCUMENT) {
            $error = ZementProDocument::validate($file);
            if ($error !== null) {
                return $error;
            }
        }

        self::$verified = ['vat' => $normalized['vat'], 'verification' => $verification, 'vies' => $vies];

        return null;
    }

    /** @param array{newCustomer: Customer} $params */
    public function hookActionCustomerAccountAdd(array $params): void
    {
        $this->createRequest($params['newCustomer']);
    }

    /** @param array{customer: Customer} $params */
    public function hookActionCustomerAccountUpdate(array $params): void
    {
        $this->createRequest($params['customer']);
    }

    private function createRequest(Customer $customer): void
    {
        $type = (string) Tools::getValue('zm_pro_type');
        if (
            !Tools::getValue('zm_pro')
            || $customer->is_guest
            || !in_array($type, ZementProRequest::REQUEST_TYPES, true)
            || !$this->canRequest((int) $customer->id)
        ) {
            return;
        }

        $verified = self::$verified ?? ['vat' => '', 'verification' => ZementProRequest::VERIFY_MANUAL, 'vies' => []];
        $request = new ZementProRequest();
        $request->id_customer = (int) $customer->id;
        $request->type = $type;
        $request->status = ZementProRequest::PENDING;
        $request->vat = $verified['vat'];
        $request->verification = $verified['verification'];
        $request->vies_status = (string) ($verified['vies']['status'] ?? '');
        $request->vies_name = (string) ($verified['vies']['name'] ?? '');
        $request->vies_address = (string) ($verified['vies']['address'] ?? '');
        $request->vies_request = (string) ($verified['vies']['request'] ?? '');
        $request->vies_date = $verified['vies']['date'] ?? null;
        $web = trim((string) Tools::getValue('zm_pro_web'));
        $request->website = self::isWebsite($web) ? $web : '';

        // Datos extra según el tipo (ya validados): el aplicador no lleva ninguno.
        $values = self::submittedExtra();
        $properties = match ($type) {
            ZementProRequest::DISTRIBUTOR => self::DISTRIBUTOR_FIELDS + self::CONTACT_FIELDS,
            ZementProRequest::CANDIDATE => self::CONTACT_FIELDS + self::CANDIDATE_FIELDS,
            default => [],
        };
        foreach ($properties as $name => $property) {
            $request->{$property} = $values[$name];
        }
        if ($request->business_type !== 'other') {
            $request->business_other = '';
        }

        // El documento solo se guarda si hace falta (minimización: con VIES válido, se ignora).
        if ($verified['verification'] === ZementProRequest::VERIFY_DOCUMENT) {
            $stored = ZementProDocument::store($_FILES[ZementProDocument::FIELD] ?? []);
            if ($stored === null) {
                // No se pudo guardar (disco): la solicitud queda para revisar a mano.
                $request->verification = ZementProRequest::VERIFY_MANUAL;
            } else {
                $request->document = $stored['name'];
                $request->document_mime = $stored['mime'];
            }
        }

        if ($request->add()) {
            $this->notifyShop($customer, $request);
            if ($request->isCandidate()) {
                $this->mailCustomer($customer, 'zementpro_candidate', 'mailCandidate');
            }
        } elseif ($request->document !== '') {
            ZementProDocument::delete($request->document);
        }
    }

    /** Se puede pedir la cuenta en el formulario si no hay ya una solicitud en revisión o aprobada. */
    private function canRequest(?int $idCustomer = null): bool
    {
        $page = $this->context->controller->php_self ?? '';
        if ($idCustomer === null && !in_array($page, self::FORM_PAGES, true)) {
            return false;
        }

        $idCustomer ??= (int) $this->context->customer->id;
        if (!$idCustomer) {
            return true;
        }

        $request = ZementProRequest::forCustomer($idCustomer);

        // Se puede volver a pedir tras un rechazo o una retirada, o si ya no está en su grupo; y tras
        // contestar o descartar una solicitud para ser distribuidor.
        return $request === null
            || in_array($request->status, [ZementProRequest::REJECTED, ZementProRequest::REVOKED, ZementProRequest::ANSWERED, ZementProRequest::DISMISSED], true)
            || ($request->status === ZementProRequest::APPROVED && $this->proTypeOf($idCustomer) === null);
    }

    /** Tipo profesional del grupo por defecto del cliente (su tarifa real), o null si no es profesional. */
    private function proTypeOf(int $idCustomer): ?string
    {
        $idGroup = (int) Customer::getDefaultGroupId($idCustomer);
        $groups = json_decode((string) Configuration::get('ZEMENT_PRO_GROUPS'), true) ?: [];
        $type = array_search($idGroup, array_map('intval', $groups), true);

        return $type === false ? null : (string) $type;
    }

    /**
     * Descuento del grupo del cliente que solo se aplica desde un importe del pedido (lo crea la
     * importación del catálogo como regla de carrito), o null si su tarifa va en cada precio.
     *
     * @return array{percent: float, minOrder: float}|null
     */
    private function orderDiscountOf(int $idCustomer): ?array
    {
        $rules = json_decode((string) Configuration::get('ZEMENT_ORDER_DISCOUNTS'), true) ?: [];
        $rule = $rules[(int) Customer::getDefaultGroupId($idCustomer)] ?? null;

        return $rule === null ? null : ['percent' => (float) $rule['percent'], 'minOrder' => (float) $rule['minOrder']];
    }

    /* ---------- Mi cuenta ---------- */

    public function hookDisplayCustomerAccountTop(): string
    {
        $customer = $this->context->customer;
        $strings = $this->strings();
        $request = ZementProRequest::forCustomer((int) $customer->id);
        // Lo que manda es el grupo real del cliente (la tarifa que ve), no solo la solicitud.
        $proType = $this->proTypeOf((int) $customer->id);

        if ($proType !== null) {
            $status = 'approved';
            $text = sprintf($strings['statusApproved'], $strings[$proType] ?? $proType);
            // Tarifa solo desde un importe del pedido (regla de carrito, ZEMENT_ORDER_DISCOUNTS).
            $order = $this->orderDiscountOf((int) $customer->id);
            if ($order !== null) {
                $text = sprintf(
                    $strings['statusApprovedOrder'],
                    $strings[$proType] ?? $proType,
                    rtrim(rtrim(number_format($order['percent'], 2, ',', ''), '0'), ','),
                    $this->context->getCurrentLocale()->formatPrice($order['minOrder'], $this->context->currency->iso_code)
                );
            }
        } elseif ($request?->status === ZementProRequest::PENDING && $request->isCandidate()) {
            $status = 'pending';
            $text = $strings['statusCandidate'];
        } elseif ($request?->status === ZementProRequest::PENDING) {
            $status = 'pending';
            $text = $strings['statusPending'];
        } elseif ($request?->status === ZementProRequest::REJECTED) {
            $status = 'rejected';
            $text = $strings['statusRejected'];
        } elseif ($request !== null && $request->isCandidate()) {
            // Solicitud para ser distribuidor ya contestada o descartada: puede pedir la cuenta.
            $status = 'none';
            $text = $strings['statusNone'];
        } elseif ($request !== null) {
            // Retirada desde el panel, o aprobada y cambiada de grupo a mano en la ficha.
            $status = 'revoked';
            $text = $strings['statusRevoked'];
        } else {
            $status = 'none';
            $text = $strings['statusNone'];
        }

        $this->context->smarty->assign([
            'zementProStatus' => $status,
            'zementProText' => $text,
            'zementProAgain' => $strings['statusNone'],
            'zementProUrl' => $this->context->link->getPageLink('identity'),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/account-status.tpl');
    }

    /** Muestra u oculta los datos de empresa según la casilla, y el texto de ayuda con el plazo. */
    public function hookActionFrontControllerSetMedia(): void
    {
        $page = $this->context->controller->php_self ?? '';
        $isForm = in_array($page, self::FORM_PAGES, true);
        if (!$isForm && $page !== 'my-account') {
            return;
        }

        $this->context->controller->registerStylesheet(
            'zementpro',
            'modules/' . $this->name . '/views/css/zementpro.css',
            ['media' => 'all', 'priority' => 200]
        );

        if ($isForm) {
            $strings = $this->strings();
            Media::addJsDef(['zementPro' => [
                'help' => sprintf($strings['help'], $this->responseTime()),
                'helpCandidate' => sprintf($strings['helpCandidate'], $this->responseTime()),
                'vatUrl' => $this->context->link->getModuleLink($this->name, 'vat', [], true),
                'token' => Tools::getToken(false),
                'strings' => array_intersect_key($strings, array_flip([
                    'viesChecking', 'viesValid', 'viesValidNoName', 'viesUnavailable', 'viesUnsupported',
                    'viesNotFoundEs', 'errorVatInvalid', 'errorTooMany',
                ])),
            ]]);
            $this->context->controller->registerJavascript(
                'zementpro',
                'modules/' . $this->name . '/views/js/zementpro.js',
                ['position' => 'bottom', 'priority' => 200]
            );
        }
    }

    /* ---------- Aprobar y rechazar (panel) ---------- */

    public function approve(ZementProRequest $request, int $idEmployee): bool
    {
        // Una solicitud para ser distribuidor no activa ningún grupo: se contesta o se descarta.
        if ($request->isCandidate()) {
            return false;
        }
        $idGroup = $this->groupFor($request->type);
        $customer = new Customer((int) $request->id_customer);
        if (!$idGroup || !Validate::isLoadedObject($customer)) {
            return false;
        }

        // El grupo por defecto decide los precios (tarifa del grupo, sin IVA).
        $customer->id_default_group = $idGroup;
        if (!$customer->update()) {
            return false;
        }
        $customer->updateGroup([$idGroup]);

        $request->status = ZementProRequest::APPROVED;
        $this->recordDecision($request, $idEmployee);

        $this->mailCustomer($customer, 'zementpro_approved', 'mailApproved', [
            '{type}' => $this->strings($this->customerIso($customer))[$request->type] ?? $request->type,
        ]);

        return true;
    }

    public function reject(ZementProRequest $request, int $idEmployee): bool
    {
        $customer = new Customer((int) $request->id_customer);
        if (!Validate::isLoadedObject($customer)) {
            return false;
        }

        $request->status = ZementProRequest::REJECTED;
        $this->recordDecision($request, $idEmployee);

        $this->mailCustomer($customer, 'zementpro_rejected', 'mailRejected');

        return true;
    }

    /**
     * Solicitud para ser distribuidor: contestada o descartada, con nota interna opcional. No toca
     * grupos ni escribe al cliente (la respuesta se la da el equipo directamente).
     */
    public function closeCandidate(ZementProRequest $request, string $status, int $idEmployee, ?string $note = null): bool
    {
        if (!$request->isCandidate() || !in_array($status, [ZementProRequest::ANSWERED, ZementProRequest::DISMISSED], true)) {
            return false;
        }
        $request->status = $status;
        if ($note !== null) {
            $request->note = Tools::substr(trim($note), 0, 2000);
        }
        $this->recordDecision($request, $idEmployee);

        return true;
    }

    /** Retira una cuenta aprobada: el cliente vuelve al grupo de clientes (precios públicos). */
    public function revoke(ZementProRequest $request, int $idEmployee): bool
    {
        $customer = new Customer((int) $request->id_customer);
        $idCustomerGroup = (int) Configuration::get('PS_CUSTOMER_GROUP');
        if (!Validate::isLoadedObject($customer) || !$idCustomerGroup) {
            return false;
        }

        $customer->id_default_group = $idCustomerGroup;
        if (!$customer->update()) {
            return false;
        }
        $customer->updateGroup([$idCustomerGroup]);

        $request->status = ZementProRequest::REVOKED;
        $this->recordDecision($request, $idEmployee);

        $this->mailCustomer($customer, 'zementpro_revoked', 'mailRevoked');

        return true;
    }

    /** Quién decidió y cuándo; el documento ya no hace falta y se borra. */
    private function recordDecision(ZementProRequest $request, int $idEmployee): void
    {
        $request->id_employee = $idEmployee;
        $request->date_decision = date('Y-m-d H:i:s');
        $this->forgetDocument($request);
        $request->update();
    }

    /** Borra el documento del disco y lo deja anotado (sin guardar la solicitud). */
    private function forgetDocument(ZementProRequest $request): void
    {
        if ($request->document === '') {
            return;
        }
        ZementProDocument::delete($request->document);
        $request->document = '';
        $request->document_deleted = true;
    }

    /**
     * Borra los documentos de las solicitudes que llevan más de 60 días en revisión. Se llama al
     * abrir Solicitudes profesionales en el panel (es barato: una consulta).
     */
    public function purgeDocuments(): int
    {
        $requests = ZementProRequest::withDocument(null, ZementProDocument::KEEP_DAYS);
        foreach ($requests as $request) {
            $this->forgetDocument($request);
            $request->update();
        }

        return count($requests);
    }

    /** Al borrar un cliente, también sus documentos. */
    public function hookActionObjectCustomerDeleteAfter(array $params): void
    {
        $customer = $params['object'] ?? null;
        if (!$customer instanceof Customer) {
            return;
        }
        foreach (ZementProRequest::withDocument((int) $customer->id) as $request) {
            $this->forgetDocument($request);
            $request->update();
        }
    }

    /** Grupo de clientes de cada tipo (ZEMENT_PRO_GROUPS, guardado por config/scripts/setup-pro.php). */
    public function groupFor(string $type): int
    {
        $groups = json_decode((string) Configuration::get('ZEMENT_PRO_GROUPS'), true) ?: [];

        return (int) ($groups[$type] ?? 0);
    }

    /* ---------- Correos ---------- */

    /** @param array<string, string> $vars */
    private function mailCustomer(Customer $customer, string $template, string $subjectKey, array $vars = []): void
    {
        $iso = $this->customerIso($customer);
        $strings = $this->strings($iso);

        Mail::send(
            (int) $customer->id_lang,
            $template,
            $strings[$subjectKey],
            $vars + [
                '{firstname}' => $customer->firstname,
                '{lastname}' => $customer->lastname,
                '{shop_url}' => $this->context->link->getPageLink('index', null, (int) $customer->id_lang),
                '{contact_email}' => (string) Configuration::get('PS_SHOP_EMAIL'),
            ],
            $customer->email,
            $customer->firstname . ' ' . $customer->lastname,
            null,
            null,
            null,
            null,
            __DIR__ . '/mails/'
        );
    }

    /** Aviso a la tienda (en español) con los datos para revisar la solicitud. */
    private function notifyShop(Customer $customer, ZementProRequest $request): void
    {
        $idLang = (int) Language::getIdByIso('es') ?: (int) Configuration::get('PS_LANG_DEFAULT');
        $strings = $this->strings('es');
        $isCandidate = $request->isCandidate();

        Mail::send(
            $idLang,
            $isCandidate ? 'zementpro_candidate_request' : 'zementpro_request',
            ($isCandidate ? 'Quiere ser distribuidor: ' : 'Nueva solicitud profesional: ') . ($customer->company ?: $customer->email),
            [
                '{firstname}' => $customer->firstname,
                '{lastname}' => $customer->lastname,
                '{email}' => $customer->email,
                '{company}' => (string) $customer->company,
                '{vat}' => (string) $customer->siret,
                '{type}' => $strings[$request->type] ?? $request->type,
                '{language}' => (string) Language::getIsoById((int) $customer->id_lang),
                '{verification}' => self::verificationText($request),
                '{website}' => $request->website !== '' ? $request->website : '—',
                '{details}' => self::detailsText($request),
                // En el HTML, escapado (Mail no escapa las variables) y con saltos de línea.
                '{details_html}' => nl2br(htmlspecialchars(self::detailsText($request), ENT_QUOTES, 'UTF-8')),
            ],
            (string) Configuration::get('PS_SHOP_EMAIL'),
            (string) Configuration::get('PS_SHOP_NAME'),
            null,
            null,
            null,
            null,
            __DIR__ . '/mails/'
        );
    }

    /** Cómo se ha verificado la empresa, en español (correo a la tienda y panel). */
    public static function verificationText(ZementProRequest $request): string
    {
        return match (true) {
            $request->verification === ZementProRequest::VERIFY_VIES => trim('NIF-IVA verificado en VIES. ' . $request->vies_name),
            $request->verification === ZementProRequest::VERIFY_DOCUMENT && $request->document !== '' => 'Revisión manual: no está en VIES y ha subido su certificado censal o modelo 036/037 (descárgalo en el panel).',
            $request->verification === ZementProRequest::VERIFY_DOCUMENT => 'Revisión manual: no estaba en VIES y subió su certificado censal o modelo 036/037 (ya borrado).',
            $request->vies_status === ZementProVat::UNSUPPORTED => 'Revisión manual: su país no está en VIES.',
            $request->vies_status === ZementProVat::UNAVAILABLE => 'Revisión manual: VIES no respondió.',
            $request->vies_status === ZementProVat::INVALID => 'Revisión manual: no está en VIES y no ha subido documento (busca su web o redes).',
            default => 'Revisión manual: sin verificar.',
        };
    }

    /**
     * Datos del distribuidor o del candidato en texto plano, en español (correo a la tienda). Vacío
     * para el aplicador.
     */
    public static function detailsText(ZementProRequest $request): string
    {
        $strings = ZementProStrings::forLanguage('es');
        $lines = [];
        if ($request->type === ZementProRequest::DISTRIBUTOR) {
            $business = $request->business_type === 'other'
                ? $strings['businessOther'] . ': ' . $request->business_other
                : ($strings['business' . ucfirst($request->business_type)] ?? $request->business_type);
            $lines[] = 'Tipo de negocio: ' . $business;
            $lines[] = 'Tienda o almacén: ' . self::addressText($request);
        }
        if ($request->contact_name !== '' || $request->contact_phone !== '') {
            $lines[] = 'Persona de contacto: ' . $request->contact_name . ' · ' . $request->contact_phone;
        }
        if ($request->isCandidate()) {
            $lines[] = 'Por qué le interesa: ' . $request->motivation;
        }

        return implode("\n", $lines);
    }

    /** Dirección de la tienda o almacén en una línea (con el nombre del país en español). */
    public static function addressText(ZementProRequest $request): string
    {
        $idCountry = (int) Country::getByIso($request->address_country);
        $country = $idCountry ? (string) Country::getNameById((int) Language::getIdByIso('es'), $idCountry) : $request->address_country;

        return trim($request->address_street . ', ' . $request->address_postcode . ' ' . $request->address_city . ', ' . $country, ' ,');
    }

    /* ---------- Utilidades ---------- */

    /** @return array<string, string> */
    private function strings(?string $iso = null): array
    {
        return ZementProStrings::forLanguage($iso ?? (string) $this->context->language->iso_code);
    }

    private function customerIso(Customer $customer): string
    {
        return (string) Language::getIsoById((int) $customer->id_lang) ?: 'es';
    }

    /** Plazo de respuesta en el idioma actual (config/company.php → ZEMENT_COMPANY). */
    private function responseTime(): string
    {
        $company = json_decode((string) Configuration::get('ZEMENT_COMPANY'), true) ?: [];
        $values = $company['responseTime'] ?? [];
        $iso = (string) $this->context->language->iso_code;

        return (string) ($values[$iso] ?? $values['en'] ?? '24 h');
    }
}
