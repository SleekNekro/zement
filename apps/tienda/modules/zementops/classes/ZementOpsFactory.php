<?php

/**
 * Relación con fabricación (Satine Factory, especificación del 16/12/2026, paso 05).
 *
 * - send(): pedido de fabricación + albarán de carga en PDF por correo, con un enlace secreto
 *   nuevo (/module/zementops/satine?t=…) para confirmar recibido, carga y salida. Sin precios ni
 *   datos que Satine no necesite. Reenviar anula el enlace anterior. Un albarán rectificado lo
 *   dice en el asunto y en el texto, con el número del que sustituye.
 * - Avisos internos (a la dirección de la tienda): carga con diferencias y fallos de envío.
 * - Aviso a Satine si un pedido que ya tiene se cancela.
 *
 * Los correos de este archivo son internos y van en español (mails/es/).
 */

declare(strict_types=1);

require_once __DIR__ . '/ZementOpsDelivery.php';
require_once __DIR__ . '/ZementOpsDeliveryPdf.php';
require_once __DIR__ . '/ZementOpsLog.php';

final class ZementOpsFactory
{
    /** Correo de Satine (lo guarda setup-ops.php desde config/company.php → factory). */
    public const CONFIG_EMAIL = 'ZEMENTOPS_FACTORY_EMAIL';
    public const CONFIG_NAME = 'ZEMENTOPS_FACTORY_NAME';

    /**
     * Envía (o reenvía) el pedido a Satine con un enlace nuevo.
     *
     * @return bool true si el correo ha salido
     */
    public static function send(int $idOrder): bool
    {
        $delivery = ZementOpsDelivery::forOrder($idOrder) ?? throw new RuntimeException('El pedido no tiene albarán.');
        $email = (string) Configuration::get(self::CONFIG_EMAIL);
        if (!Validate::isEmail($email)) {
            ZementOpsDelivery::recordSend($delivery, false, 'falta el correo de fabricación (config/company.php → factory, y pnpm tienda:ops).');
            self::alert($idOrder, 'Albarán sin enviar a fabricación', 'El albarán ' . $delivery['number'] . ' está generado, pero falta el correo de fabricación.');

            return false;
        }

        $token = ZementOpsDelivery::issueToken((int) $delivery['id_zementops_delivery']);
        $order = new Order($idOrder);
        $address = new Address((int) $order->id_address_delivery);
        $lines = array_map(
            static fn (array $line): string => '· ' . (int) $line['quantity_ordered'] . ' × ' . $line['name'] . ($line['reference'] !== '' ? ' (' . $line['reference'] . ')' : ''),
            ZementOpsDelivery::lines((int) $delivery['id_zementops_delivery'])
        );
        $e = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $replaced = $delivery['replaces_id'] ? ZementOpsDelivery::find((int) $delivery['replaces_id']) : null;
        if ($replaced !== null) {
            $subject = 'Albarán RECTIFICADO ' . $delivery['number'] . ' (sustituye al ' . $replaced['number'] . ') · pedido ' . $order->reference;
            $intro = 'El albarán ' . $replaced['number'] . ' del pedido ' . $order->reference . ' queda anulado (' . $replaced['void_reason'] . '). Preparadlo con este, el ' . $delivery['number'] . ' (en PDF, adjunto), y usad solo el enlace de este correo.';
        } else {
            $subject = 'Pedido de fabricación ' . $order->reference . ' · albarán ' . $delivery['number'];
            $intro = 'Tenéis un pedido nuevo para preparar: ' . $order->reference . ', albarán de carga ' . $delivery['number'] . ' (en PDF, adjunto).';
        }

        $sent = self::mail('zementops_factory', $subject, [
            '{intro_html}' => $e($intro),
            '{intro_txt}' => $intro,
            '{factory_name}' => $e((string) Configuration::get(self::CONFIG_NAME) ?: 'equipo'),
            '{order_reference}' => $e((string) $order->reference),
            '{delivery_number}' => $e((string) $delivery['number']),
            '{destination}' => $e(trim($address->postcode . ' ' . $address->city . ', ' . Country::getNameById((int) Configuration::get('PS_LANG_DEFAULT'), (int) $address->id_country))),
            '{lines_html}' => implode('<br>', array_map($e, $lines)),
            '{lines_txt}' => implode("\n", $lines),
            '{link}' => $e(self::link($token)),
        ], $email, [
            'content' => ZementOpsDeliveryPdf::render($delivery, 'es'),
            'name' => ZementOpsDeliveryPdf::fileName($delivery),
            'mime' => 'application/pdf',
        ]);
        ZementOpsDelivery::recordSend($delivery, $sent, $sent ? '' : 'el servidor de correo no lo ha aceptado.');
        if (!$sent) {
            self::alert($idOrder, 'Albarán sin enviar a fabricación', 'No se pudo enviar el albarán ' . $delivery['number'] . ' a fabricación. Reinténtalo desde la ficha del pedido.');
        }

        return $sent;
    }

    /** Un pedido que Satine ya tenía se ha cancelado: que no lo prepare. */
    public static function notifyCancelled(int $idOrder): void
    {
        $delivery = ZementOpsDelivery::forOrder($idOrder);
        $email = (string) Configuration::get(self::CONFIG_EMAIL);
        if ($delivery === null || $delivery['sent_at'] === null || $delivery['validated_at'] !== null || !Validate::isEmail($email)) {
            return;
        }
        $order = new Order($idOrder);
        $sent = self::mail('zementops_factory_cancel', 'CANCELADO: pedido ' . $order->reference . ' · albarán ' . $delivery['number'], [
            '{factory_name}' => htmlspecialchars((string) Configuration::get(self::CONFIG_NAME) ?: 'equipo', ENT_QUOTES, 'UTF-8'),
            '{order_reference}' => htmlspecialchars((string) $order->reference, ENT_QUOTES, 'UTF-8'),
            '{delivery_number}' => htmlspecialchars((string) $delivery['number'], ENT_QUOTES, 'UTF-8'),
        ], $email);
        ZementOpsLog::add($idOrder, ZementOpsStatus::DELIVERY, $sent ? 'Aviso de cancelación enviado a Satine.' : 'No se pudo avisar a Satine de la cancelación: llámales.', 0);
    }

    /** Aviso interno a la dirección de la tienda. */
    public static function alert(int $idOrder, string $title, string $message): void
    {
        $order = new Order($idOrder);
        self::mail('zementops_alert', $title . ' · pedido ' . $order->reference, [
            '{title}' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
            '{message}' => htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
            '{order_reference}' => htmlspecialchars((string) $order->reference, ENT_QUOTES, 'UTF-8'),
            '{panel_hint}' => 'En el panel: Pedidos → Circuito de pedidos → pedido ' . htmlspecialchars((string) $order->reference, ENT_QUOTES, 'UTF-8') . '.',
        ], (string) Configuration::get('PS_SHOP_EMAIL'));
    }

    /**
     * Correo interno a la tienda con una plantilla del módulo.
     *
     * @param array<string, string> $vars
     */
    public static function internalMail(string $template, string $subject, array $vars): bool
    {
        return self::mail($template, $subject, $vars, (string) Configuration::get('PS_SHOP_EMAIL'));
    }

    public static function link(string $token): string
    {
        return Context::getContext()->link->getModuleLink('zementops', 'satine', ['t' => $token], true, (int) Language::getIdByIso('es') ?: null);
    }

    /**
     * @param array<string, string> $vars
     * @param array{content: string, name: string, mime: string}|null $attachment
     */
    private static function mail(string $template, string $subject, array $vars, string $to, ?array $attachment = null): bool
    {
        if (!Validate::isEmail($to)) {
            return false;
        }
        $idLang = (int) Language::getIdByIso('es') ?: (int) Configuration::get('PS_LANG_DEFAULT');

        return (bool) Mail::send(
            $idLang,
            $template,
            $subject,
            $vars,
            $to,
            null,
            null,
            null,
            $attachment,
            null,
            _PS_MODULE_DIR_ . 'zementops/mails/',
            false,
            null,
            null,
            (string) Configuration::get('PS_SHOP_EMAIL') ?: null
        );
    }
}
