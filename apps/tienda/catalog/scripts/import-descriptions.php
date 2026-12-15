<?php

/**
 * Actualiza solo los textos de los productos (resumen, descripción y meta descripción) a partir de
 * descriptions.json y products/<key>.json, sin tocar precios, formatos, imágenes ni PDF.
 *
 * Genera el mismo HTML que import-catalog.php: sirve para cargar descripciones nuevas sin tener
 * a mano las carpetas de fichas técnicas. El producto se reconoce por su URL en español (= clave).
 *
 * Uso: pnpm tienda:descriptions (copia la carpeta del catálogo al contenedor y lo ejecuta)
 */

declare(strict_types=1);

require '/var/www/html/config/config.inc.php';
require __DIR__ . '/ZementSheetHtml.php';

final class ZementDescriptionsImporter
{
    private const ROOT = '/tmp/zement-descriptions';

    public function run(): void
    {
        $catalog = $this->readJson(self::ROOT . '/catalog.json');
        $descriptions = $this->readJson(self::ROOT . '/descriptions.json');
        $db = Db::getInstance();
        $idEs = (int) Language::getIdByIso('es', true);
        $updated = 0;

        foreach ($catalog['products'] as $entry) {
            $key = $entry['key'];
            $productId = (int) $db->getValue(
                'SELECT id_product FROM `' . _DB_PREFIX_ . 'product_lang`
                WHERE id_lang = ' . $idEs . " AND link_rewrite = '" . pSQL($key) . "'"
            );
            if ($productId === 0) {
                echo "Sin producto en la tienda: {$key} (ejecutar antes pnpm tienda:catalog)\n";
                continue;
            }

            $hasSheet = ($entry['sheet'] ?? true) !== false;
            $sheet = $hasSheet ? $this->readJson(self::ROOT . "/products/{$key}.json") : null;

            foreach ($catalog['languages'] as $iso) {
                $idLang = (int) Language::getIdByIso($iso, true);
                $description = ZementSheetHtml::descriptionFor($descriptions, $key, $iso);

                if ($sheet === null) {
                    if ($description === null) {
                        continue;
                    }
                    $short = ZementSheetHtml::descriptionSummary($description);
                    $long = '';
                    $meta = ZementSheetHtml::shorten($description['text']);
                } else {
                    $content = $sheet['languages'][$iso] ?? $sheet['languages']['es'];
                    $html = new ZementSheetHtml($content, $sheet['languages']['es'] ?? null, $description);
                    $short = $html->summary();
                    $long = $html->body();
                    $meta = $html->metaDescription();
                }

                $db->update('product_lang', [
                    'description_short' => pSQL($short, true),
                    'description' => pSQL($long, true),
                    'meta_description' => pSQL($meta),
                ], 'id_product = ' . $productId . ' AND id_lang = ' . $idLang);
            }
            ++$updated;
        }

        Tools::clearSmartyCache();
        Tools::clearSf2Cache();
        echo "{$updated} productos con los textos actualizados.\n";
    }

    /** @return array<string, mixed> */
    private function readJson(string $path): array
    {
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new RuntimeException("JSON no válido: {$path}");
        }

        return $data;
    }
}

(new ZementDescriptionsImporter())->run();
