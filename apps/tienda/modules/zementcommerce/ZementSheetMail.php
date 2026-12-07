<?php

/**
 * «Enviar por correo» junto a «Descargar ficha técnica» (gancho displayZementSheetShare,
 * controlador «sheet»): la tienda envía el PDF de la ficha, adjunto, a la dirección que se
 * escriba. Solo fichas de productos activos; como cualquiera puede escribir cualquier dirección,
 * hay límite por visitante y el correo dice quién lo envía y que se puede ignorar. No se guarda el
 * destinatario: solo la hora y una huella del visitante para el límite (tabla zm_zement_sheet_mail).
 */

declare(strict_types=1);

final class ZementSheetMail
{
    public const TABLE = 'zement_sheet_mail';

    /** Envíos por visitante: [segundos => máximo]. */
    private const LIMITS = [3600 => 5, 86400 => 20];
    /** Tope de toda la tienda por día, por si se reparte entre muchas direcciones IP. */
    private const SHOP_DAILY_LIMIT = 300;
    /** Productos de la calculadora por envío o ZIP, y tamaño máximo de los adjuntos de un correo. */
    public const MAX_PRODUCTS = 20;
    private const MAX_MAIL_BYTES = 15 * 1024 * 1024;

    private const STRINGS = [
        'es' => [
            'toggle' => 'Enviar por correo',
            'email' => 'Correo del destinatario',
            'send' => 'Enviar ficha',
            'sending' => 'Enviando…',
            'sent' => 'Ficha enviada a %s.',
            'sentShort' => 'Ficha enviada.',
            'invalid' => 'Revisa el correo electrónico.',
            'limit' => 'Has enviado muchas fichas en poco tiempo. Inténtalo de nuevo más tarde.',
            'error' => 'No se ha podido enviar la ficha. Inténtalo de nuevo o descárgala.',
            'hint' => 'Le llega el PDF adjunto desde la tienda Zement.',
            'subject' => 'Ficha técnica: %s',
            'intro' => 'Te enviamos la ficha técnica de %s desde la tienda Zement. Va adjunta en PDF.',
            'product' => 'Ver el producto en la tienda',
            'ignore' => 'Alguien ha escrito tu dirección en la tienda para enviarte esta ficha. Si no la esperabas, puedes ignorar este correo.',
            'subjectMany' => 'Fichas técnicas de tu proyecto',
            'introMany' => 'Te enviamos desde la tienda Zement las fichas técnicas de los productos de tu proyecto. Van adjuntas en PDF: %s.',
            'projectLink' => 'Volver a la calculadora',
            'ignoreMany' => 'Alguien ha escrito tu dirección en la tienda para enviarte estas fichas. Si no las esperabas, puedes ignorar este correo.',
        ],
        'en' => [
            'toggle' => 'Send by email',
            'email' => 'Recipient\'s email',
            'send' => 'Send data sheet',
            'sending' => 'Sending…',
            'sent' => 'Data sheet sent to %s.',
            'sentShort' => 'Data sheet sent.',
            'invalid' => 'Please check the email address.',
            'limit' => 'You have sent many data sheets in a short time. Please try again later.',
            'error' => 'The data sheet could not be sent. Try again or download it.',
            'hint' => 'They get the PDF attached, sent by the Zement shop.',
            'subject' => 'Technical data sheet: %s',
            'intro' => 'Here is the technical data sheet for %s from the Zement shop, attached as a PDF.',
            'product' => 'See the product in the shop',
            'ignore' => 'Someone entered your address in our shop to send you this data sheet. If you were not expecting it, you can ignore this email.',
            'subjectMany' => 'Technical data sheets for your project',
            'introMany' => 'Here are the technical data sheets for the products in your project, from the Zement shop. They are attached as PDFs: %s.',
            'projectLink' => 'Back to the calculator',
            'ignoreMany' => 'Someone entered your address in our shop to send you these data sheets. If you were not expecting them, you can ignore this email.',
        ],
        'de' => [
            'toggle' => 'Per E-Mail senden',
            'email' => 'E-Mail des Empfängers',
            'send' => 'Datenblatt senden',
            'sending' => 'Wird gesendet…',
            'sent' => 'Datenblatt an %s gesendet.',
            'sentShort' => 'Datenblatt gesendet.',
            'invalid' => 'Bitte prüfen Sie die E-Mail-Adresse.',
            'limit' => 'Sie haben in kurzer Zeit viele Datenblätter gesendet. Bitte versuchen Sie es später erneut.',
            'error' => 'Das Datenblatt konnte nicht gesendet werden. Versuchen Sie es erneut oder laden Sie es herunter.',
            'hint' => 'Das PDF kommt als Anhang vom Zement-Shop.',
            'subject' => 'Technisches Datenblatt: %s',
            'intro' => 'Anbei das technische Datenblatt zu %s aus dem Zement-Shop als PDF.',
            'product' => 'Produkt im Shop ansehen',
            'ignore' => 'Jemand hat Ihre Adresse in unserem Shop eingegeben, um Ihnen dieses Datenblatt zu senden. Wenn Sie es nicht erwartet haben, können Sie diese E-Mail ignorieren.',
            'subjectMany' => 'Technische Datenblätter für dein Projekt',
            'introMany' => 'Hier sind die technischen Datenblätter der Produkte deines Projekts aus dem Zement-Shop. Sie sind als PDF angehängt: %s.',
            'projectLink' => 'Zurück zum Rechner',
            'ignoreMany' => 'Jemand hat deine Adresse in unserem Shop eingegeben, um dir diese Datenblätter zu senden. Wenn du sie nicht erwartet hast, kannst du diese E-Mail ignorieren.',
        ],
        'fr' => [
            'toggle' => 'Envoyer par e-mail',
            'email' => 'E-mail du destinataire',
            'send' => 'Envoyer la fiche',
            'sending' => 'Envoi en cours…',
            'sent' => 'Fiche envoyée à %s.',
            'sentShort' => 'Fiche envoyée.',
            'invalid' => 'Vérifiez l\'adresse e-mail.',
            'limit' => 'Vous avez envoyé beaucoup de fiches en peu de temps. Réessayez plus tard.',
            'error' => 'La fiche n\'a pas pu être envoyée. Réessayez ou téléchargez-la.',
            'hint' => 'Le destinataire reçoit le PDF en pièce jointe, envoyé par la boutique Zement.',
            'subject' => 'Fiche technique : %s',
            'intro' => 'Voici la fiche technique de %s, envoyée depuis la boutique Zement en PDF.',
            'product' => 'Voir le produit dans la boutique',
            'ignore' => 'Quelqu\'un a saisi votre adresse dans notre boutique pour vous envoyer cette fiche. Si vous ne l\'attendiez pas, vous pouvez ignorer cet e-mail.',
            'subjectMany' => 'Fiches techniques de votre projet',
            'introMany' => 'Voici les fiches techniques des produits de votre projet, envoyées par la boutique Zement. Elles sont jointes en PDF : %s.',
            'projectLink' => 'Retour au calculateur',
            'ignoreMany' => 'Quelqu\'un a saisi votre adresse dans notre boutique pour vous envoyer ces fiches. Si vous ne les attendiez pas, vous pouvez ignorer cet e-mail.',
        ],
        'it' => [
            'toggle' => 'Invia per e-mail',
            'email' => 'E-mail del destinatario',
            'send' => 'Invia la scheda',
            'sending' => 'Invio in corso…',
            'sent' => 'Scheda inviata a %s.',
            'sentShort' => 'Scheda inviata.',
            'invalid' => 'Controlla l\'indirizzo e-mail.',
            'limit' => 'Hai inviato molte schede in poco tempo. Riprova più tardi.',
            'error' => 'Non è stato possibile inviare la scheda. Riprova o scaricala.',
            'hint' => 'Riceve il PDF in allegato dal negozio Zement.',
            'subject' => 'Scheda tecnica: %s',
            'intro' => 'Ecco la scheda tecnica di %s dal negozio Zement, in allegato in PDF.',
            'product' => 'Vedi il prodotto nel negozio',
            'ignore' => 'Qualcuno ha inserito il tuo indirizzo nel nostro negozio per inviarti questa scheda. Se non te l\'aspettavi, puoi ignorare questa e-mail.',
            'subjectMany' => 'Schede tecniche del tuo progetto',
            'introMany' => 'Ti inviamo dal negozio Zement le schede tecniche dei prodotti del tuo progetto. Sono allegate in PDF: %s.',
            'projectLink' => 'Torna al calcolatore',
            'ignoreMany' => 'Qualcuno ha inserito il tuo indirizzo nel nostro negozio per inviarti queste schede. Se non le aspettavi, puoi ignorare questa email.',
        ],
        'pl' => [
            'toggle' => 'Wyślij e-mailem',
            'email' => 'E-mail odbiorcy',
            'send' => 'Wyślij kartę',
            'sending' => 'Wysyłanie…',
            'sent' => 'Karta wysłana do %s.',
            'sentShort' => 'Karta wysłana.',
            'invalid' => 'Sprawdź adres e-mail.',
            'limit' => 'Wysłano wiele kart w krótkim czasie. Spróbuj ponownie później.',
            'error' => 'Nie udało się wysłać karty. Spróbuj ponownie lub ją pobierz.',
            'hint' => 'Odbiorca dostanie PDF w załączniku ze sklepu Zement.',
            'subject' => 'Karta techniczna: %s',
            'intro' => 'Przesyłamy kartę techniczną produktu %s ze sklepu Zement w załączniku PDF.',
            'product' => 'Zobacz produkt w sklepie',
            'ignore' => 'Ktoś wpisał Twój adres w naszym sklepie, aby wysłać Ci tę kartę. Jeśli się jej nie spodziewałeś, możesz zignorować tę wiadomość.',
            'subjectMany' => 'Karty techniczne Twojego projektu',
            'introMany' => 'Przesyłamy ze sklepu Zement karty techniczne produktów z Twojego projektu. Są w załącznikach PDF: %s.',
            'projectLink' => 'Wróć do kalkulatora',
            'ignoreMany' => 'Ktoś wpisał Twój adres w naszym sklepie, aby wysłać Ci te karty. Jeśli się ich nie spodziewasz, możesz zignorować tę wiadomość.',
        ],
        'no' => [
            'toggle' => 'Send på e-post',
            'email' => 'Mottakerens e-post',
            'send' => 'Send datablad',
            'sending' => 'Sender…',
            'sent' => 'Datablad sendt til %s.',
            'sentShort' => 'Datablad sendt.',
            'invalid' => 'Sjekk e-postadressen.',
            'limit' => 'Du har sendt mange datablad på kort tid. Prøv igjen senere.',
            'error' => 'Databladet kunne ikke sendes. Prøv igjen eller last det ned.',
            'hint' => 'Mottakeren får PDF-en som vedlegg fra Zement-butikken.',
            'subject' => 'Teknisk datablad: %s',
            'intro' => 'Her er det tekniske databladet for %s fra Zement-butikken, vedlagt som PDF.',
            'product' => 'Se produktet i butikken',
            'ignore' => 'Noen skrev inn adressen din i butikken vår for å sende deg dette databladet. Hvis du ikke ventet det, kan du se bort fra denne e-posten.',
            'subjectMany' => 'Tekniske datablad for prosjektet ditt',
            'introMany' => 'Her er de tekniske databladene for produktene i prosjektet ditt, fra Zement-butikken. De er vedlagt som PDF: %s.',
            'projectLink' => 'Tilbake til kalkulatoren',
            'ignoreMany' => 'Noen har skrevet inn adressen din i butikken vår for å sende deg disse databladene. Hvis du ikke ventet dem, kan du se bort fra denne e-posten.',
        ],
        'fi' => [
            'toggle' => 'Lähetä sähköpostilla',
            'email' => 'Vastaanottajan sähköposti',
            'send' => 'Lähetä tekninen tiedote',
            'sending' => 'Lähetetään…',
            'sent' => 'Tiedote lähetetty osoitteeseen %s.',
            'sentShort' => 'Tiedote lähetetty.',
            'invalid' => 'Tarkista sähköpostiosoite.',
            'limit' => 'Olet lähettänyt monta tiedotetta lyhyessä ajassa. Yritä myöhemmin uudelleen.',
            'error' => 'Tiedotetta ei voitu lähettää. Yritä uudelleen tai lataa se.',
            'hint' => 'Vastaanottaja saa PDF:n liitteenä Zement-kaupasta.',
            'subject' => 'Tekninen tiedote: %s',
            'intro' => 'Tässä Zement-kaupan tekninen tiedote tuotteesta %s PDF-liitteenä.',
            'product' => 'Katso tuote kaupassa',
            'ignore' => 'Joku kirjoitti osoitteesi kauppaamme lähettääkseen sinulle tämän tiedotteen. Jos et odottanut sitä, voit jättää viestin huomiotta.',
            'subjectMany' => 'Projektisi tekniset tietolehdet',
            'introMany' => 'Tässä projektisi tuotteiden tekniset tietolehdet Zement-kaupasta. Ne ovat liitteinä PDF-muodossa: %s.',
            'projectLink' => 'Takaisin laskuriin',
            'ignoreMany' => 'Joku kirjoitti osoitteesi kauppaamme lähettääkseen sinulle nämä tietolehdet. Jos et odottanut niitä, voit jättää tämän viestin huomiotta.',
        ],
    ];

    public function __construct(private readonly Context $context)
    {
    }

    /** @return array<string, string> */
    public static function strings(string $iso): array
    {
        return self::STRINGS[$iso] ?? self::STRINGS['en'];
    }

    public static function ensureTable(): void
    {
        Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_zement_sheet_mail` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_attachment` INT UNSIGNED NOT NULL,
                `visitor` CHAR(64) NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_zement_sheet_mail`),
                KEY `visitor` (`visitor`, `date_add`),
                KEY `date_add` (`date_add`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    /**
     * Envía la ficha. Devuelve la clave del texto con el resultado (sent, invalid, limit, error).
     */
    public function send(int $idAttachment, string $email): string
    {
        $email = trim($email);
        if (!Validate::isEmail($email) || mb_strlen($email) > 255) {
            return 'invalid';
        }

        $sheet = $this->sheet($idAttachment);
        if ($sheet === null) {
            return 'error';
        }

        self::ensureTable();
        if ($this->tooMany()) {
            return 'limit';
        }

        $idLang = (int) $this->context->language->id;
        $strings = self::strings($this->context->language->iso_code);
        $path = _PS_DOWNLOAD_DIR_ . $sheet['file'];
        $content = is_file($path) ? file_get_contents($path) : false;
        if ($content === false) {
            return 'error';
        }

        $e = fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $productUrl = $this->context->link->getProductLink((int) $sheet['id_product'], null, null, null, $idLang);
        $shopEmail = (string) Configuration::get('PS_SHOP_EMAIL');

        $sent = Mail::send(
            $idLang,
            'zement_sheet',
            $this->fill($strings['subject'], $sheet['product']),
            [
                '{intro}' => $e($this->fill($strings['intro'], $sheet['product'])),
                '{product_text}' => $e($strings['product']),
                '{product_url}' => $e($productUrl),
                '{ignore}' => $e($strings['ignore']),
            ],
            $email,
            null,
            null,
            null,
            ['content' => $content, 'name' => $sheet['file_name'], 'mime' => $sheet['mime'] ?: 'application/pdf'],
            null,
            _PS_MODULE_DIR_ . 'zementcommerce/mails/',
            false,
            null,
            null,
            Validate::isEmail($shopEmail) ? $shopEmail : null
        );

        // Cuenta también los fallidos: el límite frena igual a quien insiste.
        Db::getInstance()->insert(self::TABLE, [
            'id_attachment' => $idAttachment,
            'visitor' => pSQL($this->visitor()),
            'date_add' => date('Y-m-d H:i:s'),
        ]);

        return $sent ? 'sent' : 'error';
    }

    /**
     * Fichas de los productos de la lista de la calculadora (ZIP o correo): de cada producto
     * activo, las adjuntas en el idioma de la página (archivo terminado en «-es.pdf», «-en.pdf»…),
     * o en inglés o español si no las hay. Así entran también las de seguridad cuando se suban con
     * el mismo nombre por idioma.
     *
     * @param list<int> $productIds
     *
     * @return list<array{file: string, file_name: string, mime: string, product: string}>
     */
    public function projectSheets(array $productIds): array
    {
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $productIds), static fn (int $id): bool => $id > 0))), 0, self::MAX_PRODUCTS);
        if ($ids === []) {
            return [];
        }
        $idLang = (int) $this->context->language->id;
        $rows = Db::getInstance()->executeS(
            'SELECT a.file, a.file_name, a.mime, pa.id_product, pl.name AS product
            FROM `' . _DB_PREFIX_ . 'attachment` a
            JOIN `' . _DB_PREFIX_ . 'product_attachment` pa ON pa.id_attachment = a.id_attachment
            JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.id_product = pa.id_product AND ps.id_shop = ' . (int) $this->context->shop->id . ' AND ps.active = 1
            JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.id_product = pa.id_product AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = ps.id_shop
            WHERE pa.id_product IN (' . implode(',', $ids) . ')
            ORDER BY FIELD(pa.id_product, ' . implode(',', $ids) . '), a.file_name'
        ) ?: [];

        $byProduct = [];
        foreach ($rows as $row) {
            if (preg_match('/-([a-z]{2})\.pdf$/i', (string) $row['file_name'], $match)) {
                $byProduct[(int) $row['id_product']][strtolower($match[1])][] = $row;
            }
        }
        $iso = (string) $this->context->language->iso_code;
        $sheets = [];
        foreach ($byProduct as $languages) {
            foreach ($languages[$iso] ?? $languages['en'] ?? $languages['es'] ?? [] as $row) {
                if (is_file(_PS_DOWNLOAD_DIR_ . $row['file'])) {
                    $sheets[] = [
                        'file' => (string) $row['file'],
                        'file_name' => (string) $row['file_name'],
                        'mime' => (string) ($row['mime'] ?: 'application/pdf'),
                        'product' => (string) $row['product'],
                    ];
                }
            }
        }

        return $sheets;
    }

    /**
     * Envía en un correo las fichas de la lista de la calculadora. Mismo límite que una ficha.
     *
     * @param list<int> $productIds
     *
     * @return string sent, invalid, limit o error
     */
    public function sendProject(array $productIds, string $email, string $backUrl): string
    {
        $email = trim($email);
        if (!Validate::isEmail($email) || mb_strlen($email) > 255) {
            return 'invalid';
        }
        $sheets = $this->projectSheets($productIds);
        if ($sheets === []) {
            return 'error';
        }

        self::ensureTable();
        if ($this->tooMany()) {
            return 'limit';
        }

        $idLang = (int) $this->context->language->id;
        $strings = self::strings($this->context->language->iso_code);
        $files = [];
        $size = 0;
        foreach ($sheets as $sheet) {
            $content = file_get_contents(_PS_DOWNLOAD_DIR_ . $sheet['file']);
            $size += $content === false ? 0 : strlen($content);
            if ($content === false || $size > self::MAX_MAIL_BYTES) {
                break;
            }
            $files[] = ['content' => $content, 'name' => $sheet['file_name'], 'mime' => $sheet['mime']];
        }
        if ($files === []) {
            return 'error';
        }

        $e = fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $products = implode(', ', array_values(array_unique(array_column($sheets, 'product'))));
        $shopEmail = (string) Configuration::get('PS_SHOP_EMAIL');

        $sent = Mail::send(
            $idLang,
            'zement_sheet',
            $strings['subjectMany'],
            [
                '{intro}' => $e($this->fill($strings['introMany'], $products)),
                '{product_text}' => $e($strings['projectLink']),
                '{product_url}' => $e($backUrl),
                '{ignore}' => $e($strings['ignoreMany']),
            ],
            $email,
            null,
            null,
            null,
            $files,
            null,
            _PS_MODULE_DIR_ . 'zementcommerce/mails/',
            false,
            null,
            null,
            Validate::isEmail($shopEmail) ? $shopEmail : null
        );

        Db::getInstance()->insert(self::TABLE, [
            'id_attachment' => 0,
            'visitor' => pSQL($this->visitor()),
            'date_add' => date('Y-m-d H:i:s'),
        ]);

        return $sent ? 'sent' : 'error';
    }

    /**
     * Ficha adjunta a un producto activo de la tienda, con el nombre del producto en el idioma.
     *
     * @return array<string, mixed>|null
     */
    private function sheet(int $idAttachment): ?array
    {
        if ($idAttachment <= 0) {
            return null;
        }
        $idLang = (int) $this->context->language->id;
        $row = Db::getInstance()->getRow(
            'SELECT a.file, a.file_name, a.mime, pa.id_product, pl.name AS product
            FROM `' . _DB_PREFIX_ . 'attachment` a
            JOIN `' . _DB_PREFIX_ . 'product_attachment` pa ON pa.id_attachment = a.id_attachment
            JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.id_product = pa.id_product AND ps.id_shop = ' . (int) $this->context->shop->id . ' AND ps.active = 1
            JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.id_product = pa.id_product AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = ps.id_shop
            WHERE a.id_attachment = ' . $idAttachment
        );

        return $row ?: null;
    }

    private function tooMany(): bool
    {
        $db = Db::getInstance();
        $table = '`' . _DB_PREFIX_ . self::TABLE . '`';
        foreach (self::LIMITS as $seconds => $max) {
            $count = (int) $db->getValue(
                'SELECT COUNT(*) FROM ' . $table . ' WHERE visitor = \'' . pSQL($this->visitor()) . '\'
                AND date_add > \'' . pSQL(date('Y-m-d H:i:s', time() - $seconds)) . '\''
            );
            if ($count >= $max) {
                return true;
            }
        }

        return (int) $db->getValue(
            'SELECT COUNT(*) FROM ' . $table . ' WHERE date_add > \'' . pSQL(date('Y-m-d H:i:s', time() - 86400)) . '\''
        ) >= self::SHOP_DAILY_LIMIT;
    }

    /** Huella del visitante para el límite (no se guarda la IP en claro). */
    private function visitor(): string
    {
        return hash('sha256', Tools::getRemoteAddr() . '|' . _COOKIE_KEY_);
    }

    private function fill(string $text, string $value): string
    {
        $position = strpos($text, '%s');

        return $position === false ? $text : substr_replace($text, $value, $position, 2);
    }
}
