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
        'pallet' => [
            'module' => true,
            'name' => [
                'es' => 'Palé completo', 'en' => 'Full pallet', 'de' => 'Ganze Palette',
                'fr' => 'Palette complète', 'it' => 'Bancale completo', 'pl' => 'Pełna paleta',
                'no' => 'Hel pall', 'fi' => 'Täysi lava',
            ],
            'delay' => [
                'es' => 'Un palé con hasta 1.000 kg',
                'en' => 'One pallet with up to 1,000 kg',
                'de' => 'Eine Palette mit bis zu 1.000 kg',
                'fr' => 'Une palette jusqu’à 1 000 kg',
                'it' => 'Un bancale fino a 1.000 kg',
                'pl' => 'Jedna paleta do 1000 kg',
                'no' => 'Én pall med opptil 1 000 kg',
                'fi' => 'Yksi lava, enintään 1 000 kg',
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
}
