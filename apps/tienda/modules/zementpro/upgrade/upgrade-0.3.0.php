<?php

/**
 * 0.3.0: datos obligatorios del distribuidor (negocio, dirección y contacto) y solicitudes para
 * ser distribuidor (zona, por qué y nota interna). Añade las columnas sin perder solicitudes. Lo
 * mismo hace `pnpm tienda:pro`.
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_0_3_0(ZementPro $module): bool
{
    return ZementProRequest::migrate();
}
