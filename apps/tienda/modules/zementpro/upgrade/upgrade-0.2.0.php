<?php

/**
 * 0.2.0: verificación del alta profesional (VIES, documento opcional y web). Añade las columnas y
 * la tabla de límite de consultas sin perder solicitudes, y el gancho que borra documentos al
 * borrar un cliente. Lo mismo hace `pnpm tienda:pro`.
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_2_0(ZementPro $module): bool
{
    return ZementProRequest::createTable()
        && $module->registerHook('actionObjectCustomerDeleteAfter');
}
