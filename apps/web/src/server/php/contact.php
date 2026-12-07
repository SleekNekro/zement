<?php

declare(strict_types=1);

/*
 * Formulario de contacto de Zement para IONOS (PHP 8.2+, cURL, OpenSSL y mbstring).
 * Validación en servidor, campo trampa, Turnstile, límite de tamaño y de intentos por IP, y envío
 * por SMTP desde el buzón del dominio en IONOS (el mismo correo que usa la tienda).
 * La configuración privada (zement-contact.php) y el contador viven FUERA de la carpeta pública.
 */

function contactReply(int $status, string $message, array $errors = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode(
        [
            'success' => $status === 200,
            'message' => $message,
            'errors' => (object) $errors,
        ],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

/** Máximo 10 intentos por IP cada 10 minutos (contador en disco con bloqueo exclusivo). */
function contactLimit(string $directory, string $address): int
{
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Counter unavailable');
    }
    $file = fopen($directory . '/attempts.json', 'c+');
    if ($file === false) {
        throw new RuntimeException('Counter unavailable');
    }
    try {
        if (!flock($file, LOCK_EX)) {
            throw new RuntimeException('Counter unavailable');
        }
        $stored = stream_get_contents($file);
        $entries = $stored === '' ? [] : json_decode($stored, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($entries)) {
            throw new RuntimeException('Invalid counter');
        }
        $now = time();
        $entries = array_filter($entries, fn ($entry) => $entry['expires'] > $now);
        $packed = @inet_pton($address);
        $key = hash('sha256', $packed === false ? 'unknown' : $packed);
        if (!isset($entries[$key]) && count($entries) >= 10000) {
            return 600;
        }
        $entry = $entries[$key] ?? ['attempts' => 0, 'expires' => $now + 600];
        if ($entry['attempts'] >= 10) {
            return max(1, $entry['expires'] - $now);
        }
        $entry['attempts']++;
        $entries[$key] = $entry;
        rewind($file);
        $encoded = json_encode($entries, JSON_THROW_ON_ERROR);
        if (!ftruncate($file, 0) || fwrite($file, $encoded) !== strlen($encoded) || !fflush($file)) {
            throw new RuntimeException('Counter unavailable');
        }
        return 0;
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
}

function contactHttp(string $url, string $body, array $headers): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => 'ZementContact/1.0',
    ]);
    try {
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($response === false || $status < 200 || $status >= 300) {
            throw new RuntimeException('Provider unavailable');
        }
        $decoded = json_decode($response, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid provider response');
        }
        return $decoded;
    } finally {
        curl_close($curl);
    }
}

/**
 * Envía un correo de texto por SMTP: SSL directo (puerto 465), STARTTLS (587) o sin cifrar
 * ('none', solo para el buzón de pruebas local). Autenticación PLAIN o LOGIN si hay usuario.
 * El cuerpo va en base64, así que ninguna línea del mensaje puede cortar la conversación.
 */
function contactSmtp(array $smtp, string $from, string $to, string $replyTo, string $subject, string $text): void
{
    $host = $smtp['host'];
    $security = $smtp['security'];
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $socket = @stream_socket_client(
        ($security === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $smtp['port'],
        $errorCode,
        $errorText,
        10,
        STREAM_CLIENT_CONNECT,
        $context
    );
    if ($socket === false) {
        throw new RuntimeException('SMTP unavailable');
    }
    stream_set_timeout($socket, 15);

    $command = function (?string $line, array $expected) use ($socket): string {
        if ($line !== null && fwrite($socket, $line . "\r\n") === false) {
            throw new RuntimeException('SMTP write failed');
        }
        $reply = '';
        do {
            $chunk = fgets($socket, 1024);
            if ($chunk === false) {
                throw new RuntimeException('SMTP read failed');
            }
            $reply .= $chunk;
        } while (strlen($chunk) >= 4 && $chunk[3] === '-');
        if (!in_array((int) substr($reply, 0, 3), $expected, true)) {
            throw new RuntimeException('SMTP rejected');
        }
        return $reply;
    };

    try {
        $domain = substr((string) strrchr($from, '@'), 1) ?: 'localhost';
        $command(null, [220]);
        $features = $command('EHLO ' . $domain, [250]);
        if ($security === 'starttls') {
            $command('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('SMTP TLS failed');
            }
            $features = $command('EHLO ' . $domain, [250]);
        }
        if ($smtp['user'] !== '') {
            if (preg_match('/^250[ -]AUTH[ =].*\bPLAIN\b/mi', $features)) {
                $command('AUTH PLAIN ' . base64_encode("\0" . $smtp['user'] . "\0" . $smtp['password']), [235]);
            } else {
                $command('AUTH LOGIN', [334]);
                $command(base64_encode($smtp['user']), [334]);
                $command(base64_encode($smtp['password']), [235]);
            }
        }
        $command('MAIL FROM:<' . $from . '>', [250]);
        $command('RCPT TO:<' . $to . '>', [250, 251]);
        $command('DATA', [354]);
        $headers = [
            'Date: ' . date('r'),
            'From: ' . mb_encode_mimeheader('Web Zement', 'UTF-8') . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Reply-To: <' . $replyTo . '>',
            'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n"),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $body = rtrim(chunk_split(base64_encode(str_replace(["\r\n", "\r"], "\n", $text)), 76, "\r\n"));
        $command(implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.", [250]);
        try {
            $command('QUIT', [221]);
        } catch (Throwable $error) {
            // El correo ya está aceptado: un cierre brusco no cambia nada.
        }
    } finally {
        fclose($socket);
    }
}

$messages = json_decode((string) file_get_contents(__DIR__ . '/contact-messages.json'), true);
$lang = 'es';
$t = function (string $key) use (&$lang, $messages): string {
    return $messages[$lang][$key] ?? $messages['es'][$key];
};

$interestLabels = [
    'application' => 'Aplicación del sistema',
    'products' => 'Comprar productos',
    'professional' => 'Alta / información profesional',
    'other' => 'Otro',
];

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        contactReply(405, $t('forbidden'));
    }

    $configFile = dirname(__DIR__, 2) . '/zement-contact.php';
    $config = is_file($configFile) ? require $configFile : [];
    if (!is_array($config)) {
        throw new RuntimeException('Invalid configuration');
    }
    $origin = $config['CONTACT_ORIGIN'] ?? '';
    if (!preg_match('~^https?://[^/]+$~D', $origin)) {
        contactReply(503, $t('unavailable'));
    }
    if (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== $origin) {
        contactReply(403, $t('forbidden'));
    }

    $retry = contactLimit(dirname(__DIR__, 2) . '/zement-contact-state', $_SERVER['REMOTE_ADDR'] ?? '');
    if ($retry > 0) {
        header('Retry-After: ' . $retry);
        contactReply(429, $t('unavailable'));
    }

    // Solo formularios urlencoded (sin subida de archivos), máximo 96 KiB.
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/x-www-form-urlencoded') {
        contactReply(415, $t('forbidden'));
    }
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 98304) {
        contactReply(413, $t('invalidFields'));
    }
    $input = fopen('php://input', 'rb');
    $body = stream_get_contents($input, 98305);
    fclose($input);
    if ($body === false || strlen($body) > 98304) {
        contactReply(413, $t('invalidFields'));
    }
    parse_str($body, $form);

    if (isset($form['lang']) && is_string($form['lang']) && isset($messages[$form['lang']])) {
        $lang = $form['lang'];
    }
    // Campo trampa: los humanos no lo ven ni lo rellenan.
    if (isset($form['website']) && $form['website'] !== '') {
        contactReply(400, $t('forbidden'));
    }

    $errors = [];
    $fields = [];
    foreach (['name', 'email', 'phone', 'interest', 'postalCode', 'area', 'message', 'privacy', 'cf-turnstile-response'] as $key) {
        $value = $form[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            $errors[$key] = [$t('invalidFields')];
            $value = '';
        }
        $fields[$key] = trim($value);
    }

    $nameLength = mb_strlen($fields['name'], 'UTF-8');
    if ($nameLength < 2 || $nameLength > 100) {
        $errors['name'] = [$t('invalidName')];
    }
    if (strlen($fields['email']) > 254 || !filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = [$t('invalidEmail')];
    }
    if (
        $fields['phone'] !== ''
        && (mb_strlen($fields['phone']) > 30
            || !preg_match('/^[+\d\s().-]*$/uD', $fields['phone'])
            || strlen(preg_replace('/\D/', '', $fields['phone'])) < 5)
    ) {
        $errors['phone'] = [$t('invalidPhone')];
    }
    if (!isset($interestLabels[$fields['interest']])) {
        $errors['interest'] = [$t('invalidFields')];
    }
    if (mb_strlen($fields['postalCode'], 'UTF-8') > 20) {
        $errors['postalCode'] = [$t('invalidFields')];
    }
    if ($fields['area'] !== '' && !preg_match('/^\d{1,6}([.,]\d{1,2})?$/D', $fields['area'])) {
        $errors['area'] = [$t('invalidArea')];
    }
    $messageLength = mb_strlen($fields['message'], 'UTF-8');
    if ($messageLength < 10 || $messageLength > 5000) {
        $errors['message'] = [$t('shortMessage')];
    }
    if ($fields['privacy'] !== 'on') {
        $errors['privacy'] = [$t('privacyRequired')];
    }
    if ($fields['cf-turnstile-response'] === '' || strlen($fields['cf-turnstile-response']) > 2048) {
        $errors['cf-turnstile-response'] = [$t('captchaRequired')];
    }
    if ($errors) {
        contactReply(400, $t('invalidFields'), $errors);
    }

    // Configuración obligatoria para enviar (sin ella: 503 controlado, sin exponer detalles).
    $secret = trim($config['TURNSTILE_SECRET_KEY'] ?? '');
    $public = ($config['ZEMENT_RELEASE_MODE'] ?? 'preview') === 'public';
    $hosts = array_values(array_filter(array_map('trim', explode(',', strtolower($config['TURNSTILE_ALLOWED_HOSTNAMES'] ?? '')))));
    $testSecrets = ['1x0000000000000000000000000000000AA', '2x0000000000000000000000000000000AA', '3x0000000000000000000000000000000AA'];
    $from = trim($config['CONTACT_FROM_EMAIL'] ?? '');
    $to = trim($config['CONTACT_TO_EMAIL'] ?? '');
    $smtp = [
        'host' => trim($config['CONTACT_SMTP_HOST'] ?? 'smtp.ionos.es'),
        'port' => (int) ($config['CONTACT_SMTP_PORT'] ?? 465),
        'security' => $config['CONTACT_SMTP_SECURITY'] ?? 'ssl',
        'user' => trim($config['CONTACT_SMTP_USER'] ?? ''),
        'password' => (string) ($config['CONTACT_SMTP_PASSWORD'] ?? ''),
    ];
    if (
        !$secret || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)
        || $smtp['host'] === '' || $smtp['port'] < 1 || !in_array($smtp['security'], ['ssl', 'starttls', 'none'], true)
        || ($public && (!$hosts || in_array($secret, $testSecrets, true) || $smtp['security'] === 'none' || $smtp['user'] === ''))
    ) {
        contactReply(503, $t('unavailable'));
    }

    try {
        $token = contactHttp('https://challenges.cloudflare.com/turnstile/v0/siteverify', http_build_query([
            'secret' => $secret,
            'response' => $fields['cf-turnstile-response'],
        ]), ['Content-Type: application/x-www-form-urlencoded']);
    } catch (Throwable $error) {
        contactReply(503, $t('unavailable'));
    }
    if (($token['success'] ?? false) !== true || ($token['action'] ?? '') !== 'contact'
        || (($public || $hosts) && !in_array(strtolower($token['hostname'] ?? ''), $hosts, true))) {
        contactReply(400, $t('verificationExpired'));
    }

    $text = "Interés: {$interestLabels[$fields['interest']]}\n"
        . "Nombre: {$fields['name']}\n"
        . "Email: {$fields['email']}\n"
        . 'Teléfono: ' . ($fields['phone'] ?: 'No indicado') . "\n"
        . 'Código postal de la obra: ' . ($fields['postalCode'] ?: 'No indicado') . "\n"
        . 'Superficie aproximada: ' . ($fields['area'] ? $fields['area'] . ' m²' : 'No indicada') . "\n"
        . "Idioma: {$lang}\n"
        . "Información de privacidad leída: sí\n\n"
        . $fields['message'];

    try {
        contactSmtp($smtp, $from, $to, $fields['email'], 'Web Zement · ' . $interestLabels[$fields['interest']], $text);
    } catch (Throwable $error) {
        contactReply(502, $t('unavailable'));
    }

    contactReply(200, $t('success'));
} catch (Throwable $error) {
    contactReply(503, $t('unavailable'));
}
