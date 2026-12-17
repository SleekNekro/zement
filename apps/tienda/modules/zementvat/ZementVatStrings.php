<?php

/**
 * Textos de zementvat en los 8 idiomas: aviso del resumen de compra y error del NIF-IVA en el
 * formulario de dirección. %s = NIF-IVA tal como lo consulta VIES (p. ej. «FR12345678901»).
 */

declare(strict_types=1);

final class ZementVatStrings
{
    public const TEXTS = [
        'es' => [
            'exempt' => 'Compra sin IVA (0 %%): inversión del sujeto pasivo, NIF-IVA %s.',
            'pending' => 'No hemos podido validar tu NIF-IVA %s en VIES: de momento se aplica el IVA del 21 %%.',
            'invalid' => 'Este NIF-IVA no figura como válido en VIES. Corrígelo o déjalo vacío para comprar con IVA.',
        ],
        'en' => [
            'exempt' => 'VAT-free purchase (0 %%): reverse charge, VAT number %s.',
            'pending' => 'We could not validate your VAT number %s in VIES: 21 %% VAT applies for now.',
            'invalid' => 'This VAT number is not valid in VIES. Correct it or leave it empty to buy with VAT.',
        ],
        'de' => [
            'exempt' => 'Kauf ohne Mehrwertsteuer (0 %%): Umkehrung der Steuerschuldnerschaft, USt-IdNr. %s.',
            'pending' => 'Ihre USt-IdNr. %s konnte in VIES nicht geprüft werden: vorerst gilt die Mehrwertsteuer von 21 %%.',
            'invalid' => 'Diese USt-IdNr. ist in VIES nicht gültig. Korrigieren Sie sie oder lassen Sie das Feld leer, um mit Mehrwertsteuer zu kaufen.',
        ],
        'fr' => [
            'exempt' => 'Achat hors TVA (0 %%) : autoliquidation, numéro de TVA %s.',
            'pending' => 'Nous n’avons pas pu valider votre numéro de TVA %s dans VIES : la TVA de 21 %% s’applique pour le moment.',
            'invalid' => 'Ce numéro de TVA n’est pas valide dans VIES. Corrigez-le ou laissez le champ vide pour acheter avec TVA.',
        ],
        'it' => [
            'exempt' => 'Acquisto senza IVA (0 %%): inversione contabile, partita IVA %s.',
            'pending' => 'Non è stato possibile convalidare la tua partita IVA %s nel VIES: per ora si applica l’IVA del 21 %%.',
            'invalid' => 'Questa partita IVA non risulta valida nel VIES. Correggila o lascia il campo vuoto per acquistare con IVA.',
        ],
        'pl' => [
            'exempt' => 'Zakup bez VAT (0 %%): odwrotne obciążenie, numer VAT UE %s.',
            'pending' => 'Nie udało się zweryfikować Twojego numeru VAT %s w VIES: na razie obowiązuje VAT 21 %%.',
            'invalid' => 'Ten numer VAT nie jest ważny w VIES. Popraw go lub zostaw puste pole, aby kupić z VAT.',
        ],
        'no' => [
            'exempt' => 'Kjøp uten mva. (0 %%): omvendt avgiftsplikt, mva-nummer %s.',
            'pending' => 'Vi kunne ikke validere mva-nummeret %s i VIES: foreløpig gjelder 21 %% mva.',
            'invalid' => 'Dette mva-nummeret er ikke gyldig i VIES. Rett det, eller la feltet stå tomt for å kjøpe med mva.',
        ],
        'fi' => [
            'exempt' => 'Osto ilman arvonlisäveroa (0 %%): käännetty verovelvollisuus, ALV-tunniste %s.',
            'pending' => 'ALV-tunnistettasi %s ei voitu tarkistaa VIES-järjestelmästä: toistaiseksi sovelletaan 21 %%:n arvonlisäveroa.',
            'invalid' => 'Tämä ALV-tunniste ei ole voimassa VIES-järjestelmässä. Korjaa se tai jätä kenttä tyhjäksi, niin ostat arvonlisäverollisena.',
        ],
    ];

    /** @return array{exempt: string, pending: string, invalid: string} */
    public static function forLanguage(string $iso): array
    {
        return self::TEXTS[$iso] ?? self::TEXTS['en'];
    }
}
