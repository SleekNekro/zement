<?php

/**
 * Panel → Clientes → Solicitudes profesionales: lista de solicitudes (las pendientes primero) con
 * los datos de empresa del cliente, y acciones para aprobar (pasa al grupo y avisa), rechazar y
 * retirar una cuenta ya aprobada (vuelve a los precios públicos y avisa).
 *
 * Verificación: lo que dijo VIES (y el nombre que da), la web o red social que haya indicado y,
 * si lo subió, el documento, que se descarga desde aquí (solo empleados con acceso a esta pestaña)
 * y se borra al decidir. Las de revisión manual se distinguen de las verificadas en VIES. Al abrir
 * la lista se borran los documentos de las solicitudes con más de 60 días en revisión.
 *
 * Distribuidor: tipo de negocio, dirección de la tienda o almacén (con enlace a Google Maps) y
 * contacto con teléfono. «Quiere ser distribuidor»: no se aprueba a ningún grupo; desde «Ver» se
 * marca como contestada o descartada, con nota interna opcional.
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'zementpro/classes/ZementProRequest.php';

class AdminZementProRequestsController extends ModuleAdminController
{
    /** @var ZementPro */
    public $module;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'zementpro_request';
        $this->className = 'ZementProRequest';
        $this->identifier = 'id_zementpro_request';
        $this->lang = false;
        $this->list_no_link = true;
        $this->explicitSelect = true;

        parent::__construct();

        $this->_select = 'c.`firstname`, c.`lastname`, c.`email`, c.`company`, c.`siret`,
            CONCAT(e.`firstname`, " ", e.`lastname`) AS `employee`,
            (CASE a.`status` WHEN "pending" THEN 0 WHEN "approved" THEN 1 WHEN "answered" THEN 2 WHEN "revoked" THEN 3 ELSE 4 END) AS `status_order`';
        $this->_join = 'LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON (c.`id_customer` = a.`id_customer`)
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON (e.`id_employee` = a.`id_employee`)';
        $this->_defaultOrderBy = 'status_order';
        $this->_defaultOrderWay = 'ASC';

        $statuses = [
            ZementProRequest::PENDING => 'En revisión',
            ZementProRequest::APPROVED => 'Aprobada',
            ZementProRequest::REJECTED => 'Rechazada',
            ZementProRequest::REVOKED => 'Retirada',
            ZementProRequest::ANSWERED => 'Contestada',
            ZementProRequest::DISMISSED => 'Descartada',
        ];
        $types = self::TYPE_LABELS;

        $this->fields_list = [
            'id_zementpro_request' => ['title' => 'ID', 'align' => 'center', 'class' => 'fixed-width-xs'],
            'date_add' => ['title' => 'Fecha', 'type' => 'datetime', 'filter_key' => 'a!date_add'],
            'company' => ['title' => 'Razón social', 'filter_key' => 'c!company'],
            'siret' => ['title' => 'CIF / NIF-IVA', 'filter_key' => 'c!siret'],
            'firstname' => ['title' => 'Nombre', 'filter_key' => 'c!firstname'],
            'lastname' => ['title' => 'Apellidos', 'filter_key' => 'c!lastname'],
            'email' => ['title' => 'Correo', 'filter_key' => 'c!email'],
            'type' => [
                'title' => 'Tipo',
                'type' => 'select',
                'list' => $types,
                'filter_key' => 'a!type',
                'callback' => 'typeLabel',
            ],
            'verification' => [
                'title' => 'Verificación',
                'type' => 'select',
                'list' => [
                    ZementProRequest::VERIFY_VIES => 'VIES',
                    ZementProRequest::VERIFY_DOCUMENT => 'Manual con documento',
                    ZementProRequest::VERIFY_MANUAL => 'Manual',
                ],
                'filter_key' => 'a!verification',
                'callback' => 'verificationLabel',
                'search' => true,
            ],
            'business_type' => [
                'title' => 'Datos',
                'search' => false,
                'orderby' => false,
                'callback' => 'detailsLabel',
            ],
            'status' => [
                'title' => 'Estado',
                'type' => 'select',
                'list' => $statuses,
                'filter_key' => 'a!status',
                'callback' => 'statusLabel',
            ],
            'date_decision' => ['title' => 'Decidida', 'type' => 'datetime', 'filter_key' => 'a!date_decision'],
            'employee' => ['title' => 'Por', 'search' => false, 'havingFilter' => true],
        ];

        $this->addRowAction('view');
        $this->addRowAction('approve');
        $this->addRowAction('reject');
        $this->addRowAction('revoke');
    }

    private const TYPE_LABELS = [
        ZementProRequest::DISTRIBUTOR => 'Distribuidor',
        ZementProRequest::APPLICATOR => 'Aplicador',
        ZementProRequest::CANDIDATE => 'Quiere ser distribuidor',
    ];

    public function initProcess(): void
    {
        parent::initProcess();

        // Documentos con más de 60 días en revisión: fuera (una consulta).
        $purged = $this->module->purgeDocuments();
        if ($purged > 0) {
            $this->informations[] = sprintf('Se han borrado %d documentos de solicitudes con más de 60 días en revisión.', $purged);
        }

        if (Tools::getIsset('downloadDocument')) {
            $this->action = 'downloadDocument';

            return;
        }

        if (Tools::isSubmit('submitZementCandidate')) {
            $this->action = 'closeCandidate';

            return;
        }

        if (Tools::getIsset('approve' . $this->table)) {
            $this->action = 'approve';
        } elseif (Tools::getIsset('reject' . $this->table)) {
            $this->action = 'reject';
        } elseif (Tools::getIsset('revoke' . $this->table)) {
            $this->action = 'revoke';
        }
    }

    /** Descarga del documento de verificación: solo con acceso a esta pestaña del panel. */
    public function processDownloadDocument(): void
    {
        $request = new ZementProRequest((int) Tools::getValue($this->identifier));
        $path = Validate::isLoadedObject($request) ? ZementProDocument::path((string) $request->document) : null;
        if (!$this->access('view') || $path === null) {
            $this->errors[] = 'El documento ya no está disponible.';

            return;
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        header('Content-Type: ' . ($request->document_mime ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="solicitud-' . (int) $request->id . '.' . $extension . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    /** «Quiere ser distribuidor»: contestada, descartada o solo guardar la nota (desde «Ver»). */
    public function processCloseCandidate(): void
    {
        $request = new ZementProRequest((int) Tools::getValue($this->identifier));
        if (!$this->access('edit') || !Validate::isLoadedObject($request) || !$request->isCandidate()) {
            $this->errors[] = 'No se ha podido guardar.';

            return;
        }

        $note = (string) Tools::getValue('zm_note');
        $status = (string) Tools::getValue('zm_status');
        if ($status === '') {
            $request->note = Tools::substr(trim($note), 0, 2000);
            $ok = $request->update();
        } else {
            $ok = $this->module->closeCandidate($request, $status, (int) $this->context->employee->id, $note);
        }

        if (!$ok) {
            $this->errors[] = 'No se ha podido guardar.';

            return;
        }
        $this->redirect_after = self::$currentIndex . '&conf=4&token=' . $this->token;
    }

    public function processApprove(): void
    {
        $this->decide('approve');
    }

    public function processReject(): void
    {
        $this->decide('reject');
    }

    public function processRevoke(): void
    {
        $this->decide('revoke');
    }

    private function decide(string $decision): void
    {
        $request = $this->loadObject();
        if (!$request instanceof ZementProRequest) {
            return;
        }

        // Cada acción solo tiene sentido desde ciertos estados (los botones ya se ocultan).
        $allowed = [
            'approve' => [ZementProRequest::PENDING, ZementProRequest::REJECTED, ZementProRequest::REVOKED],
            'reject' => [ZementProRequest::PENDING],
            'revoke' => [ZementProRequest::APPROVED],
        ];
        if ($request->isCandidate() || !in_array($request->status, $allowed[$decision], true)) {
            $this->errors[] = 'Esta acción no se puede aplicar a una solicitud en este estado.';

            return;
        }

        $idEmployee = (int) $this->context->employee->id;
        $ok = match ($decision) {
            'approve' => $this->module->approve($request, $idEmployee),
            'reject' => $this->module->reject($request, $idEmployee),
            'revoke' => $this->module->revoke($request, $idEmployee),
        };

        if (!$ok) {
            $this->errors[] = $decision === 'approve'
                ? 'No se ha podido aprobar: revise que el cliente existe y que los grupos están configurados (pnpm tienda:pro).'
                : 'No se ha podido completar: el cliente ya no existe.';

            return;
        }

        $this->redirect_after = self::$currentIndex . '&conf=4&token=' . $this->token;
    }

    /** Aprobar: en revisión, rechazadas o retiradas. */
    public function displayApproveLink(?string $token, int $id): string
    {
        return $this->actionLink($id, 'approve', 'Aprobar', 'icon-check', ZementProRequest::APPROVED);
    }

    /** Rechazar: solo en las que estén en revisión. */
    public function displayRejectLink(?string $token, int $id): string
    {
        return $this->actionLink($id, 'reject', 'Rechazar', 'icon-remove', ZementProRequest::APPROVED, ZementProRequest::REJECTED, ZementProRequest::REVOKED);
    }

    /** Retirar: solo en las aprobadas (el cliente vuelve a los precios públicos). */
    public function displayRevokeLink(?string $token, int $id): string
    {
        return $this->actionLink($id, 'revoke', 'Retirar', 'icon-ban', ZementProRequest::PENDING, ZementProRequest::REJECTED, ZementProRequest::REVOKED);
    }

    private function actionLink(int $id, string $action, string $label, string $icon, string ...$hiddenFor): string
    {
        $request = new ZementProRequest($id);
        // Las solicitudes para ser distribuidor no se aprueban ni se rechazan: se cierran desde «Ver».
        if ($request->isCandidate() || in_array($request->status, $hiddenFor, true)) {
            return '';
        }

        $href = self::$currentIndex . '&' . $this->identifier . '=' . $id . '&' . $action . $this->table
            . '&token=' . $this->token;

        return '<a href="' . htmlspecialchars($href) . '" class="btn btn-default" title="' . $label . '">'
            . '<i class="' . $icon . '"></i> ' . $label . '</a>';
    }

    /** VIES (con el nombre que da), documento (con enlace mientras exista) o revisión a mano. */
    public function verificationLabel(?string $verification, array $row): string
    {
        $request = new ZementProRequest((int) $row['id_zementpro_request']);
        $text = htmlspecialchars(ZementPro::verificationText($request));
        if ($request->vat !== '') {
            $text .= '<br><small>' . htmlspecialchars($request->vat)
                . ($request->vies_date ? ' · VIES ' . htmlspecialchars((string) $request->vies_date) : '') . '</small>';
        }
        if ($request->website !== '') {
            $text .= '<br><a href="' . htmlspecialchars($request->website) . '" target="_blank" rel="noopener noreferrer nofollow">'
                . '<i class="icon-external-link"></i> ' . htmlspecialchars($request->website) . '</a>';
        }
        if ($request->document !== '') {
            $href = self::$currentIndex . '&' . $this->identifier . '=' . (int) $request->id
                . '&downloadDocument=1&token=' . $this->token;
            $text .= '<br><a class="btn btn-default btn-xs" href="' . htmlspecialchars($href) . '">'
                . '<i class="icon-download"></i> Descargar documento</a>';
        }
        $class = match ($verification) {
            ZementProRequest::VERIFY_VIES => 'success',
            ZementProRequest::VERIFY_DOCUMENT => 'info',
            default => 'warning',
        };

        return '<span class="badge badge-' . $class . '">' . match ($verification) {
            ZementProRequest::VERIFY_VIES => 'Verificada en VIES',
            ZementProRequest::VERIFY_DOCUMENT => 'Manual · documento',
            ZementProRequest::VERIFY_MANUAL => 'Manual',
            default => 'Sin verificar',
        } . '</span><br>' . $text;
    }

    public function typeLabel(?string $type): string
    {
        $label = self::TYPE_LABELS[$type] ?? (string) $type;

        return $type === ZementProRequest::CANDIDATE
            ? '<span class="badge badge-info">' . htmlspecialchars($label) . '</span>'
            : htmlspecialchars($label);
    }

    /** Distribuidor: negocio, dirección y contacto. Candidato: contacto, zona y por qué (resumido). */
    public function detailsLabel(?string $business, array $row): string
    {
        $request = new ZementProRequest((int) $row['id_zementpro_request']);
        $lines = [];
        if ($request->type === ZementProRequest::DISTRIBUTOR) {
            $lines[] = htmlspecialchars($this->businessText($request));
            $lines[] = $this->mapLink($request);
        }
        if ($request->contact_name !== '' || $request->contact_phone !== '') {
            $lines[] = htmlspecialchars($request->contact_name) . ' · ' . $this->phoneLink($request->contact_phone);
        }
        if ($request->isCandidate()) {
            $lines[] = '<small>Zona: ' . htmlspecialchars($request->sales_area) . '</small>';
            $lines[] = '<small>' . htmlspecialchars(Tools::substr((string) $request->motivation, 0, 140))
                . (Tools::strlen((string) $request->motivation) > 140 ? '…' : '') . '</small>';
        }

        return implode('<br>', array_filter($lines)) ?: '—';
    }

    private function businessText(ZementProRequest $request): string
    {
        $strings = ZementProStrings::forLanguage('es');
        if ($request->business_type === 'other') {
            return $strings['businessOther'] . ': ' . $request->business_other;
        }

        return $strings['business' . ucfirst($request->business_type)] ?? $request->business_type;
    }

    /** Dirección con enlace a Google Maps (para comprobar que la tienda o el almacén existen). */
    private function mapLink(ZementProRequest $request): string
    {
        $address = ZementPro::addressText($request);
        if ($address === '') {
            return '';
        }
        $href = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);

        return '<a href="' . htmlspecialchars($href) . '" target="_blank" rel="noopener noreferrer nofollow">'
            . '<i class="icon-map-marker"></i> ' . htmlspecialchars($address) . '</a>';
    }

    private function phoneLink(string $phone): string
    {
        if ($phone === '') {
            return '';
        }
        $tel = preg_replace('/[^0-9+]/', '', $phone);

        return '<a href="tel:' . htmlspecialchars((string) $tel) . '">' . htmlspecialchars($phone) . '</a>';
    }

    /** Ficha de la solicitud: todos los datos y, si quiere ser distribuidor, cerrarla con nota. */
    public function renderView(): string
    {
        $request = $this->loadObject();
        if (!$request instanceof ZementProRequest) {
            return '';
        }
        $customer = new Customer((int) $request->id_customer);
        $rows = [
            'Tipo' => $this->typeLabel($request->type),
            'Estado' => $this->statusLabel($request->status),
            'Razón social' => htmlspecialchars((string) $customer->company),
            'CIF / NIF-IVA' => htmlspecialchars((string) $customer->siret),
            'Cliente' => htmlspecialchars($customer->firstname . ' ' . $customer->lastname . ' · ' . $customer->email),
            'Verificación' => $this->verificationLabel($request->verification, ['id_zementpro_request' => $request->id]),
        ];
        if ($request->type === ZementProRequest::DISTRIBUTOR) {
            $rows['Tipo de negocio'] = htmlspecialchars($this->businessText($request));
            $rows['Tienda o almacén'] = $this->mapLink($request);
        }
        if ($request->contact_name !== '' || $request->contact_phone !== '') {
            $rows['Persona de contacto'] = htmlspecialchars($request->contact_name) . ' · ' . $this->phoneLink($request->contact_phone);
        }
        if ($request->isCandidate()) {
            $rows['Zona donde querría vender'] = htmlspecialchars($request->sales_area);
            $rows['Por qué le interesa'] = nl2br(htmlspecialchars((string) $request->motivation));
        }

        $html = '<div class="panel"><h3>Solicitud ' . (int) $request->id . '</h3><table class="table">';
        foreach ($rows as $label => $value) {
            $html .= '<tr><th style="width: 220px">' . htmlspecialchars($label) . '</th><td>' . $value . '</td></tr>';
        }
        $html .= '</table></div>';

        if ($request->isCandidate()) {
            $action = self::$currentIndex . '&' . $this->identifier . '=' . (int) $request->id . '&token=' . $this->token;
            $html .= '<form class="panel" method="post" action="' . htmlspecialchars($action) . '">'
                . '<h3>Contestar la solicitud</h3>'
                . '<p>No activa ninguna tarifa: contesta al cliente por correo o por teléfono y márcala aquí.</p>'
                . '<div class="form-group"><label for="zm-note">Nota interna (solo la ve el equipo)</label>'
                . '<textarea class="form-control" id="zm-note" name="zm_note" rows="4" maxlength="2000">'
                . htmlspecialchars((string) $request->note) . '</textarea></div>'
                . '<input type="hidden" name="submitZementCandidate" value="1">'
                . '<button class="btn btn-default" type="submit" name="zm_status" value="">Guardar la nota</button> '
                . '<button class="btn btn-primary" type="submit" name="zm_status" value="' . ZementProRequest::ANSWERED . '">Marcar como contestada</button> '
                . '<button class="btn btn-default" type="submit" name="zm_status" value="' . ZementProRequest::DISMISSED . '">Descartar</button>'
                . '</form>';
        }

        return $html;
    }

    public function statusLabel(?string $status): string
    {
        $labels = [
            ZementProRequest::PENDING => ['En revisión', 'warning'],
            ZementProRequest::APPROVED => ['Aprobada', 'success'],
            ZementProRequest::REJECTED => ['Rechazada', 'danger'],
            ZementProRequest::REVOKED => ['Retirada', 'default'],
            ZementProRequest::ANSWERED => ['Contestada', 'success'],
            ZementProRequest::DISMISSED => ['Descartada', 'default'],
        ];
        [$label, $class] = $labels[$status] ?? [(string) $status, 'default'];

        return '<span class="badge badge-' . $class . '">' . $label . '</span>';
    }

    public function initToolbar(): void
    {
        parent::initToolbar();
        // Las solicitudes nacen en la tienda: sin botón «Añadir».
        unset($this->toolbar_btn['new']);
    }
}
