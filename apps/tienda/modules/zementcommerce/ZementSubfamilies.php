<?php

/**
 * Subfamilias de la tienda como filtro de su familia: una subfamilia no tiene página propia, se ve
 * en la de su familia con `?sub=<clave>` (la clave de catalog.json, estable entre instalaciones).
 *
 * Fuente: ZEMENT_CATEGORIES (clave => id_category, lo guarda import-catalog.php). Es subfamilia
 * toda categoría de la lista cuyo padre no es la categoría de inicio. La usan zementcommerce
 * (filtro, migas de pan, redirecciones y enlaces estables) y zementhome (menú «Compra por familia»).
 */

declare(strict_types=1);

final class ZementSubfamilies
{
    public const PARAM = 'sub';

    /** @var array<int, array{key: string, family: int, active: bool}>|null id => datos */
    private static ?array $all = null;

    /** @return array<int, array{key: string, family: int, active: bool}> */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }

        self::$all = [];
        $keys = json_decode((string) Configuration::get('ZEMENT_CATEGORIES'), true) ?: [];
        $ids = array_map('intval', array_values($keys));
        if ($ids === []) {
            return self::$all;
        }

        $home = (int) Configuration::get('PS_HOME_CATEGORY');
        $byId = array_flip(array_map('intval', $keys));
        $rows = Db::getInstance()->executeS(
            'SELECT id_category, id_parent, active FROM `' . _DB_PREFIX_ . 'category`
            WHERE id_category IN (' . implode(',', $ids) . ')'
        ) ?: [];
        foreach ($rows as $row) {
            $id = (int) $row['id_category'];
            if ((int) $row['id_parent'] !== $home && isset($byId[$id])) {
                self::$all[$id] = [
                    'key' => (string) $byId[$id],
                    'family' => (int) $row['id_parent'],
                    'active' => (bool) $row['active'],
                ];
            }
        }

        return self::$all;
    }

    public static function isSubfamily(int $categoryId): bool
    {
        return isset(self::all()[$categoryId]);
    }

    /** id de la subfamilia activa de esa clave dentro de la familia, o null. */
    public static function idInFamily(string $key, int $familyId): ?int
    {
        foreach (self::all() as $id => $sub) {
            if ($sub['key'] === $key && $sub['family'] === $familyId && $sub['active']) {
                return $id;
            }
        }

        return null;
    }

    /** Subfamilias activas de una familia, en el orden del catálogo (posición). @return list<int> */
    public static function ofFamily(int $familyId): array
    {
        $ids = array_keys(array_filter(self::all(), fn (array $sub): bool => $sub['family'] === $familyId && $sub['active']));
        if ($ids === []) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT id_category FROM `' . _DB_PREFIX_ . 'category` WHERE id_category IN (' . implode(',', $ids) . ')
            ORDER BY position'
        ) ?: [];

        return array_map('intval', array_column($rows, 'id_category'));
    }

    /** Página de la familia con la subfamilia filtrada. */
    public static function url(Link $link, int $subfamilyId, ?int $idLang = null): ?string
    {
        $sub = self::all()[$subfamilyId] ?? null;
        if ($sub === null) {
            return null;
        }
        $family = $link->getCategoryLink($sub['family'], null, $idLang);

        return $family . (str_contains($family, '?') ? '&' : '?') . self::PARAM . '=' . rawurlencode($sub['key']);
    }
}
