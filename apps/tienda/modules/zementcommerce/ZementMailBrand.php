<?php

/**
 * Marca de Zement en los correos de PrestaShop (16/12/2026), aplicada cuando PrestaShop genera
 * las plantillas del tema «modern» (`pnpm tienda:mails`):
 *
 * - Color: el tema trae fijo el azul de PrestaShop en títulos y enlaces y no usa el ajuste «Color»
 *   del panel (PS_MAIL_COLOR). Pasa a ser el azul marino de Zement
 *   (packages/design-tokens/tokens.css → --zm-color-navy, el de los correos propios del módulo).
 * - Pie: fuera «Powered by PrestaShop» y su enlace (Zement no menciona a otras empresas).
 */

declare(strict_types=1);

use PrestaShop\PrestaShop\Core\MailTemplate\MailTemplateInterface;
use PrestaShop\PrestaShop\Core\MailTemplate\Transformation\AbstractTransformation;

final class ZementMailBrand extends AbstractTransformation
{
    /** Color de PrestaShop => color de Zement. */
    public const COLORS = [
        '#25B9D7' => '#172b3b',
    ];

    private const POWERED_BY = '#Powered by\s*<a\b[^>]*>\s*PrestaShop\s*</a>#i';

    public function __construct()
    {
        parent::__construct(MailTemplateInterface::HTML_TYPE);
    }

    /** @param array<string, mixed> $templateVariables */
    public function apply($templateContent, array $templateVariables): string
    {
        $content = str_ireplace(array_keys(self::COLORS), array_values(self::COLORS), (string) $templateContent);

        return (string) preg_replace(self::POWERED_BY, '', $content);
    }
}
