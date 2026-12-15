<?php

/**
 * Nombre y texto de entrega de cada transportista de Zement en los 8 idiomas (solo paquetería: la
 * recogida en fábrica no es una opción de envío, se acuerda por correo; decisión del 15/12/2026). PrestaShop guarda
 * el nombre en un solo idioma (el español): en la caja se cambia por el del idioma del cliente
 * (hook actionFilterDeliveryOptionList). Los textos de entrega van al transportista
 * (setup-shipping.php) y no prometen plazos (company.php → delivery sigue pendiente).
 */

declare(strict_types=1);

final class ZementShippingStrings
{
    /** Servicio → nombre y texto de entrega en cada idioma; module = lo calcula zementshipping. */
    public const CARRIERS = [
        'parcel' => [
            'module' => true,
            'name' => [
                'es' => 'Paquetería', 'en' => 'Parcel delivery', 'de' => 'Paketversand',
                'fr' => 'Messagerie', 'it' => 'Corriere espresso', 'pl' => 'Przesyłka kurierska',
                'no' => 'Pakkelevering', 'fi' => 'Pakettitoimitus',
            ],
            'delay' => [
                'es' => 'A domicilio, en bultos de hasta 30 kg',
                'en' => 'To your door, in parcels of up to 30 kg',
                'de' => 'Bis an die Tür, in Paketen bis 30 kg',
                'fr' => 'À domicile, en colis de 30 kg maximum',
                'it' => 'A domicilio, in colli fino a 30 kg',
                'pl' => 'Pod drzwi, w paczkach do 30 kg',
                'no' => 'Levert på døren, i pakker på opptil 30 kg',
                'fi' => 'Ovelle asti, enintään 30 kg:n paketeissa',
            ],
        ],
    ];

    /** Calculadora de porte del carrito (país y CP), por idioma. */
    public const ESTIMATE = [
        'es' => [
            'atCheckout' => 'Se calcula en la caja',
            'onQuote' => 'A presupuesto',
            'title' => 'Calcula el porte',
            'country' => 'País',
            'postcode' => 'Código postal',
            'submit' => 'Calcular',
            'done' => 'Porte calculado para %s.',
            'hint' => 'Si quieres verlo ya, pon tu país y código postal. Si no, se calcula en la caja con tu dirección.',
            'quote' => 'No hay tarifa de paquetería para %s:',
            'quoteLink' => 'pide presupuesto',
            'invalid' => 'Revisa el código postal: no es válido para %s.',
            'pickupAsk' => '¿Prefieres recogerlo en nuestra fábrica de La Vall d’Uixó (Castellón)?',
            'pickupLink' => 'Escríbenos y lo organizamos',
            'pickupRequest' => 'Consulta de recogida en fábrica',
            'pickupOrder' => 'Pedido',
            'pickupDate' => 'Día aproximado de recogida',
        ],
        'en' => [
            'atCheckout' => 'Calculated at checkout',
            'onQuote' => 'On quotation',
            'title' => 'Estimate shipping',
            'country' => 'Country',
            'postcode' => 'Postcode',
            'submit' => 'Calculate',
            'done' => 'Shipping calculated for %s.',
            'hint' => 'To see it now, enter your country and postcode. Otherwise it is calculated at checkout with your address.',
            'quote' => 'There is no parcel rate for %s:',
            'quoteLink' => 'request a quote',
            'invalid' => 'Please check the postcode: it is not valid for %s.',
            'pickupAsk' => 'Would you rather collect it from our factory in La Vall d’Uixó (Castellón, Spain)?',
            'pickupLink' => 'Write to us and we will arrange it',
            'pickupRequest' => 'Factory collection enquiry',
            'pickupOrder' => 'Order',
            'pickupDate' => 'Approximate collection date',
        ],
        'de' => [
            'atCheckout' => 'Wird an der Kasse berechnet',
            'onQuote' => 'Auf Anfrage',
            'title' => 'Versandkosten berechnen',
            'country' => 'Land',
            'postcode' => 'Postleitzahl',
            'submit' => 'Berechnen',
            'done' => 'Versandkosten berechnet für %s.',
            'hint' => 'Um sie jetzt zu sehen, geben Sie Land und Postleitzahl ein. Sonst werden sie an der Kasse mit Ihrer Adresse berechnet.',
            'quote' => 'Für %s gibt es keinen Pakettarif:',
            'quoteLink' => 'Angebot anfordern',
            'invalid' => 'Bitte prüfen Sie die Postleitzahl: Sie ist für %s nicht gültig.',
            'pickupAsk' => 'Möchten Sie lieber in unserem Werk in La Vall d’Uixó (Castellón, Spanien) abholen?',
            'pickupLink' => 'Schreiben Sie uns, wir stimmen es ab',
            'pickupRequest' => 'Anfrage Abholung im Werk',
            'pickupOrder' => 'Bestellung',
            'pickupDate' => 'Ungefähres Abholdatum',
        ],
        'fr' => [
            'atCheckout' => 'Calculés à la validation',
            'onQuote' => 'Sur devis',
            'title' => 'Calculer les frais de port',
            'country' => 'Pays',
            'postcode' => 'Code postal',
            'submit' => 'Calculer',
            'done' => 'Frais de port calculés pour %s.',
            'hint' => 'Pour les voir maintenant, saisissez votre pays et votre code postal. Sinon, ils sont calculés à la validation avec votre adresse.',
            'quote' => 'Pas de tarif messagerie pour %s :',
            'quoteLink' => 'demander un devis',
            'invalid' => 'Vérifiez le code postal : il n’est pas valide pour %s.',
            'pickupAsk' => 'Vous préférez retirer la commande dans notre usine de La Vall d’Uixó (Castellón, Espagne) ?',
            'pickupLink' => 'Écrivez-nous et nous l’organisons',
            'pickupRequest' => 'Demande de retrait à l’usine',
            'pickupOrder' => 'Commande',
            'pickupDate' => 'Date de retrait approximative',
        ],
        'it' => [
            'atCheckout' => 'Calcolata al checkout',
            'onQuote' => 'Su preventivo',
            'title' => 'Calcola la spedizione',
            'country' => 'Paese',
            'postcode' => 'CAP',
            'submit' => 'Calcola',
            'done' => 'Spedizione calcolata per %s.',
            'hint' => 'Per vederla subito, inserisci paese e CAP. Altrimenti si calcola al checkout con il tuo indirizzo.',
            'quote' => 'Non c’è una tariffa corriere per %s:',
            'quoteLink' => 'richiedi un preventivo',
            'invalid' => 'Controlla il CAP: non è valido per %s.',
            'pickupAsk' => 'Preferisci ritirarlo nella nostra fabbrica di La Vall d’Uixó (Castellón, Spagna)?',
            'pickupLink' => 'Scrivici e lo organizziamo',
            'pickupRequest' => 'Richiesta di ritiro in fabbrica',
            'pickupOrder' => 'Ordine',
            'pickupDate' => 'Data di ritiro indicativa',
        ],
        'pl' => [
            'atCheckout' => 'Obliczana przy kasie',
            'onQuote' => 'Do wyceny',
            'title' => 'Oblicz koszt wysyłki',
            'country' => 'Kraj',
            'postcode' => 'Kod pocztowy',
            'submit' => 'Oblicz',
            'done' => 'Koszt wysyłki obliczony dla: %s.',
            'hint' => 'Aby zobaczyć go teraz, podaj kraj i kod pocztowy. W przeciwnym razie zostanie obliczony przy kasie na podstawie adresu.',
            'quote' => 'Brak stawki kurierskiej dla: %s –',
            'quoteLink' => 'poproś o wycenę',
            'invalid' => 'Sprawdź kod pocztowy: jest nieprawidłowy dla: %s.',
            'pickupAsk' => 'Wolisz odebrać zamówienie w naszej fabryce w La Vall d’Uixó (Castellón, Hiszpania)?',
            'pickupLink' => 'Napisz do nas, a wszystko ustalimy',
            'pickupRequest' => 'Zapytanie o odbiór w fabryce',
            'pickupOrder' => 'Zamówienie',
            'pickupDate' => 'Przybliżona data odbioru',
        ],
        'no' => [
            'atCheckout' => 'Beregnes i kassen',
            'onQuote' => 'Etter tilbud',
            'title' => 'Beregn frakt',
            'country' => 'Land',
            'postcode' => 'Postnummer',
            'submit' => 'Beregn',
            'done' => 'Frakt beregnet for %s.',
            'hint' => 'Vil du se den nå, skriv inn land og postnummer. Ellers beregnes den i kassen med adressen din.',
            'quote' => 'Det finnes ingen pakkepris for %s:',
            'quoteLink' => 'be om pristilbud',
            'invalid' => 'Sjekk postnummeret: det er ikke gyldig for %s.',
            'pickupAsk' => 'Vil du heller hente på fabrikken vår i La Vall d’Uixó (Castellón, Spania)?',
            'pickupLink' => 'Skriv til oss, så avtaler vi det',
            'pickupRequest' => 'Forespørsel om henting på fabrikken',
            'pickupOrder' => 'Bestilling',
            'pickupDate' => 'Omtrentlig hentedato',
        ],
        'fi' => [
            'atCheckout' => 'Lasketaan kassalla',
            'onQuote' => 'Tarjouksen mukaan',
            'title' => 'Laske toimitusmaksu',
            'country' => 'Maa',
            'postcode' => 'Postinumero',
            'submit' => 'Laske',
            'done' => 'Toimitusmaksu laskettu: %s.',
            'hint' => 'Jos haluat nähdä sen nyt, anna maa ja postinumero. Muuten se lasketaan kassalla osoitteesi perusteella.',
            'quote' => 'Kohteelle %s ei ole pakettihintaa:',
            'quoteLink' => 'pyydä tarjous',
            'invalid' => 'Tarkista postinumero: se ei kelpaa kohteelle %s.',
            'pickupAsk' => 'Haluatko mieluummin noutaa tehtaaltamme La Vall d’Uixósta (Castellón, Espanja)?',
            'pickupLink' => 'Kirjoita meille, niin sovitaan',
            'pickupRequest' => 'Tehdasnoutoa koskeva tiedustelu',
            'pickupOrder' => 'Tilaus',
            'pickupDate' => 'Arvioitu noutopäivä',
        ],
    ];

    /** @return array<string, string> */
    public static function estimate(string $iso): array
    {
        return self::ESTIMATE[$iso] ?? self::ESTIMATE['en'];
    }
}
