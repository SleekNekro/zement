<?php

/**
 * Formas de pago y transportistas: PrestaShop guarda qué formas de pago se ofrecen con cada
 * transportista (module_carrier, por referencia del transportista). Un transportista creado por
 * script no recibe ninguna, y un módulo de pago instalado después solo recibe los que ya había:
 * la caja diría «no hay métodos de pago disponibles».
 *
 * Zement no restringe pagos por transportista, así que cada módulo de pago instalado (activo o no:
 * así sirve también si se activa luego desde el back office) queda permitido con todos los
 * transportistas en uso. Lo usan setup-payments.php y setup-shipping.php.
 */

declare(strict_types=1);

final class PaymentCarriers
{
    /** @return int permisos añadidos (0 si ya estaban todos) */
    public static function allowAll(): int
    {
        $db = Db::getInstance();
        // Módulos de pago enganchados a la caja, activos o no (PaymentModule::getInstalledPaymentModules
        // solo da los activos en la tienda).
        $modules = array_map('intval', array_column($db->executeS(
            'SELECT DISTINCT hm.id_module FROM `' . _DB_PREFIX_ . 'hook_module` hm
            JOIN `' . _DB_PREFIX_ . 'hook` h ON h.id_hook = hm.id_hook WHERE h.name = \'paymentOptions\''
        ) ?: [], 'id_module'));
        $references = array_map('intval', array_column($db->executeS(
            'SELECT DISTINCT id_reference FROM `' . _DB_PREFIX_ . 'carrier` WHERE deleted = 0 AND active = 1'
        ) ?: [], 'id_reference'));
        $shops = array_map('intval', Shop::getShops(false, null, true));

        $added = 0;
        foreach ($modules as $idModule) {
            foreach ($shops as $idShop) {
                foreach ($references as $idReference) {
                    $db->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . 'module_carrier` (id_module, id_shop, id_reference)
                        VALUES (' . $idModule . ', ' . $idShop . ', ' . $idReference . ')');
                    $added += (int) $db->Affected_Rows();
                }
            }
        }

        return $added;
    }
}
