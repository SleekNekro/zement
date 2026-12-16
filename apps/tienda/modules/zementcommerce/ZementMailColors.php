<?php

/**
 * Color de marca en los correos de PrestaShop (16/12/2026). El tema de correo «modern» trae fijo
 * el azul de PrestaShop en títulos y enlaces, y no usa el ajuste «Color» del panel
 * (PS_MAIL_COLOR). Esta transformación lo cambia por el azul marino de Zement
 * (packages/design-tokens/tokens.css → --zm-color-navy, el mismo de los correos propios del
 * módulo) cuando PrestaShop genera las plantillas: `pnpm tienda:mails`.
 */

declare(strict_types=1);

use PrestaShop\PrestaShop\Core\MailTemplate\MailTemplateInterface;
use PrestaShop\PrestaShop\Core\MailTemplate\Transformation\AbstractTransformation;

final class ZementMailColors extends AbstractTransformation
{
    /** Color de PrestaShop => color de Zement. */
    public const REPLACEMENTS = [
        '#25B9D7' => '#172b3b',
    ];

    public function __construct()
    {
        parent::__construct(MailTemplateInterface::HTML_TYPE);
    }

    /** @param array<string, mixed> $templateVariables */
    public function apply($templateContent, array $templateVariables): string
    {
        return str_ireplace(array_keys(self::REPLACEMENTS), array_values(self::REPLACEMENTS), (string) $templateContent);
    }
}
