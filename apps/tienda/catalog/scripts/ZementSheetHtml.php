<?php

/**
 * Convierte el contenido de una ficha técnica (un idioma) en el HTML de la ficha de producto.
 *
 * Clases `zm-sheet*`: estilos en apps/tienda/theme/zement/assets/css/zement.css.
 * Solo HTML que deja pasar HTMLPurifier de PrestaShop (HTML 4: sin <section> ni <dl> con <div>).
 */

declare(strict_types=1);

final class ZementSheetHtml
{
    private const META_LENGTH = 160;

    /**
     * Apartados de consulta (datos técnicos, normas, seguridad, envase y conservación), por el
     * principio de su título en la ficha en español: en la ficha de producto van al final y
     * plegados. Los demás (descripción, usos, ventajas, aplicación, consumo…) quedan a la vista.
     */
    private const DETAIL_TITLES = [
        'CARACTERÍSTICAS', 'PRESTACIONES', 'NORMAS DE ENSAYO', 'RESISTENCIA', 'DATOS TÉCNICOS',
        'PROPIEDADES FÍSICAS', 'CERTIFICADOS', 'PRECAUCIONES', 'SEGURIDAD', 'MANIPULACIÓN',
        'ELIMINACIÓN', 'CONSERVACIÓN', 'ALMACENAJE', 'PRESENTACIÓN', 'COMPOSICIÓN', 'TIEMPOS DE ESPERA',
    ];

    /**
     * @param array<string, mixed> $content contenido de la ficha en un idioma
     * @param array<string, mixed>|null $reference la misma ficha en español: sus títulos deciden qué
     *        apartados son de consulta (las fichas de los 8 idiomas tienen los mismos apartados y en
     *        el mismo orden)
     * @param array{title: string, text: string}|null $description descripción comercial del
     *        producto (descriptions.json) en el mismo idioma: sustituye al resumen de la ficha
     */
    public function __construct(
        private readonly array $content,
        private readonly ?array $reference = null,
        private readonly ?array $description = null,
    ) {
    }

    /**
     * Resumen junto al botón de compra: la descripción comercial si la hay; si no, subtítulo de la
     * ficha y párrafo destacado.
     */
    public function summary(): string
    {
        if ($this->description !== null) {
            return self::descriptionSummary($this->description);
        }

        $html = '<p class="zm-sheet__subtitle">' . $this->escape($this->content['subtitle']) . '</p>';
        $lead = $this->lead();

        if ($lead !== null) {
            $html .= '<p>' . $this->escape($lead) . '</p>';
        }

        return $html;
    }

    /**
     * Ficha completa: cifras destacadas y todas las secciones, menos el párrafo del resumen (si la
     * descripción comercial ocupa el resumen, ese párrafo se queda en la ficha).
     */
    public function body(): string
    {
        $html = '<div class="zm-sheet">';

        if ($this->content['stats']) {
            $html .= '<div class="zm-sheet__stats">';
            foreach ($this->content['stats'] as $stat) {
                $html .= '<div class="zm-sheet__stat"><span class="zm-sheet__stat-value">'
                    . $this->escape($stat['value']) . '</span><span class="zm-sheet__stat-label">'
                    . $this->escape($stat['label']) . '</span></div>';
            }
            $html .= '</div>';
        }

        $skipLead = $this->description === null;
        $main = '';
        $details = '';

        foreach ($this->content['sections'] as $index => $section) {
            $blocks = '';

            foreach ($section['blocks'] as $block) {
                if ($block['type'] === 'lead' && $skipLead) {
                    $skipLead = false;
                    continue;
                }
                $blocks .= $this->block($block);
            }

            if ($blocks === '') {
                continue;
            }

            $title = (string) ($this->reference['sections'][$index]['title'] ?? $section['title']);
            if ($this->isDetail($title)) {
                $details .= '<div class="zm-sheet__section zm-sheet__section--detail"><h3>'
                    . $this->escape($section['title']) . '</h3>' . $blocks . '</div>';
            } else {
                $main .= '<div class="zm-sheet__section"><h3>' . $this->escape($section['title'])
                    . '</h3>' . $blocks . '</div>';
            }
        }

        // Primero lo que se lee (a la vista) y después lo que se consulta (plegado en la ficha).
        $html .= $main . $details;
        $html .= '<p class="zm-sheet__disclaimer">' . $this->escape($this->content['disclaimer']) . '</p>';

        return $html . '</div>';
    }

    public function metaDescription(): string
    {
        return self::shorten($this->description['text'] ?? $this->lead() ?? $this->content['subtitle']);
    }

    /**
     * Descripción comercial de un producto en un idioma (en español si falta ese idioma).
     *
     * @param array<string, mixed> $descriptions contenido de descriptions.json
     * @return array{title: string, text: string}|null
     */
    public static function descriptionFor(array $descriptions, string $key, string $iso): ?array
    {
        $description = $descriptions[$key] ?? null;

        if (!is_array($description)) {
            return null;
        }

        return [
            'title' => $description['title'][$iso] ?? $description['title']['es'],
            'text' => $description['text'][$iso] ?? $description['text']['es'],
        ];
    }

    /**
     * Resumen hecho solo con la descripción comercial (también para productos sin ficha técnica).
     *
     * @param array{title: string, text: string} $description
     */
    public static function descriptionSummary(array $description): string
    {
        return '<p class="zm-sheet__subtitle">' . self::escapeText($description['title']) . '</p>'
            . self::textBlocks($description['text']);
    }

    /**
     * Texto plano de descriptions.json en bloques: una línea en blanco separa párrafos y las
     * líneas seguidas que empiezan por «- » forman una lista.
     */
    private static function textBlocks(string $text): string
    {
        $html = '';

        foreach (preg_split('/\n\s*\n/', trim($text)) ?: [] as $block) {
            $paragraph = [];
            $items = [];
            foreach (explode("\n", $block) as $line) {
                $line = trim($line);
                if (str_starts_with($line, '- ')) {
                    $html .= self::paragraph($paragraph);
                    $paragraph = [];
                    $items[] = '<li>' . self::escapeText(substr($line, 2)) . '</li>';
                } elseif ($line !== '') {
                    $html .= $items === [] ? '' : '<ul class="zm-sheet__list">' . implode('', $items) . '</ul>';
                    $items = [];
                    $paragraph[] = $line;
                }
            }
            $html .= self::paragraph($paragraph);
            $html .= $items === [] ? '' : '<ul class="zm-sheet__list">' . implode('', $items) . '</ul>';
        }

        return $html;
    }

    /** @param list<string> $lines */
    private static function paragraph(array $lines): string
    {
        return $lines === [] ? '' : '<p>' . self::escapeText(implode(' ', $lines)) . '</p>';
    }

    /** Texto recortado a la longitud de la meta descripción, sin partir palabras. */
    public static function shorten(string $text): string
    {
        // Sin los saltos de línea ni las viñetas de descriptions.json.
        $text = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/^\s*- /m', '', $text)));
        if (mb_strlen($text) <= self::META_LENGTH) {
            return $text;
        }

        $cut = mb_substr($text, 0, self::META_LENGTH - 1);

        return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,.;:') . '…';
    }

    private function isDetail(string $spanishTitle): bool
    {
        $title = mb_strtoupper(trim($spanishTitle));
        foreach (self::DETAIL_TITLES as $prefix) {
            if (str_starts_with($title, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function lead(): ?string
    {
        foreach ($this->content['sections'] as $section) {
            foreach ($section['blocks'] as $block) {
                if ($block['type'] === 'lead') {
                    return $block['text'];
                }
            }
        }

        return null;
    }

    /** @param array<string, mixed> $block */
    private function block(array $block): string
    {
        return match ($block['type']) {
            'lead' => '<p class="zm-sheet__lead">' . $this->escape($block['text']) . '</p>',
            'p' => '<p>' . $this->escape($block['text']) . '</p>',
            'list' => '<ul>' . $this->items($block['items']) . '</ul>',
            'packs' => '<ul class="zm-sheet__packs">' . $this->items($block['items']) . '</ul>',
            'table' => $this->table($block['groups']),
            'swatches' => $this->swatches($block['items']),
            default => '',
        };
    }

    /** @param list<string> $items */
    private function items(array $items): string
    {
        return implode('', array_map(fn (string $item): string => '<li>' . $this->escape($item) . '</li>', $items));
    }

    /** @param list<array<string, mixed>> $groups */
    private function table(array $groups): string
    {
        $html = '<table class="zm-sheet__table"><tbody>';

        foreach ($groups as $group) {
            if ($group['title'] !== null) {
                $html .= '<tr class="zm-sheet__group"><th colspan="2" scope="colgroup">'
                    . $this->escape($group['title']) . '</th></tr>';
            }
            foreach ($group['rows'] as $row) {
                $html .= '<tr><th scope="row">' . $this->escape($row['key']) . '</th><td>'
                    . $this->escape($row['value']) . '</td></tr>';
            }
        }

        return $html . '</tbody></table>';
    }

    /** @param list<array<string, mixed>> $items */
    private function swatches(array $items): string
    {
        $html = '<ul class="zm-sheet__swatches">';

        foreach ($items as $item) {
            $color = is_string($item['color']) && preg_match('/^#[0-9a-f]{6}$/', $item['color'])
                ? $item['color'] : null;
            $chip = $color !== null
                ? '<span class="zm-sheet__chip" style="background-color: ' . $color . '"></span>'
                : '';
            $html .= '<li>' . $chip . $this->escape($item['code']) . '</li>';
        }

        return $html . '</ul>';
    }

    private function escape(string $text): string
    {
        return self::escapeText($text);
    }

    private static function escapeText(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
