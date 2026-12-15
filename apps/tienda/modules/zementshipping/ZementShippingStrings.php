<?php

/**
 * Nombre y texto de entrega de cada transportista de Zement en los 8 idiomas. PrestaShop guarda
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
        'pickup' => [
            'module' => false,
            'name' => [
                'es' => 'Recogida en fábrica', 'en' => 'Collection from our factory',
                'de' => 'Abholung im Werk', 'fr' => 'Retrait à l’usine', 'it' => 'Ritiro in fabbrica',
                'pl' => 'Odbiór w fabryce', 'no' => 'Henting på fabrikken', 'fi' => 'Nouto tehtaalta',
            ],
            'delay' => [
                'es' => 'Sin porte: lo recoge usted o su agencia en La Vall d’Uixó (Castellón)',
                'en' => 'No shipping charge: you or your carrier collect it in La Vall d’Uixó (Castellón, Spain)',
                'de' => 'Ohne Versandkosten: Abholung durch Sie oder Ihre Spedition in La Vall d’Uixó (Castellón, Spanien)',
                'fr' => 'Sans frais de port : retrait par vous ou votre transporteur à La Vall d’Uixó (Castellón, Espagne)',
                'it' => 'Senza spese di spedizione: ritiro da parte sua o del suo corriere a La Vall d’Uixó (Castellón, Spagna)',
                'pl' => 'Bez kosztów wysyłki: odbiór osobisty lub przez Twojego przewoźnika w La Vall d’Uixó (Castellón, Hiszpania)',
                'no' => 'Uten frakt: du eller din transportør henter i La Vall d’Uixó (Castellón, Spania)',
                'fi' => 'Ei toimitusmaksua: nouto itse tai oman kuljetusliikkeen kautta, La Vall d’Uixó (Castellón, Espanja)',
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
            'quote' => 'No hay tarifa de paquetería para %s: recoge en fábrica sin porte o',
            'quoteLink' => 'pide presupuesto',
            'invalid' => 'Revisa el código postal: no es válido para %s.',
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
            'quote' => 'There is no parcel rate for %s: collect from our factory free of charge or',
            'quoteLink' => 'request a quote',
            'invalid' => 'Please check the postcode: it is not valid for %s.',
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
            'quote' => 'Für %s gibt es keinen Pakettarif: Abholung im Werk ohne Versandkosten oder',
            'quoteLink' => 'Angebot anfordern',
            'invalid' => 'Bitte prüfen Sie die Postleitzahl: Sie ist für %s nicht gültig.',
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
            'quote' => 'Pas de tarif messagerie pour %s : retrait à l’usine sans frais de port ou',
            'quoteLink' => 'demander un devis',
            'invalid' => 'Vérifiez le code postal : il n’est pas valide pour %s.',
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
            'quote' => 'Non c’è una tariffa corriere per %s: ritiro in fabbrica senza spese o',
            'quoteLink' => 'richiedi un preventivo',
            'invalid' => 'Controlla il CAP: non è valido per %s.',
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
            'quote' => 'Brak stawki kurierskiej dla: %s. Odbiór w fabryce bez kosztów wysyłki lub',
            'quoteLink' => 'poproś o wycenę',
            'invalid' => 'Sprawdź kod pocztowy: jest nieprawidłowy dla: %s.',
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
            'quote' => 'Det finnes ingen pakkepris for %s: hent på fabrikken uten frakt eller',
            'quoteLink' => 'be om pristilbud',
            'invalid' => 'Sjekk postnummeret: det er ikke gyldig for %s.',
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
            'quote' => 'Kohteelle %s ei ole pakettihintaa: nouto tehtaalta ilman toimitusmaksua tai',
            'quoteLink' => 'pyydä tarjous',
            'invalid' => 'Tarkista postinumero: se ei kelpaa kohteelle %s.',
        ],
    ];

    /** @return array<string, string> */
    public static function estimate(string $iso): array
    {
        return self::ESTIMATE[$iso] ?? self::ESTIMATE['en'];
    }
}
