<?php

/**
 * Solicitud de cuenta profesional: un cliente pide pasar al grupo Distribuidor o Aplicador.
 * Estados: pending (en revisión), approved (grupo activado), rejected y revoked (aprobada y
 * retirada después: el cliente vuelve a los precios públicos).
 *
 * Distribuidor (−40 %): además, tipo de negocio, dirección de la tienda o almacén y persona de
 * contacto con teléfono, para poder comprobar el negocio.
 *
 * «Quiero ser distribuidor» (type candidate): solicitud comercial que NO activa ninguna tarifa ni
 * grupo. Lleva contacto y por qué le interesa (sin zona de venta: Zement no da zonas). Estados: pending,
 * answered (contestada) o dismissed (descartada), con nota interna opcional.
 *
 * Verificación (al pedirla): el NIF-IVA se consulta en VIES. `verification` dice cómo se puede
 * comprobar la empresa al revisarla: vies (VIES lo da por válido), document (no está en VIES y ha
 * subido, opcionalmente, su certificado de situación censal o modelo 036/037) o manual (no está
 * en VIES y no hay documento, VIES no respondió o no cubre el país: se busca su web o redes,
 * `website`). El documento se borra al decidir (o a los 60 días en revisión, o al borrar el
 * cliente); `document_deleted` lo deja anotado.
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class ZementProRequest extends ObjectModel
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const REVOKED = 'revoked';

    /** Solicitud para ser distribuidor: contestada o descartada (no hay grupo que activar). */
    public const ANSWERED = 'answered';
    public const DISMISSED = 'dismissed';

    public const DISTRIBUTOR = 'distributor';
    public const APPLICATOR = 'applicator';
    public const CANDIDATE = 'candidate';

    /** Tipos de cuenta profesional con tarifa (clave interna → grupo en config/pro.php). */
    public const TYPES = [self::DISTRIBUTOR, self::APPLICATOR];

    /** Todo lo que se puede pedir en el formulario: las cuentas con tarifa y la distribución. */
    public const REQUEST_TYPES = [self::DISTRIBUTOR, self::APPLICATOR, self::CANDIDATE];

    /** Tipos de negocio de un distribuidor (other lleva texto en business_other). */
    public const BUSINESS_TYPES = ['warehouse', 'paint', 'construction', 'other'];

    /** Cómo se verifica la empresa al revisarla. */
    public const VERIFY_VIES = 'vies';
    public const VERIFY_DOCUMENT = 'document';
    public const VERIFY_MANUAL = 'manual';

    /** @var int */
    public $id_customer;

    /** @var string distributor | applicator | candidate */
    public $type;

    /** @var string pending | approved | rejected | revoked (candidate: pending | answered | dismissed) */
    public $status = self::PENDING;

    /** @var int Empleado que aprobó o rechazó (0 mientras está en revisión) */
    public $id_employee = 0;

    /** @var string NIF-IVA normalizado con prefijo de país (p. ej. ESB12345678) */
    public $vat = '';

    /** @var string Web o red social de la empresa (opcional) */
    public $website = '';

    /** @var string vies | document | manual */
    public $verification = '';

    /** @var string Resultado de VIES: valid | invalid | unavailable | unsupported */
    public $vies_status = '';

    /** @var string Nombre que devuelve VIES */
    public $vies_name = '';

    /** @var string Dirección que devuelve VIES */
    public $vies_address = '';

    /** @var string Identificador de consulta de VIES, si lo da */
    public $vies_request = '';

    /** @var string|null Fecha de la consulta a VIES */
    public $vies_date;

    /** @var string Nombre del documento en disco (aleatorio), vacío si no hay o ya se borró */
    public $document = '';

    /** @var string Tipo MIME comprobado del documento */
    public $document_mime = '';

    /** @var bool El documento se subió y ya se ha borrado */
    public $document_deleted = false;

    /** @var string|null Fecha de la decisión (aprobar, rechazar o retirar) */
    public $date_decision;

    /** @var string Distribuidor: warehouse | paint | construction | other */
    public $business_type = '';

    /** @var string Distribuidor: tipo de negocio si es «other» */
    public $business_other = '';

    /** @var string Distribuidor: dirección de la tienda o almacén */
    public $address_street = '';

    /** @var string */
    public $address_postcode = '';

    /** @var string */
    public $address_city = '';

    /** @var string Código ISO del país (2 letras) */
    public $address_country = '';

    /** @var string Distribuidor y candidato: persona de contacto */
    public $contact_name = '';

    /** @var string Distribuidor y candidato: teléfono directo de la empresa */
    public $contact_phone = '';

    /** @var string Candidato: zona donde querría vender */
    public $sales_area = '';

    /** @var string Candidato: por qué le interesa distribuir Zement */
    public $motivation = '';

    /** @var string Nota interna del equipo (solo panel) */
    public $note = '';

    /** @var string */
    public $date_add;

    /** @var string */
    public $date_upd;

    public static $definition = [
        'table' => 'zementpro_request',
        'primary' => 'id_zementpro_request',
        'fields' => [
            'id_customer' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'type' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 16],
            'status' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 16],
            'id_employee' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'vat' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 32],
            // El formato (http/https) lo comprueba ZementPro::isWebsite al enviar el formulario.
            'website' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'verification' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'vies_status' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'vies_name' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'vies_address' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 512],
            'vies_request' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 64],
            'vies_date' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'allow_null' => true],
            'document' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 64],
            'document_mime' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 64],
            'document_deleted' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'date_decision' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'allow_null' => true],
            'business_type' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'business_other' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 100],
            'address_street' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 128],
            'address_postcode' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 12],
            'address_city' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 64],
            'address_country' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 2],
            'contact_name' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 100],
            'contact_phone' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 32],
            'sales_area' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 255],
            'motivation' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 1000],
            'note' => ['type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 2000],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
        ],
    ];

    /** Columnas añadidas en 0.2.0 (verificación), con su definición SQL. */
    private const COLUMNS_0_2 = [
        'vat' => 'VARCHAR(32) NOT NULL DEFAULT ""',
        'website' => 'VARCHAR(255) NOT NULL DEFAULT ""',
        'verification' => 'VARCHAR(16) NOT NULL DEFAULT ""',
        'vies_status' => 'VARCHAR(16) NOT NULL DEFAULT ""',
        'vies_name' => 'VARCHAR(255) NOT NULL DEFAULT ""',
        'vies_address' => 'VARCHAR(512) NOT NULL DEFAULT ""',
        'vies_request' => 'VARCHAR(64) NOT NULL DEFAULT ""',
        'vies_date' => 'DATETIME NULL DEFAULT NULL',
        'document' => 'VARCHAR(64) NOT NULL DEFAULT ""',
        'document_mime' => 'VARCHAR(64) NOT NULL DEFAULT ""',
        'document_deleted' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
        'date_decision' => 'DATETIME NULL DEFAULT NULL',
    ];

    /** Columnas añadidas en 0.3.0 (datos del distribuidor y solicitud para serlo). */
    private const COLUMNS_0_3 = [
        'business_type' => 'VARCHAR(16) NOT NULL DEFAULT ""',
        'business_other' => 'VARCHAR(100) NOT NULL DEFAULT ""',
        'address_street' => 'VARCHAR(128) NOT NULL DEFAULT ""',
        'address_postcode' => 'VARCHAR(12) NOT NULL DEFAULT ""',
        'address_city' => 'VARCHAR(64) NOT NULL DEFAULT ""',
        'address_country' => 'CHAR(2) NOT NULL DEFAULT ""',
        'contact_name' => 'VARCHAR(100) NOT NULL DEFAULT ""',
        'contact_phone' => 'VARCHAR(32) NOT NULL DEFAULT ""',
        'sales_area' => 'VARCHAR(255) NOT NULL DEFAULT ""',
        'motivation' => 'TEXT NULL',
        'note' => 'TEXT NULL',
    ];

    public function isCandidate(): bool
    {
        return $this->type === self::CANDIDATE;
    }

    /** Última solicitud del cliente, o null si no ha pedido nunca la cuenta profesional. */
    public static function forCustomer(int $idCustomer): ?self
    {
        $id = (int) Db::getInstance()->getValue(
            'SELECT `id_zementpro_request` FROM `' . _DB_PREFIX_ . 'zementpro_request`
             WHERE `id_customer` = ' . $idCustomer . ' ORDER BY `id_zementpro_request` DESC'
        );

        return $id ? new self($id) : null;
    }

    /**
     * Solicitudes con documento todavía en disco: las de un cliente, o las que llevan más de
     * $days días en revisión.
     *
     * @return self[]
     */
    public static function withDocument(?int $idCustomer = null, ?int $days = null): array
    {
        $where = '`document` != ""';
        if ($idCustomer !== null) {
            $where .= ' AND `id_customer` = ' . $idCustomer;
        }
        if ($days !== null) {
            $where .= ' AND `status` = "' . self::PENDING . '" AND `date_add` < DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)';
        }
        $ids = Db::getInstance()->executeS(
            'SELECT `id_zementpro_request` FROM `' . _DB_PREFIX_ . 'zementpro_request` WHERE ' . $where
        ) ?: [];

        return array_map(fn (array $row): self => new self((int) $row['id_zementpro_request']), $ids);
    }

    public static function createTable(): bool
    {
        $db = Db::getInstance();
        $ok = $db->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'zementpro_request` (
                `id_zementpro_request` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_customer` INT UNSIGNED NOT NULL,
                `type` VARCHAR(16) NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT "pending",
                `id_employee` INT UNSIGNED NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_zementpro_request`),
                KEY `id_customer` (`id_customer`),
                KEY `status` (`status`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        ) && $db->execute(
            // Consultas a VIES desde el formulario: límite por IP (hash, no la IP en claro).
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'zementpro_vat_check` (
                `id_zementpro_vat_check` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `ip_hash` CHAR(64) NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_zementpro_vat_check`),
                KEY `ip_date` (`ip_hash`, `date_add`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );

        return $ok && self::migrate();
    }

    /** Añade las columnas que falten (idempotente: se puede repetir sin perder datos). */
    public static function migrate(): bool
    {
        $db = Db::getInstance();
        $table = _DB_PREFIX_ . 'zementpro_request';
        $existing = array_column($db->executeS('SHOW COLUMNS FROM `' . $table . '`') ?: [], 'Field');
        $previous = 'id_employee';
        foreach (self::COLUMNS_0_2 + self::COLUMNS_0_3 as $column => $sql) {
            if (!in_array($column, $existing, true)
                && !$db->execute('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $sql . ' AFTER `' . $previous . '`')) {
                return false;
            }
            $previous = $column;
        }

        return true;
    }
}
