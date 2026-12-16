<?php

/**
 * Textos de los correos de PrestaShop (tema «modern») adaptados a Zement (16/12/2026).
 *
 * - Español de tú, como el resto de la tienda (el paquete de idioma trata de usted), y erratas
 *   del paquete corregidas («refencia», el cheque que decía «transferencia», el abono que decía
 *   «cupón»).
 * - Sin «descargue su factura desde nuestra tienda» en los 8 idiomas: las facturas se hacen en
 *   Gespymes y la tienda no las emite (PS_INVOICE = 0).
 *
 * Formato: idioma => dominio (sin puntos) => [original en inglés => texto]. Lo aplica
 * setup-mails.php (pnpm tienda:mails) antes de regenerar las plantillas. Los otros idiomas
 * mantienen el trato formal del paquete, como el resto de la tienda en esos idiomas.
 */

declare(strict_types=1);

const ZEMENT_MAIL_HISTORY = 'Follow your order and download your invoice on our store, go to the <a href="{history_url}" target="_blank">%order_history_label%</a> section of your customer account.';
const ZEMENT_MAIL_SLIPS = 'Review this credit slip and download your invoice on our store, go to the <a href="{history_url}" target="_blank">%credit_slips_label%</a> section of your customer account.';

return [
    'es' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Sigue tu pedido en la sección <a href="{history_url}" target="_blank">%order_history_label%</a> de tu cuenta de cliente.',
            ZEMENT_MAIL_SLIPS => 'Puedes consultar este abono en la sección <a href="{history_url}" target="_blank">%credit_slips_label%</a> de tu cuenta de cliente.',
            'If you have a guest account, you can follow your order via the <a href="{guest_tracking_url}" target="_blank">%guest_tracking_label%</a> section on our shop.' => 'Si compraste como invitado, puedes seguir tu pedido en la sección <a href="{guest_tracking_url}" target="_blank">%guest_tracking_label%</a> de nuestra tienda.',
            // Cuenta y contraseña
            'Your login details on {shop_name}' => 'Tus datos de acceso a {shop_name}',
            'Here are your login details:' => 'Estos son tus datos de acceso:',
            'Email address:' => 'Correo electrónico:',
            'Important Security Tips:' => 'Consejos de seguridad:',
            'Always keep your account details safe.' => 'Guarda los datos de tu cuenta en un lugar seguro.',
            'Never disclose your login details to anyone.' => 'No compartas tus datos de acceso con nadie.',
            'Change your password regularly.' => 'Cambia tu contraseña de vez en cuando.',
            'Should you suspect someone is using your account illegally, please notify us immediately.' => 'Si crees que alguien está usando tu cuenta, avísanos cuanto antes.',
            'Guest to customer' => 'De invitado a cliente',
            'Your guest account has been turned into a customer account' => 'Tu cuenta de invitado ya es una cuenta de cliente',
            'Congratulations, your guest account for [1]{shop_name}[/1] has been turned into a customer account!' => '¡Enhorabuena! Tu cuenta de invitado en [1]{shop_name}[/1] ya es una cuenta de cliente.',
            'Click on the following link to set up your password:' => 'Haz clic en este enlace para crear tu contraseña:',
            'You can access your customer account on our store:' => 'Puedes entrar en tu cuenta de cliente en nuestra tienda:',
            'Password Query' => 'Cambio de contraseña',
            'Your password has been correctly updated.' => 'Tu contraseña se ha cambiado correctamente.',
            'You have requested to reset your [1]{shop_name}[/1] login details.' => 'Has pedido restablecer tus datos de acceso a [1]{shop_name}[/1].',
            'Please note that this will change your current password.' => 'Ten en cuenta que esto cambiará tu contraseña actual.',
            'In order to confirm this action, click on the following link:' => 'Para confirmarlo, haz clic en este enlace:',
            'If you did not make this request, just ignore this email.' => 'Si no lo has pedido tú, ignora este correo.',
            // Pedido y pago
            'Back Office Order' => 'Pedido preparado para ti',
            'A new order has been generated on your behalf.' => 'Hemos preparado un pedido a tu nombre.',
            'Please go on <a href="{order_link}">{order_link}</a> to complete the payment.' => 'Entra en <a href="{order_link}">{order_link}</a> para completar el pago.',
            'Order ID {order_name}' => 'Pedido {order_name}',
            'Order ID #:' => 'Pedido:',
            'Pending payment' => 'Pendiente de pago',
            'Your order with the reference [1]{order_name}[/1] has been placed successfully. You can expect [1]delivery as soon as your payment is received[/1].' => 'Hemos recibido tu pedido con la referencia [1]{order_name}[/1]. Lo [1]enviaremos en cuanto recibamos tu pago[/1].',
            'You have decided to pay by bank wire.' => 'Has elegido pagar por transferencia bancaria.',
            'Here is the information you need for your transfer:' => 'Estos son los datos para hacer la transferencia:',
            'Bank address:' => 'Dirección del banco:',
            'Please specify your order reference in the bankwire description.' => 'Indica la referencia del pedido en el concepto de la transferencia.',
            'You have decided to pay by bank check.' => 'Has elegido pagar con cheque.',
            'Here is the information you need for your check:' => 'Estos son los datos para el cheque:',
            'Please mail your check to:' => 'Envía el cheque a:',
            'Shipping' => 'Envío',
            'Including total tax' => 'Impuestos incluidos',
            'Your payment for order with the reference [1]{order_name}[/1] was successfully processed.' => 'Hemos recibido el pago de tu pedido con la referencia [1]{order_name}[/1].',
            'We have encountered an error while processing your payment for your order with the reference [1]{order_name}[/1] from [1]{shop_name}[/1]. Please contact us as soon as possible.' => 'Ha habido un error al procesar el pago de tu pedido con la referencia [1]{order_name}[/1] en [1]{shop_name}[/1]. Escríbenos cuanto antes y lo resolvemos.',
            'You can expect delivery as soon as your payment is received.' => 'Lo enviaremos en cuanto recibamos tu pago.',
            'We are currently processing your order with the reference [1]{order_name}[/1] from [1]{shop_name}[/1].' => 'Estamos preparando tu pedido con la referencia [1]{order_name}[/1] en [1]{shop_name}[/1].',
            'Your order with the reference [1]{order_name}[/1] has been shipped.' => 'Hemos enviado tu pedido con la referencia [1]{order_name}[/1].',
            'Your order with the reference [1]{order_name}[/1] is on its way.' => 'Tu pedido con la referencia [1]{order_name}[/1] está en camino.',
            'You can track your package using the following link:' => 'Puedes seguir tu envío en este enlace:',
            'Your order with the reference [1]{order_name}[/1] from [1]{shop_name}[/1] has been canceled by the merchant.' => 'Hemos cancelado tu pedido con la referencia [1]{order_name}[/1] en [1]{shop_name}[/1].',
            'Your order with the reference [1]{order_name}[/1] from [1]{shop_name}[/1] has been changed by the merchant.' => 'Hemos modificado tu pedido con la referencia [1]{order_name}[/1] en [1]{shop_name}[/1].',
            'Go to your customer account to learn more about it.' => 'Entra en tu cuenta de cliente para ver los detalles.',
            'Order merchant comment' => 'Mensaje sobre tu pedido',
            'You have received a new message from [1]{shop_name}[/1] regarding order with the reference [1]{order_name}[/1].' => 'Tienes un mensaje de [1]{shop_name}[/1] sobre tu pedido con la referencia [1]{order_name}[/1].',
            'Thanks for your order with the reference {order_name} from {shop_name}.' => 'Gracias por tu pedido con la referencia {order_name} en {shop_name}.',
            'Unfortunately, one or more items are currently out of stock and this may cause a slight delay for delivery. Please accept our apologies for this inconvenience and be sure we are doing our best to correct the situation.' => 'Algún producto de tu pedido no está disponible ahora mismo y el envío puede retrasarse un poco. Disculpa las molestias: estamos haciendo lo posible para enviártelo cuanto antes.',
            'We have updated the progress on your return #{id_order_return}, the new status is:' => 'Tu devolución #{id_order_return} ha cambiado de estado. Ahora está:',
            'Refund' => 'Reembolso',
            'We have processed your refund for your order with the reference [1]{order_name}[/1] from [1]{shop_name}[/1].' => 'Hemos hecho el reembolso de tu pedido con la referencia [1]{order_name}[/1] en [1]{shop_name}[/1].',
            'Credit Slip' => 'Abono',
            'Credit slip' => 'Abono',
            'A credit slip has been generated in your name for order with the reference [1]{order_name}[/1].' => 'Hemos generado un abono a tu nombre para el pedido con la referencia [1]{order_name}[/1].',
            'Thank you for your order with the reference {order_name} from [1]{shop_name}[/1]' => 'Gracias por tu pedido con la referencia {order_name} en [1]{shop_name}[/1]',
            'You have [1]{nbProducts}[/1] product(s) now available for download using the following link(s):' => 'Tienes [1]{nbProducts}[/1] producto(s) para descargar en estos enlaces:',
            // Mensajes
            'Your message has been sent successfully, thank you for taking the time to write!' => 'Hemos recibido tu mensaje. ¡Gracias por escribirnos!',
            'We will reply as soon as possible.' => 'Te responderemos lo antes posible.',
            'Please do not reply directly to this email, we will not receive it.' => 'No respondas a este correo: no nos llegaría.',
            'In order to reply, click on the following link: <a href="{link}" target="_blank">{link}</a>' => 'Para responder, usa este enlace: <a href="{link}" target="_blank">{link}</a>',
            // Códigos de descuento
            'Voucher' => 'Código de descuento',
            'Voucher code generated' => 'Código de descuento generado',
            'We are pleased to inform you that a voucher has been generated in your name for order with the reference [1]{order_name}[/1].' => 'Hemos generado un código de descuento a tu nombre por el pedido con la referencia [1]{order_name}[/1].',
            '[1]VOUCHER CODE: {voucher_num}[/1] in the amount of [1]{voucher_amount}[/1]' => '[1]CÓDIGO DE DESCUENTO: {voucher_num}[/1] por valor de [1]{voucher_amount}[/1]',
            'In order to use it, just copy/paste this code during check out.' => 'Para usarlo, copia y pega el código al pagar.',
            'Voucher new' => 'Nuevo código de descuento',
            'Voucher code has been generated' => 'Tienes un código de descuento',
            'Here is your new voucher code:' => 'Este es tu nuevo código de descuento:',
            // Boletín y avisos de disponibilidad
            'Newsletter Confirmation' => 'Suscripción al boletín',
            'Thank you for subscribing to our newsletter.' => 'Gracias por suscribirte a nuestro boletín.',
            'Newsletter Verification' => 'Confirma tu suscripción',
            'Thank you for subscribing to our newsletter. Please click on the following link to confirm your request:' => 'Gracias por suscribirte a nuestro boletín. Haz clic en este enlace para confirmar la suscripción:',
            'Newsletter Voucher' => 'Descuento del boletín',
            'Subscribing to newsletter' => 'Suscripción al boletín',
            'Thank you for subscribing to our newsletter. We are pleased to offer you the following voucher:' => 'Gracias por suscribirte a nuestro boletín. Te regalamos este código de descuento:',
            'Click on the following link to visit the product page and order it:' => 'Haz clic en este enlace para ver el producto y pedirlo:',
        ],
    ],
    'en' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Follow your order in the <a href="{history_url}" target="_blank">%order_history_label%</a> section of your customer account.',
            ZEMENT_MAIL_SLIPS => 'You can review this credit slip in the <a href="{history_url}" target="_blank">%credit_slips_label%</a> section of your customer account.',
        ],
    ],
    'de' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Verfolgen Sie Ihre Bestellung im Bereich <a href="{history_url}" target="_blank">%order_history_label%</a> Ihres Kundenkontos.',
            ZEMENT_MAIL_SLIPS => 'Diese Gutschrift finden Sie im Bereich <a href="{history_url}" target="_blank">%credit_slips_label%</a> Ihres Kundenkontos.',
        ],
    ],
    'fr' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Pour suivre votre commande, rendez-vous dans la section <a href="{history_url}" target="_blank">%order_history_label%</a> de votre compte client.',
            ZEMENT_MAIL_SLIPS => 'Vous pouvez consulter cet avoir dans la section <a href="{history_url}" target="_blank">%credit_slips_label%</a> de votre compte client.',
        ],
    ],
    'it' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Segui il tuo ordine nella sezione <a href="{history_url}" target="_blank">%order_history_label%</a> della tua area cliente.',
            ZEMENT_MAIL_SLIPS => 'Puoi consultare questa nota di credito nella sezione <a href="{history_url}" target="_blank">%credit_slips_label%</a> della tua area cliente.',
        ],
    ],
    'pl' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Status zamówienia możesz śledzić w sekcji <a href="{history_url}" target="_blank">%order_history_label%</a> na swoim koncie klienta.',
            ZEMENT_MAIL_SLIPS => 'Tę korektę możesz sprawdzić w sekcji <a href="{history_url}" target="_blank">%credit_slips_label%</a> na swoim koncie klienta.',
        ],
    ],
    'no' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Følg bestillingen din under <a href="{history_url}" target="_blank">%order_history_label%</a> på kundekontoen din.',
            ZEMENT_MAIL_SLIPS => 'Du finner kreditnotaen under <a href="{history_url}" target="_blank">%credit_slips_label%</a> på kundekontoen din.',
        ],
    ],
    'fi' => [
        'EmailsBody' => [
            ZEMENT_MAIL_HISTORY => 'Voit seurata tilaustasi asiakastilisi kohdassa <a href="{history_url}" target="_blank">%order_history_label%</a>.',
            ZEMENT_MAIL_SLIPS => 'Löydät tämän hyvityslaskun asiakastilisi kohdasta <a href="{history_url}" target="_blank">%credit_slips_label%</a>.',
        ],
    ],
];
