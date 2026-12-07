<?php

/**
 * Correo de la tienda LOCAL al buzón de pruebas (Mailpit, infra/docker/docker-compose.yml):
 * pedidos, altas, fichas técnicas y presupuestos llegan a http://localhost:8025 y no salen a nadie.
 *
 * Solo con el modo desarrollo de PrestaShop (el de Docker): en producción el correo se configura
 * en el panel con el SMTP de IONOS (apps/tienda/config/README.md → Correo de la tienda).
 *
 * Uso: pnpm tienda:mail
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';

if (!_PS_MODE_DEV_) {
    fwrite(STDERR, "Solo para la tienda local (modo desarrollo). No se ha cambiado nada.\n");
    exit(1);
}

Configuration::updateValue('PS_MAIL_METHOD', Mail::METHOD_SMTP);
Configuration::updateValue('PS_MAIL_SERVER', 'mailpit');
Configuration::updateValue('PS_MAIL_SMTP_PORT', 1025);
Configuration::updateValue('PS_MAIL_SMTP_ENCRYPTION', 'off');
Configuration::updateValue('PS_MAIL_USER', '');
Configuration::updateValue('PS_MAIL_PASSWD', '');

echo "· Correo de la tienda → Mailpit (mailpit:1025). Bandeja: http://localhost:8025\n";
