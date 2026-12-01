<?php

/**
 * Textos propios del tema Zement y cambios de redacción sobre los de PrestaShop.
 *
 * - Precios: «Impuestos incluidos» pasa a nombrar el IVA («IVA incluido», «inkl. MwSt.»…), que es
 *   lo que el cliente busca; también la versión corta de las miniaturas y la de sin impuestos.
 * - Cadenas nuevas del tema: menú de familias, «Volver a <familia>», «Información adicional»,
 *   «Ver carrito» (carrito lateral), el carrito (vacío, «cada uno», «Quitar») y los bloques de
 *   inicio de sesión y registro
 *   (templates/customer)
 *   la etiqueta «Envase» de la ficha (Container), y el lema del pie (el de la web: apps/web/src/i18n → brand.tagline).
 *
 * Mismo formato que missing.php (iso => dominio sin puntos => [original en inglés => traducción]).
 * Lo aplica setup-settings.php después de missing.php, así que estas mandan.
 */

declare(strict_types=1);

return [
    'es' => [
        'ShopThemeCustomeraccount' => [
            'Your details' => 'Tus datos',
            'Account access' => 'Acceso a tu cuenta',
            'Professional account' => 'Cuenta profesional',
            'Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' => 'Opcional, para aplicadores y distribuidores: pide tu tarifa y verás tus precios sin IVA.',
            'Newsletter and privacy' => 'Boletín y privacidad',
            'No account yet?' => '¿Aún no tienes cuenta?',
            'With your account you can:' => 'Con tu cuenta puedes:',
            'Follow your orders' => 'Seguir tus pedidos',
            'Save your delivery and billing addresses' => 'Guardar tus direcciones de envío y facturación',
            'If you are a professional, ask for your trade prices excluding VAT' => 'Si eres profesional, pedir tu tarifa sin IVA',
        ],
        'ShopThemeCheckout' => [
            'View cart' => 'Ver carrito',
            'Your cart is empty' => 'Tu carrito está vacío',
            'Choose by family or go back to the shop home page.' => 'Elige por familia o vuelve a la portada de la tienda.',
            'Shop by family' => 'Compra por familia',
            'Back to the shop' => 'Ir a la portada',
            'each' => 'cada uno',
            'Remove' => 'Quitar',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Microcemento & Materials',
            'Tax included' => 'IVA incluido',
            '(tax incl.)' => 'IVA incl.',
            'Tax excluded' => 'sin IVA',
            '(tax excl.)' => 'sin IVA',
            'Menu' => 'Menú',
        ],
        'ShopThemeCatalog' => [
            'Container' => 'Envase',
            'Back to %category%' => 'Volver a %category%',
            'Additional information' => 'Información adicional',
        ],
    ],
    'en' => [
        'ShopThemeCheckout' => [
            'View cart' => 'View cart',
            'Your cart is empty' => 'Your cart is empty',
            'Choose by family or go back to the shop home page.' => 'Choose by family or go back to the shop home page.',
            'Shop by family' => 'Shop by family',
            'Back to the shop' => 'Back to the shop',
            'each' => 'each',
            'Remove' => 'Remove',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Microcement & Materials',
            'Tax included' => 'VAT included',
            '(tax incl.)' => 'incl. VAT',
            'Tax excluded' => 'excl. VAT',
            '(tax excl.)' => 'excl. VAT',
        ],
    ],
    'de' => [
        'ShopThemeCustomeraccount' => [
            'Your details' => 'Ihre Daten',
            'Account access' => 'Kontozugang',
            'Professional account' => 'Geschäftskonto',
            'Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' => 'Optional, für Verarbeiter und Händler: Fordern Sie Ihre Konditionen an und sehen Sie Ihre Preise ohne MwSt.',
            'Newsletter and privacy' => 'Newsletter und Datenschutz',
            'No account yet?' => 'Noch kein Konto?',
            'With your account you can:' => 'Mit Ihrem Konto können Sie:',
            'Follow your orders' => 'Ihre Bestellungen verfolgen',
            'Save your delivery and billing addresses' => 'Ihre Liefer- und Rechnungsadressen speichern',
            'If you are a professional, ask for your trade prices excluding VAT' => 'als Profi Ihre Preise ohne MwSt. anfordern',
        ],
        'ShopThemeCheckout' => [
            'View cart' => 'Warenkorb ansehen',
            'Your cart is empty' => 'Ihr Warenkorb ist leer',
            'Choose by family or go back to the shop home page.' => 'Wählen Sie nach Produktfamilie oder kehren Sie zur Startseite des Shops zurück.',
            'Shop by family' => 'Nach Produktfamilie einkaufen',
            'Back to the shop' => 'Zur Startseite',
            'each' => 'je Stück',
            'Remove' => 'Entfernen',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Mikrozement & Materialien',
            'Tax included' => 'inkl. MwSt.',
            '(tax incl.)' => 'inkl. MwSt.',
            'Tax excluded' => 'zzgl. MwSt.',
            '(tax excl.)' => 'zzgl. MwSt.',
            'Menu' => 'Menü',
        ],
        'ShopThemeCatalog' => [
            'Container' => 'Gebinde',
            'Back to %category%' => 'Zurück zu %category%',
            'Additional information' => 'Weitere Informationen',
        ],
    ],
    'fr' => [
        'ShopThemeCustomeraccount' => [
            'Your details' => 'Vos coordonnées',
            'Account access' => 'Accès à votre compte',
            'Professional account' => 'Compte professionnel',
            'Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' => 'Facultatif, pour les applicateurs et distributeurs : demandez vos tarifs et voyez vos prix HT.',
            'Newsletter and privacy' => 'Newsletter et confidentialité',
            'No account yet?' => 'Pas encore de compte ?',
            'With your account you can:' => 'Avec votre compte, vous pouvez :',
            'Follow your orders' => 'suivre vos commandes',
            'Save your delivery and billing addresses' => 'enregistrer vos adresses de livraison et de facturation',
            'If you are a professional, ask for your trade prices excluding VAT' => 'si vous êtes professionnel, demander vos tarifs HT',
        ],
        'ShopThemeCheckout' => [
            'View cart' => 'Voir le panier',
            'Your cart is empty' => 'Votre panier est vide',
            'Choose by family or go back to the shop home page.' => 'Choisissez par famille ou revenez à l’accueil de la boutique.',
            'Shop by family' => 'Acheter par famille',
            'Back to the shop' => 'Retour à l’accueil',
            'each' => 'l’unité',
            'Remove' => 'Retirer',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Microciment & Matériaux',
            'Tax included' => 'TVA incluse',
            '(tax incl.)' => 'TVA incluse',
            'Tax excluded' => 'HT',
            '(tax excl.)' => 'HT',
            'Menu' => 'Menu',
        ],
        'ShopThemeCatalog' => [
            'Container' => 'Contenant',
            'Back to %category%' => 'Retour à %category%',
            'Additional information' => 'Informations complémentaires',
        ],
    ],
    'it' => [
        'ShopThemeCustomeraccount' => [
            'Your details' => 'I tuoi dati',
            'Account access' => 'Accesso al tuo account',
            'Professional account' => 'Account professionale',
            'Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' => 'Facoltativo, per applicatori e distributori: richiedi i tuoi prezzi e vedrai i prezzi IVA esclusa.',
            'Newsletter and privacy' => 'Newsletter e privacy',
            'No account yet?' => 'Non hai ancora un account?',
            'With your account you can:' => 'Con il tuo account puoi:',
            'Follow your orders' => 'seguire i tuoi ordini',
            'Save your delivery and billing addresses' => 'salvare i tuoi indirizzi di spedizione e fatturazione',
            'If you are a professional, ask for your trade prices excluding VAT' => 'se sei un professionista, richiedere i tuoi prezzi IVA esclusa',
        ],
        'ShopThemeCheckout' => [
            'View cart' => 'Vedi carrello',
            'Your cart is empty' => 'Il tuo carrello è vuoto',
            'Choose by family or go back to the shop home page.' => 'Scegli per famiglia o torna alla home del negozio.',
            'Shop by family' => 'Acquista per famiglia',
            'Back to the shop' => 'Torna alla home',
            'each' => 'cad.',
            'Remove' => 'Rimuovi',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Microcemento & Materiali',
            'Tax included' => 'IVA inclusa',
            '(tax incl.)' => 'IVA incl.',
            'Tax excluded' => 'IVA esclusa',
            '(tax excl.)' => 'IVA esclusa',
            'Menu' => 'Menu',
        ],
        'ShopThemeCatalog' => [
            'Container' => 'Confezione',
            'Back to %category%' => 'Torna a %category%',
            'Additional information' => 'Informazioni aggiuntive',
        ],
    ],
    'pl' => [
        'ShopThemeCustomeraccount' => [
            'Your details' => 'Twoje dane',
            'Account access' => 'Dostęp do konta',
            'Professional account' => 'Konto profesjonalne',
            'Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' => 'Opcjonalnie, dla wykonawców i dystrybutorów: poproś o cennik i zobacz ceny netto.',
            'Newsletter and privacy' => 'Newsletter i prywatność',
            'No account yet?' => 'Nie masz jeszcze konta?',
            'With your account you can:' => 'Dzięki kontu możesz:',
            'Follow your orders' => 'śledzić swoje zamówienia',
            'Save your delivery and billing addresses' => 'zapisać adresy dostawy i rozliczeniowe',
            'If you are a professional, ask for your trade prices excluding VAT' => 'jako profesjonalista poprosić o ceny netto',
        ],
        'ShopThemeCheckout' => [
            'View cart' => 'Zobacz koszyk',
            'Your cart is empty' => 'Twój koszyk jest pusty',
            'Choose by family or go back to the shop home page.' => 'Wybierz według rodziny lub wróć na stronę główną sklepu.',
            'Shop by family' => 'Kupuj według rodziny',
            'Back to the shop' => 'Strona główna sklepu',
            'each' => 'za szt.',
            'Remove' => 'Usuń',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Mikrocement & Materiały',
            'Tax included' => 'Cena z VAT',
            '(tax incl.)' => 'z VAT',
            'Tax excluded' => 'bez VAT',
            '(tax excl.)' => 'bez VAT',
            'Menu' => 'Menu',
        ],
        'ShopThemeCatalog' => [
            'Container' => 'Opakowanie',
            'Back to %category%' => 'Wróć do: %category%',
            'Additional information' => 'Informacje dodatkowe',
        ],
    ],
    'no' => [
        'ShopThemeCustomeraccount' => [
            'Your details' => 'Dine opplysninger',
            'Account access' => 'Tilgang til kontoen',
            'Professional account' => 'Profesjonell konto',
            'Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' => 'Valgfritt, for applikatører og forhandlere: be om dine priser og se prisene eks. mva.',
            'Newsletter and privacy' => 'Nyhetsbrev og personvern',
            'No account yet?' => 'Har du ikke konto ennå?',
            'With your account you can:' => 'Med kontoen din kan du:',
            'Follow your orders' => 'følge bestillingene dine',
            'Save your delivery and billing addresses' => 'lagre leverings- og fakturaadressene dine',
            'If you are a professional, ask for your trade prices excluding VAT' => 'som profesjonell be om priser eks. mva.',
        ],
        'ShopThemeCheckout' => [
            'View cart' => 'Se handlekurven',
            'Your cart is empty' => 'Handlekurven din er tom',
            'Choose by family or go back to the shop home page.' => 'Velg etter familie eller gå tilbake til forsiden av butikken.',
            'Shop by family' => 'Handle etter familie',
            'Back to the shop' => 'Til forsiden',
            'each' => 'per stk.',
            'Remove' => 'Fjern',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Mikrosement & Materialer',
            'Tax included' => 'Inkl. mva',
            '(tax incl.)' => 'inkl. mva',
            'Tax excluded' => 'eks. mva',
            '(tax excl.)' => 'eks. mva',
            'Menu' => 'Meny',
        ],
        'ShopThemeCatalog' => [
            'Container' => 'Emballasje',
            'Back to %category%' => 'Tilbake til %category%',
            'Additional information' => 'Mer informasjon',
        ],
    ],
    'fi' => [
        'ShopThemeCustomeraccount' => [
            'Your details' => 'Tietosi',
            'Account access' => 'Tilin käyttö',
            'Professional account' => 'Ammattilaistili',
            'Optional, for applicators and distributors: ask for your trade prices and see your prices excluding VAT.' => 'Valinnainen, asentajille ja jälleenmyyjille: pyydä hintasi ja näe hinnat ilman arvonlisäveroa.',
            'Newsletter and privacy' => 'Uutiskirje ja tietosuoja',
            'No account yet?' => 'Eikö sinulla ole vielä tiliä?',
            'With your account you can:' => 'Tililläsi voit:',
            'Follow your orders' => 'seurata tilauksiasi',
            'Save your delivery and billing addresses' => 'tallentaa toimitus- ja laskutusosoitteesi',
            'If you are a professional, ask for your trade prices excluding VAT' => 'ammattilaisena pyytää hintasi ilman arvonlisäveroa',
        ],
        'ShopThemeCheckout' => [
            'View cart' => 'Näytä ostoskori',
            'Your cart is empty' => 'Ostoskorisi on tyhjä',
            'Choose by family or go back to the shop home page.' => 'Valitse tuoteperheittäin tai palaa kaupan etusivulle.',
            'Shop by family' => 'Osta tuoteperheittäin',
            'Back to the shop' => 'Kaupan etusivulle',
            'each' => '/kpl',
            'Remove' => 'Poista',
        ],
        'ShopThemeGlobal' => [
            'Microcement & Materials' => 'Mikrosementti & Materiaalit',
            'Tax included' => 'Sis. ALV',
            '(tax incl.)' => 'sis. ALV',
            'Tax excluded' => 'ALV 0 %',
            '(tax excl.)' => 'ALV 0 %',
            'Menu' => 'Valikko',
        ],
        'ShopThemeCatalog' => [
            'Container' => 'Pakkaus',
            'Back to %category%' => 'Takaisin: %category%',
            'Additional information' => 'Lisätietoja',
        ],
    ],
];
