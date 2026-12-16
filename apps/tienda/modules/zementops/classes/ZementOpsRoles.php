<?php

/**
 * Roles del circuito (especificación del 16/12/2026) y qué puede hacer cada uno:
 *
 * - administración: cobros, autorización, bloqueos y cancelaciones (más adelante, facturas y
 *   contabilización);
 * - operaciones: fabricación y carga (reenviar a Satine y validar la salida con diferencias);
 * - dirección: control y estadísticas (consulta y la pestaña Control y estadísticas);
 * - comercial: consulta.
 *
 * El rol sale del perfil del empleado (ZEMENTOPS_PROFILE_ROLES: id_profile => rol, lo guarda
 * setup-ops.php). El SuperAdmin lo puede todo.
 */

declare(strict_types=1);

final class ZementOpsRoles
{
    public const ADMINISTRATION = 'administration';
    public const OPERATIONS = 'operations';
    public const MANAGEMENT = 'management';
    public const SALES = 'sales';

    public const CONFIG = 'ZEMENTOPS_PROFILE_ROLES';

    /** Acción => roles que la pueden hacer. */
    private const ACTIONS = [
        'view' => [self::ADMINISTRATION, self::OPERATIONS, self::MANAGEMENT, self::SALES],
        'note' => [self::ADMINISTRATION, self::OPERATIONS, self::MANAGEMENT],
        'payment' => [self::ADMINISTRATION],
        'authorize' => [self::ADMINISTRATION],
        'block' => [self::ADMINISTRATION],
        'cancel' => [self::ADMINISTRATION],
        'delivery' => [self::ADMINISTRATION, self::OPERATIONS],
        'stats' => [self::ADMINISTRATION, self::MANAGEMENT],
    ];

    public const NAMES = [
        self::ADMINISTRATION => 'Administración',
        self::OPERATIONS => 'Operaciones',
        self::MANAGEMENT => 'Dirección',
        self::SALES => 'Comercial',
    ];

    public static function can(?Employee $employee, string $action): bool
    {
        if ($employee === null || !$employee->id) {
            return false;
        }
        if ((int) $employee->id_profile === (int) _PS_ADMIN_PROFILE_) {
            return true;
        }
        $role = self::roleOf((int) $employee->id_profile);

        return $role !== null && in_array($role, self::ACTIONS[$action] ?? [], true);
    }

    public static function roleOf(int $idProfile): ?string
    {
        $roles = json_decode((string) Configuration::get(self::CONFIG), true);

        return is_array($roles) && isset($roles[$idProfile]) ? (string) $roles[$idProfile] : null;
    }
}
