<?php

/**
 * Página de Satine para un pedido: /module/zementops/satine?t=<código del correo>.
 *
 * Sin usuario ni contraseña: el código (64 caracteres al azar, solo se guarda su huella) es la
 * llave, y solo abre ese pedido, sin precios ni datos del cliente que no hagan falta para cargar.
 * Tres pasos en orden (ZementOpsDeliveryRules::nextStep): recibido, carga preparada y salida con el
 * albarán firmado. Funciona sin JavaScript y desde el móvil (la foto del albarán vale).
 *
 * Página propia, fuera del tema de la tienda, con noindex y sin enviar la dirección a otras webs
 * (Referrer-Policy), porque el código va en ella.
 */

declare(strict_types=1);

require_once _PS_MODULE_DIR_ . 'zementops/zementops.php';

class ZementOpsSatineModuleFrontController extends ModuleFrontController
{
    /** @var bool */
    public $auth = false;

    /** @var bool */
    public $ssl = true;

    public function initContent(): void
    {
        $token = (string) Tools::getValue('t');
        $delivery = ZementOpsDelivery::forToken($token);
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: private, no-store');

        if ($delivery === null) {
            http_response_code(404);
            $this->show(['isMissing' => true]);
        }
        $operation = ZementOpsOperations::get((int) $delivery['id_order']);
        $isCancelled = $operation === null || $operation['order_status'] === ZementOpsStatus::ORDER_CANCELLED;
        // Albarán rectificado: el enlace ya no sirve para trabajar, solo dice cuál lo sustituye.
        $isVoided = $delivery['voided_at'] !== null;

        if (Tools::getIsset('pdf')) {
            $this->sendPdf($delivery);
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isCancelled && !$isVoided) {
            try {
                $done = $this->handleStep($delivery);
                Tools::redirect(ZementOpsFactory::link($token) . '&hecho=' . $done);
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
                $delivery = ZementOpsDelivery::forToken($token) ?? $delivery;
            }
        }

        $this->show($this->pageData($delivery, $token, $isCancelled, $isVoided, $error));
    }

    /** @return string paso hecho, para el mensaje tras la redirección */
    private function handleStep(array $delivery): string
    {
        $step = (string) Tools::getValue('step');
        $expected = ZementOpsDeliveryRules::nextStep($delivery['received_at'] !== null, $delivery['prepared_at'] !== null, $delivery['signed_at'] !== null);
        if ($step !== $expected) {
            throw new RuntimeException('Este paso ya estaba hecho. Revisa la página.');
        }

        return match ($step) {
            ZementOpsDeliveryRules::STEP_RECEIVED => $this->stepReceived($delivery),
            ZementOpsDeliveryRules::STEP_LOAD => $this->stepLoad($delivery),
            ZementOpsDeliveryRules::STEP_SHIP => $this->stepShip($delivery),
        };
    }

    private function stepReceived(array $delivery): string
    {
        ZementOpsDelivery::markReceived($delivery);

        return 'recibido';
    }

    private function stepLoad(array $delivery): string
    {
        $prepared = [];
        $quantities = (array) Tools::getValue('qty', []);
        foreach (ZementOpsDelivery::lines((int) $delivery['id_zementops_delivery']) as $line) {
            $id = (int) $line['id_zementops_delivery_line'];
            $quantity = ZementOpsDeliveryRules::quantity((string) ($quantities[$id] ?? ''));
            if ($quantity === null) {
                throw new RuntimeException('Escribe la cantidad preparada de «' . $line['name'] . '» (un número entero).');
            }
            $prepared[$id] = $quantity;
        }
        $packages = ZementOpsDeliveryRules::quantity((string) Tools::getValue('packages'));
        if ($packages === null || $packages < 1) {
            throw new RuntimeException('Escribe cuántos bultos salen (al menos 1).');
        }
        $weight = ZementOpsDeliveryRules::weight((string) Tools::getValue('weight'));
        if ($weight === null || $weight <= 0) {
            throw new RuntimeException('Escribe el peso total en kg (por ejemplo, 42,5).');
        }

        $differences = ZementOpsDelivery::markPrepared($delivery, $prepared, $packages, $weight);
        if ($differences !== []) {
            ZementOpsFactory::alert((int) $delivery['id_order'], 'La carga no coincide con el pedido', 'Satine ha confirmado la carga del albarán ' . $delivery['number'] . ' con diferencias: ' . implode('; ', $differences) . '. Ajusta el pedido y valida la salida a mano cuando llegue el albarán firmado.');
        }

        return 'carga';
    }

    private function stepShip(array $delivery): string
    {
        $shippedOn = (string) Tools::getValue('shipped_on');
        if (!Validate::isDate($shippedOn) || $shippedOn > date('Y-m-d')) {
            throw new RuntimeException('La fecha de salida no es válida (no puede ser futura).');
        }
        $tracking = trim((string) Tools::getValue('tracking'));
        if ($tracking !== '' && !preg_match('/^[A-Za-z0-9 \-\/.]{3,64}$/', $tracking)) {
            throw new RuntimeException('El número de seguimiento solo puede llevar letras, números, espacios y guiones.');
        }
        $signed = ZementOpsFiles::store($_FILES['signed'] ?? [], ZementOpsFiles::SIGNED, 'el albarán firmado');
        if ($signed === null) {
            throw new RuntimeException('Sube la foto o el PDF del albarán firmado.');
        }

        $isValidated = ZementOpsDelivery::markShipped($delivery, $signed, $shippedOn, $tracking);
        if (!$isValidated) {
            ZementOpsFactory::alert((int) $delivery['id_order'], 'Salida pendiente de validar', 'Satine ha subido el albarán firmado ' . $delivery['number'] . ', pero la carga tenía diferencias con el pedido. Revísalo y valida la salida.');
        }

        return 'salida';
    }

    /** @return array<string, mixed> */
    private function pageData(array $delivery, string $token, bool $isCancelled, bool $isVoided, string $error): array
    {
        $order = new Order((int) $delivery['id_order']);
        $address = new Address((int) $order->id_address_delivery);
        $carrier = new Carrier((int) $order->id_carrier, (int) $this->context->language->id);
        $date = static fn (?string $value, bool $withTime = false): string => $value ? (new DateTimeImmutable($value))->format($withTime ? 'd/m/Y H:i' : 'd/m/Y') : '';
        $next = $isCancelled || $isVoided ? null : ZementOpsDeliveryRules::nextStep($delivery['received_at'] !== null, $delivery['prepared_at'] !== null, $delivery['signed_at'] !== null);

        return [
            'isMissing' => false,
            'isCancelled' => $isCancelled,
            'isVoided' => $isVoided,
            'replacement' => $isVoided ? (string) (ZementOpsDelivery::forOrder((int) $delivery['id_order'])['number'] ?? '') : '',
            'error' => $error,
            'done' => (string) Tools::getValue('hecho'),
            'next' => $next,
            'formUrl' => ZementOpsFactory::link($token),
            'pdfUrl' => ZementOpsFactory::link($token) . '&pdf=1',
            'number' => $delivery['number'],
            'orderReference' => (string) $order->reference,
            'deliverTo' => array_values(array_filter([
                trim($address->firstname . ' ' . $address->lastname),
                (string) $address->company,
                trim($address->address1 . ' ' . $address->address2),
                trim($address->postcode . ' ' . $address->city),
                Country::getNameById((int) $this->context->language->id, (int) $address->id_country) ?: '',
            ], static fn (string $line): bool => $line !== '')),
            'phone' => (string) ($address->phone_mobile ?: $address->phone),
            'carrier' => Validate::isLoadedObject($carrier) ? (string) $carrier->name : '',
            'lines' => array_map(static fn (array $line): array => [
                'id' => (int) $line['id_zementops_delivery_line'],
                'name' => $line['name'],
                'reference' => $line['reference'],
                'ordered' => (int) $line['quantity_ordered'],
                'prepared' => $line['quantity_prepared'],
            ], ZementOpsDelivery::lines((int) $delivery['id_zementops_delivery'])),
            'steps' => [
                ['title' => 'Pedido recibido', 'date' => $date($delivery['received_at'], true)],
                ['title' => 'Carga preparada', 'date' => $date($delivery['prepared_at'], true)],
                ['title' => 'Salida con el albarán firmado', 'date' => $date($delivery['signed_at'], true)],
            ],
            'hasPrepared' => $delivery['prepared_at'] !== null,
            'packages' => $delivery['packages'],
            'weight' => $delivery['weight'] !== null ? number_format((float) $delivery['weight'], 2, ',', '.') : '',
            'estimatedWeight' => number_format((float) $delivery['estimated_weight'], 2, ',', '.'),
            'difference' => trim((string) $delivery['difference']),
            'isValidated' => $delivery['validated_at'] !== null,
            'shippedOn' => $date($delivery['shipped_on']),
            'today' => date('Y-m-d'),
            'maxUpload' => preg_replace('/^(\d+)\s*([KMG])$/i', '$1 $2B', (string) ini_get('upload_max_filesize')),
        ];
    }

    /** @param array<string, mixed> $data */
    private function show(array $data): never
    {
        $this->context->smarty->assign([
            'zm' => $data,
            'shopName' => (string) Configuration::get('PS_SHOP_NAME'),
            'cssUrl' => $this->module->getPathUri() . 'views/css/satine.css?v=' . $this->module->version,
        ]);
        header('Content-Type: text/html; charset=utf-8');
        echo $this->context->smarty->fetch('module:zementops/views/templates/front/satine.tpl');
        exit;
    }

    private function sendPdf(array $delivery): never
    {
        $pdf = ZementOpsDeliveryPdf::render($delivery, 'es');
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: inline; filename="' . ZementOpsDeliveryPdf::fileName($delivery) . '"');
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
        exit;
    }
}
