<?php

/**
 * Guarda una traducción en la tabla `translation` de PrestaShop, como la pestaña Traducciones del
 * panel, para el núcleo y para el tema Zement. La usan setup-settings.php y setup-mails.php.
 */

declare(strict_types=1);

final class ShopTranslations
{
    public static function save(string $iso, string $domain, string $source, string $target): void
    {
        $idLang = (int) Language::getIdByIso($iso);
        if ($idLang === 0) {
            return;
        }
        $db = Db::getInstance();
        foreach ([null, 'zement'] as $theme) {
            // BINARY: la tabla no distingue mayúsculas y «Show password» borraría «Show Password».
            $where = 'id_lang = ' . $idLang . " AND domain = '" . pSQL($domain) . "' AND BINARY `key` = '" . pSQL($source) . "'"
                . ($theme === null ? ' AND theme IS NULL' : " AND theme = '" . pSQL($theme) . "'");
            $db->delete('translation', $where);
            $db->insert('translation', [
                'id_lang' => $idLang,
                'key' => pSQL($source, true),
                'translation' => pSQL($target, true),
                'domain' => pSQL($domain),
                'theme' => $theme === null ? null : pSQL($theme),
            ], true);
        }
    }

    /** @param array<string, array<string, array<string|int, string>>> $catalogue idioma => dominio => cadenas */
    public static function saveAll(array $catalogue): int
    {
        $count = 0;
        foreach ($catalogue as $iso => $domains) {
            foreach ($domains as $domain => $strings) {
                foreach ($strings as $source => $target) {
                    self::save((string) $iso, (string) $domain, (string) $source, $target); // «404» llega como entero
                    ++$count;
                }
            }
        }

        return $count;
    }
}
