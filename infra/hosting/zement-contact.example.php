<?php

// Copiar como zement-contact.php FUERA de la carpeta pública (un nivel por encima de la raíz web).
// Nunca subir claves reales al repositorio.
return [
    'CONTACT_ORIGIN' => '', // Origen exacto de la web, sin barra final (p. ej. https://www.dominio.com).
    // Envío por el buzón del dominio en IONOS (el mismo de la tienda).
    'CONTACT_SMTP_HOST' => 'smtp.ionos.es',
    'CONTACT_SMTP_PORT' => 465, // 465 con 'ssl'; si está bloqueado, 587 con 'starttls'.
    'CONTACT_SMTP_SECURITY' => 'ssl', // 'ssl', 'starttls' o 'none' (solo el buzón de pruebas local).
    'CONTACT_SMTP_USER' => 'info@zement.es', // La dirección completa del buzón.
    'CONTACT_SMTP_PASSWORD' => '', // La contraseña del buzón.
    'CONTACT_FROM_EMAIL' => 'info@zement.es', // Remitente: el mismo buzón (SPF y DKIM de IONOS).
    'CONTACT_TO_EMAIL' => 'info@zement.es', // Buzón que recibe las consultas.
    'TURNSTILE_SECRET_KEY' => '',
    'TURNSTILE_ALLOWED_HOSTNAMES' => '', // Lista separada por comas, sin protocolo ni rutas.
    'ZEMENT_RELEASE_MODE' => 'preview', // 'public' solo en el lanzamiento autorizado.
];
