<?php

/**
 * Albarán de carga de cada pedido autorizado (especificación del 16/12/2026, pasos 04 a 07).
 *
 * - Uno vigente por pedido (clave única `active_order`, que vale el id del pedido mientras el
 *   albarán está vigente y NULL cuando se anula): al autorizar se crea con número propio
 *   (AC<año>-<n.º>), la foto de las líneas del pedido y el peso estimado.
 * - Rectificar: se anula el vigente con motivo (no se borra) y se emite otro con número nuevo y las
 *   líneas del pedido tal y como estén ahora, que vuelve a Satine.
 * - Satine lo trabaja desde un enlace secreto (ZementOpsFactory): recibido, carga preparada con
 *   las cantidades reales, bultos y peso, y salida con el albarán firmado.
 * - La salida se valida sola si la carga cuadra con el pedido; si no, la valida Administración u
 *   Operaciones en el panel. Al validarla, el pedido de PrestaShop pasa a «Enviado».
 *
 * Como en el resto del circuito, cada paso es un UPDATE condicionado al estado de partida: un doble
 * clic o dos personas a la vez no lo repiten. Nada se borra.
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementOpsDeliveryRules.php';
require_once __DIR__ . '/ZementOpsLog.php';
require_once __DIR__ . '/ZementOpsOperations.php';
require_once __DIR__ . '/ZementOpsStatus.php';

final class ZementOpsDelivery
{
    public const TABLE = 'zementops_delivery';
    public const LINES = 'zementops_delivery_line';
    public const SEQUENCES = 'zementops_sequence';

    public static function createTables(): void
    {
        $db = Db::getInstance();
        $engine = _MYSQL_ENGINE_;
        $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . "` (
            `id_zementops_delivery` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_order` INT UNSIGNED NOT NULL,
            `number` VARCHAR(20) NOT NULL,
            `token_hash` CHAR(64) NOT NULL DEFAULT '',
            `estimated_weight` DECIMAL(10,2) NOT NULL DEFAULT 0,
            `packages` INT UNSIGNED NULL,
            `weight` DECIMAL(10,2) NULL,
            `difference` TEXT NULL,
            `tracking_number` VARCHAR(64) NOT NULL DEFAULT '',
            `shipped_on` DATE NULL,
            `signed_file` VARCHAR(100) NOT NULL DEFAULT '',
            `signed_name` VARCHAR(255) NOT NULL DEFAULT '',
            `send_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
            `send_error` VARCHAR(255) NOT NULL DEFAULT '',
            `sent_at` DATETIME NULL,
            `received_at` DATETIME NULL,
            `prepared_at` DATETIME NULL,
            `signed_at` DATETIME NULL,
            `validated_by` INT UNSIGNED NOT NULL DEFAULT 0,
            `validated_at` DATETIME NULL,
            `active_order` INT UNSIGNED NULL,
            `replaces_id` INT UNSIGNED NULL,
            `void_reason` VARCHAR(255) NOT NULL DEFAULT '',
            `voided_by` INT UNSIGNED NOT NULL DEFAULT 0,
            `voided_at` DATETIME NULL,
            `reminded_on` DATE NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_zementops_delivery`),
            UNIQUE KEY `active_order` (`active_order`),
            UNIQUE KEY `number` (`number`),
            KEY `id_order` (`id_order`),
            KEY `token_hash` (`token_hash`)
        ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4");
        self::migrate();
        $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::LINES . "` (
            `id_zementops_delivery_line` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_zementops_delivery` INT UNSIGNED NOT NULL,
            `id_order_detail` INT UNSIGNED NOT NULL,
            `reference` VARCHAR(64) NOT NULL DEFAULT '',
            `name` VARCHAR(255) NOT NULL,
            `quantity_ordered` INT UNSIGNED NOT NULL,
            `quantity_prepared` INT UNSIGNED NULL,
            `weight` DECIMAL(10,3) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id_zementops_delivery_line`),
            UNIQUE KEY `detail` (`id_zementops_delivery`, `id_order_detail`)
        ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4");
        $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::SEQUENCES . "` (
            `name` VARCHAR(16) NOT NULL,
            `year` SMALLINT UNSIGNED NOT NULL,
            `value` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`name`, `year`)
        ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Tablas de la primera versión de la fase 3b (un albarán por pedido, sin rectificar): añade
     * las columnas nuevas y cambia la clave única de id_order a active_order.
     */
    private static function migrate(): void
    {
        $db = Db::getInstance();
        $table = '`' . _DB_PREFIX_ . self::TABLE . '`';
        $columns = array_column($db->executeS('SHOW COLUMNS FROM ' . $table) ?: [], 'Field');
        $add = [
            'active_order' => 'INT UNSIGNED NULL',
            'replaces_id' => 'INT UNSIGNED NULL',
            'void_reason' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'voided_by' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'voided_at' => 'DATETIME NULL',
            'reminded_on' => 'DATE NULL',
        ];
        foreach ($add as $column => $definition) {
            if (!in_array($column, $columns, true)) {
                $db->execute('ALTER TABLE ' . $table . ' ADD `' . $column . '` ' . $definition . ' AFTER `validated_at`');
            }
        }
        $indexes = $db->executeS('SHOW INDEX FROM ' . $table) ?: [];
        $byName = [];
        foreach ($indexes as $index) {
            $byName[$index['Key_name']] = (int) $index['Non_unique'] === 0;
        }
        if (($byName['id_order'] ?? false) === true) {
            $db->execute('ALTER TABLE ' . $table . ' DROP INDEX `id_order`, ADD KEY `id_order` (`id_order`)');
        }
        if (!isset($byName['active_order'])) {
            $db->execute('UPDATE ' . $table . ' SET active_order = id_order WHERE voided_at IS NULL');
            $db->execute('ALTER TABLE ' . $table . ' ADD UNIQUE KEY `active_order` (`active_order`)');
        }
    }

    /**
     * Crea el albarán vigente de un pedido autorizado (uno solo a la vez).
     *
     * @param int $replacesId albarán anulado al que rectifica (0 si es el primero)
     *
     * @return array<string, mixed>|null el albarán creado ahora, o null si ya había uno vigente
     */
    public static function create(int $idOrder, int $replacesId = 0): ?array
    {
        $order = new Order($idOrder);
        if (!Validate::isLoadedObject($order)) {
            throw new RuntimeException('Pedido no encontrado.');
        }
        if (self::forOrder($idOrder) !== null) {
            return null;
        }

        $details = $order->getProductsDetail();
        $weight = 0.0;
        foreach ($details as $detail) {
            $weight += (float) $detail['product_weight'] * (int) $detail['product_quantity'];
        }
        $year = (int) date('Y');
        $created = Db::getInstance()->insert(self::TABLE, [
            'id_order' => $idOrder,
            'active_order' => $idOrder,
            'replaces_id' => $replacesId > 0 ? $replacesId : null,
            'number' => pSQL(ZementOpsDeliveryRules::number($year, self::nextSequence('delivery', $year))),
            'estimated_weight' => round($weight, 2),
            'date_add' => date('Y-m-d H:i:s'),
        ], true, true, Db::INSERT_IGNORE) && Db::getInstance()->Affected_Rows() > 0;
        if (!$created) {
            return null;
        }

        $delivery = self::forOrder($idOrder) ?? throw new RuntimeException('No se pudo crear el albarán.');
        foreach ($details as $detail) {
            Db::getInstance()->insert(self::LINES, [
                'id_zementops_delivery' => (int) $delivery['id_zementops_delivery'],
                'id_order_detail' => (int) $detail['id_order_detail'],
                'reference' => pSQL((string) $detail['product_reference']),
                'name' => pSQL(mb_substr((string) $detail['product_name'], 0, 255)),
                'quantity_ordered' => (int) $detail['product_quantity'],
                'weight' => (float) $detail['product_weight'],
            ], false, true, Db::INSERT_IGNORE);
        }
        $replaced = $replacesId > 0 ? self::find($replacesId) : null;
        ZementOpsOperations::move($idOrder, ZementOpsStatus::DELIVERY, [ZementOpsStatus::DELIVERY_NONE, ZementOpsStatus::DELIVERY_VOIDED], ZementOpsStatus::DELIVERY_GENERATED, 0, 'Albarán de carga ' . $delivery['number'] . ' generado' . ($replaced !== null ? ' (rectifica al ' . $replaced['number'] . ')' : '') . '.');

        return $delivery;
    }

    /**
     * Rectifica el albarán vigente: lo anula con motivo y emite otro con las líneas actuales del
     * pedido (corrígelo antes en PrestaShop si cambian productos o cantidades). El pedido vuelve a
     * «Autorizado» hasta que el nuevo llegue a Satine.
     *
     * @return array<string, mixed> el albarán nuevo
     */
    public static function rectify(int $idOrder, string $reason, int $idEmployee): array
    {
        $current = self::forOrder($idOrder);
        $operation = ZementOpsOperations::get($idOrder);
        $blocker = ZementOpsDeliveryRules::rectifyBlocker(
            $current !== null,
            $current !== null && $current['validated_at'] !== null,
            $operation === null || $operation['order_status'] === ZementOpsStatus::ORDER_CANCELLED,
            $reason
        );
        if ($blocker !== null) {
            throw new RuntimeException($blocker);
        }
        Db::getInstance()->update(self::TABLE, [
            'active_order' => null,
            'void_reason' => pSQL(mb_substr(trim($reason), 0, 255)),
            'voided_by' => $idEmployee,
            'voided_at' => date('Y-m-d H:i:s'),
        ], 'id_zementops_delivery = ' . (int) $current['id_zementops_delivery'] . ' AND active_order IS NOT NULL AND validated_at IS NULL', 0, true);
        if (Db::getInstance()->Affected_Rows() < 1) {
            throw new RuntimeException('El albarán ha cambiado mientras tanto: vuelve a cargar la página.');
        }
        ZementOpsOperations::move($idOrder, ZementOpsStatus::DELIVERY, [ZementOpsStatus::DELIVERY_GENERATED, ZementOpsStatus::DELIVERY_SENT], ZementOpsStatus::DELIVERY_VOIDED, $idEmployee, 'Albarán ' . $current['number'] . ' anulado para rectificarlo: ' . trim($reason));
        ZementOpsOperations::move($idOrder, ZementOpsStatus::ORDER, [ZementOpsStatus::ORDER_SENT_TO_FACTORY, ZementOpsStatus::ORDER_IN_PREPARATION, ZementOpsStatus::ORDER_LOAD_CONFIRMED], ZementOpsStatus::ORDER_AUTHORIZED, $idEmployee, 'Vuelve a fabricación con el albarán rectificado.');

        return self::create($idOrder, (int) $current['id_zementops_delivery']) ?? throw new RuntimeException('No se pudo emitir el albarán rectificado.');
    }

    /** @return array<string, string>|null albarán vigente del pedido */
    public static function forOrder(int $idOrder): ?array
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE active_order = ' . $idOrder);

        return $row ?: null;
    }

    /** @return array<string, string>|null */
    public static function find(int $idDelivery): ?array
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_zementops_delivery = ' . $idDelivery);

        return $row ?: null;
    }

    /** @return list<array<string, string>> albaranes anulados del pedido, del más reciente al más antiguo */
    public static function voided(int $idOrder): array
    {
        return Db::getInstance()->executeS(
            'SELECT d.*, CONCAT(e.firstname, \' \', e.lastname) AS employee FROM `' . _DB_PREFIX_ . self::TABLE . '` d
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = d.voided_by
            WHERE d.id_order = ' . $idOrder . ' AND d.voided_at IS NOT NULL ORDER BY d.voided_at DESC'
        ) ?: [];
    }

    /** @return list<array<string, string>> albaranes vigentes sin la salida validada, de pedidos sin cancelar */
    public static function open(): array
    {
        return Db::getInstance()->executeS(
            'SELECT d.*, o.reference FROM `' . _DB_PREFIX_ . self::TABLE . '` d
            JOIN `' . _DB_PREFIX_ . ZementOpsOperations::TABLE . '` op ON op.id_order = d.id_order
            JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = d.id_order
            WHERE d.active_order IS NOT NULL AND d.validated_at IS NULL AND op.order_status <> \'' . ZementOpsStatus::ORDER_CANCELLED . '\'
            ORDER BY d.id_order'
        ) ?: [];
    }

    public static function markReminded(int $idDelivery, string $today): void
    {
        Db::getInstance()->update(self::TABLE, ['reminded_on' => pSQL($today)], 'id_zementops_delivery = ' . $idDelivery);
    }

    /** @return array<string, string>|null */
    public static function forToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE token_hash = \'' . pSQL(self::hash($token)) . '\'');

        return $row && hash_equals((string) $row['token_hash'], self::hash($token)) ? $row : null;
    }

    /** @return list<array<string, string>> */
    public static function lines(int $idDelivery): array
    {
        return Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . self::LINES . '` WHERE id_zementops_delivery = ' . $idDelivery . ' ORDER BY id_zementops_delivery_line'
        ) ?: [];
    }

    /**
     * Enlace nuevo para Satine: guarda solo su huella y anula el anterior.
     *
     * @return string el código en claro (va en el enlace del correo, no se guarda)
     */
    public static function issueToken(int $idDelivery): string
    {
        $token = bin2hex(random_bytes(32));
        Db::getInstance()->update(self::TABLE, ['token_hash' => pSQL(self::hash($token))], 'id_zementops_delivery = ' . $idDelivery);

        return $token;
    }

    /** Resultado del envío a Satine: la primera vez que sale bien, el pedido pasa a fabricación. */
    public static function recordSend(array $delivery, bool $isSent, string $error): void
    {
        $id = (int) $delivery['id_zementops_delivery'];
        $idOrder = (int) $delivery['id_order'];
        Db::getInstance()->execute('UPDATE `' . _DB_PREFIX_ . self::TABLE . '` SET send_attempts = send_attempts + 1, send_error = \'' . pSQL(mb_substr($error, 0, 255)) . '\''
            . ($isSent ? ', sent_at = IFNULL(sent_at, NOW())' : '') . ' WHERE id_zementops_delivery = ' . $id);
        if (!$isSent) {
            ZementOpsLog::add($idOrder, ZementOpsStatus::DELIVERY, 'No se pudo enviar el albarán ' . $delivery['number'] . ' a fabricación: ' . $error . ' Reinténtalo desde la ficha.', 0);

            return;
        }
        $isFirst = ZementOpsOperations::move($idOrder, ZementOpsStatus::DELIVERY, [ZementOpsStatus::DELIVERY_GENERATED], ZementOpsStatus::DELIVERY_SENT, 0, 'Pedido de fabricación y albarán ' . $delivery['number'] . ' enviados a Satine.');
        if (!$isFirst) {
            ZementOpsLog::add($idOrder, ZementOpsStatus::DELIVERY, 'Albarán ' . $delivery['number'] . ' reenviado a Satine con un enlace nuevo.', 0);

            return;
        }
        ZementOpsOperations::move($idOrder, ZementOpsStatus::ORDER, [ZementOpsStatus::ORDER_AUTHORIZED], ZementOpsStatus::ORDER_SENT_TO_FACTORY, 0, 'Enviado a fabricación.');
        // Para el cliente, su pedido ya está en preparación: correo con el albarán adjunto.
        self::setNativeState($idOrder, (int) Configuration::get('PS_OS_PREPARATION'));
    }

    /** Satine confirma que tiene el pedido. */
    public static function markReceived(array $delivery): bool
    {
        $id = (int) $delivery['id_zementops_delivery'];
        Db::getInstance()->update(self::TABLE, ['received_at' => date('Y-m-d H:i:s')], 'id_zementops_delivery = ' . $id . ' AND received_at IS NULL AND active_order IS NOT NULL');
        if (Db::getInstance()->Affected_Rows() < 1) {
            return false;
        }
        ZementOpsOperations::move((int) $delivery['id_order'], ZementOpsStatus::ORDER, [ZementOpsStatus::ORDER_AUTHORIZED, ZementOpsStatus::ORDER_SENT_TO_FACTORY], ZementOpsStatus::ORDER_IN_PREPARATION, 0, 'Satine confirma que ha recibido el pedido (enlace).');

        return true;
    }

    /**
     * Satine confirma la carga: cantidades reales, bultos y peso.
     *
     * @param array<int, int> $prepared id de línea => cantidad preparada
     *
     * @return list<string> diferencias con el pedido (vacía si cuadra)
     */
    public static function markPrepared(array $delivery, array $prepared, int $packages, float $weight): array
    {
        $id = (int) $delivery['id_zementops_delivery'];
        $idOrder = (int) $delivery['id_order'];
        $lines = self::lines($id);
        $compare = [];
        foreach ($lines as $line) {
            $lineId = (int) $line['id_zementops_delivery_line'];
            if (!isset($prepared[$lineId])) {
                throw new RuntimeException('Falta la cantidad preparada de «' . $line['name'] . '».');
            }
            $compare[] = ['reference' => $line['reference'], 'name' => $line['name'], 'ordered' => (int) $line['quantity_ordered'], 'prepared' => $prepared[$lineId]];
        }
        $differences = ZementOpsDeliveryRules::differences($compare);

        Db::getInstance()->update(self::TABLE, [
            'packages' => $packages,
            'weight' => $weight,
            'difference' => pSQL(implode("\n", $differences)),
            'prepared_at' => date('Y-m-d H:i:s'),
        ], 'id_zementops_delivery = ' . $id . ' AND received_at IS NOT NULL AND prepared_at IS NULL AND active_order IS NOT NULL');
        if (Db::getInstance()->Affected_Rows() < 1) {
            throw new RuntimeException('La carga ya estaba confirmada.');
        }
        foreach ($lines as $line) {
            Db::getInstance()->update(self::LINES, ['quantity_prepared' => $prepared[(int) $line['id_zementops_delivery_line']]], 'id_zementops_delivery_line = ' . (int) $line['id_zementops_delivery_line']);
        }
        ZementOpsOperations::move($idOrder, ZementOpsStatus::ORDER, [ZementOpsStatus::ORDER_SENT_TO_FACTORY, ZementOpsStatus::ORDER_IN_PREPARATION], ZementOpsStatus::ORDER_LOAD_CONFIRMED, 0, 'Satine confirma la carga: ' . $packages . ' bultos, ' . number_format($weight, 2, ',', '.') . ' kg.');
        if ($differences !== []) {
            ZementOpsLog::add($idOrder, 'system', 'Aviso a administración: la carga no coincide con el pedido. ' . implode('; ', $differences) . '. Ajusta el pedido y valida la salida a mano.', 0);
        }

        return $differences;
    }

    /**
     * Satine sube el albarán firmado y la fecha de salida. Si la carga cuadra, la salida se
     * valida sola.
     *
     * @param array{file: string, name: string} $signed
     *
     * @return bool true si la salida ha quedado validada
     */
    public static function markShipped(array $delivery, array $signed, string $shippedOn, string $tracking): bool
    {
        $id = (int) $delivery['id_zementops_delivery'];
        Db::getInstance()->update(self::TABLE, [
            'signed_file' => pSQL($signed['file']),
            'signed_name' => pSQL($signed['name']),
            'shipped_on' => pSQL($shippedOn),
            'tracking_number' => pSQL(mb_substr($tracking, 0, 64)),
            'signed_at' => date('Y-m-d H:i:s'),
        ], 'id_zementops_delivery = ' . $id . ' AND prepared_at IS NOT NULL AND signed_at IS NULL AND active_order IS NOT NULL');
        if (Db::getInstance()->Affected_Rows() < 1) {
            throw new RuntimeException('El albarán firmado ya estaba subido.');
        }
        ZementOpsLog::add((int) $delivery['id_order'], ZementOpsStatus::DELIVERY, 'Satine sube el albarán firmado (salida el ' . Tools::displayDate($shippedOn) . ($tracking !== '' ? ', seguimiento ' . $tracking : '') . ').', 0);

        if (trim((string) $delivery['difference']) !== '') {
            return false;
        }

        return self::validateShipment($id, 0, 'Salida validada sola: la carga coincide con el pedido.');
    }

    /**
     * Valida la salida: albarán firmado, pedido expedido y pedido de PrestaShop «Enviado» (con el
     * número de seguimiento y el correo al cliente, que lleva el albarán firmado).
     */
    public static function validateShipment(int $idDelivery, int $idEmployee, string $message): bool
    {
        $delivery = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_zementops_delivery = ' . $idDelivery);
        if (!$delivery || $delivery['signed_at'] === null) {
            throw new RuntimeException('Falta el albarán firmado.');
        }
        $operation = ZementOpsOperations::get((int) $delivery['id_order']);
        if ($operation === null || $operation['order_status'] === ZementOpsStatus::ORDER_CANCELLED) {
            throw new RuntimeException('El pedido está cancelado.');
        }
        Db::getInstance()->update(self::TABLE, [
            'validated_by' => $idEmployee,
            'validated_at' => date('Y-m-d H:i:s'),
        ], 'id_zementops_delivery = ' . $idDelivery . ' AND validated_at IS NULL AND active_order IS NOT NULL');
        if (Db::getInstance()->Affected_Rows() < 1) {
            return false;
        }
        $idOrder = (int) $delivery['id_order'];
        ZementOpsOperations::move($idOrder, ZementOpsStatus::DELIVERY, [ZementOpsStatus::DELIVERY_GENERATED, ZementOpsStatus::DELIVERY_SENT], ZementOpsStatus::DELIVERY_SIGNED, $idEmployee, $message);
        ZementOpsOperations::move($idOrder, ZementOpsStatus::ORDER, [ZementOpsStatus::ORDER_SENT_TO_FACTORY, ZementOpsStatus::ORDER_IN_PREPARATION, ZementOpsStatus::ORDER_LOAD_CONFIRMED], ZementOpsStatus::ORDER_SHIPPED, $idEmployee, 'Expedido el ' . Tools::displayDate((string) $delivery['shipped_on']) . '.');

        if ((string) $delivery['tracking_number'] !== '') {
            self::setTracking($idOrder, (string) $delivery['tracking_number']);
        }
        self::setNativeState($idOrder, (int) Configuration::get('PS_OS_SHIPPING'), $idEmployee);

        return true;
    }

    public static function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.') . ' €';
    }

    private static function hash(string $token): string
    {
        return hash_hmac('sha256', $token, _COOKIE_KEY_);
    }

    /** Siguiente número de una serie anual, sin huecos por dos peticiones a la vez. */
    private static function nextSequence(string $name, int $year): int
    {
        $db = Db::getInstance();
        $db->execute('INSERT INTO `' . _DB_PREFIX_ . self::SEQUENCES . '` (`name`, `year`, `value`) VALUES (\'' . pSQL($name) . '\', ' . $year . ', LAST_INSERT_ID(1))
            ON DUPLICATE KEY UPDATE `value` = LAST_INSERT_ID(`value` + 1)');

        return (int) $db->getValue('SELECT LAST_INSERT_ID()');
    }

    /** Pone el pedido de PrestaShop en un estado (con su correo) si aún no ha pasado por él. */
    private static function setNativeState(int $idOrder, int $idState, int $idEmployee = 0): void
    {
        $order = new Order($idOrder);
        if (!Validate::isLoadedObject($order) || $idState <= 0) {
            return;
        }
        $current = (int) $order->getCurrentState();
        if ($current === $idState || $current === (int) Configuration::get('PS_OS_CANCELED') || $order->getHistory((int) $order->id_lang, $idState)) {
            return;
        }
        $order->setCurrentState($idState, $idEmployee);
    }

    private static function setTracking(int $idOrder, string $tracking): void
    {
        $order = new Order($idOrder);
        $idOrderCarrier = (int) $order->getIdOrderCarrier();
        if ($idOrderCarrier > 0) {
            $orderCarrier = new OrderCarrier($idOrderCarrier);
            $orderCarrier->tracking_number = pSQL($tracking);
            $orderCarrier->update();
        }
        $order->shipping_number = pSQL($tracking);
        $order->update();
    }
}
