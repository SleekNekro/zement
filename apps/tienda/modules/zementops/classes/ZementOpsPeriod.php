<?php

/**
 * Periodo de las estadísticas del circuito: atajos (este mes, mes anterior, este año, últimos 12
 * meses) o fechas a mano. Sin PrestaShop, para poder probarlo (tests/ops-rules.php).
 */

declare(strict_types=1);

final class ZementOpsPeriod
{
    public const PRESETS = [
        'month' => 'Este mes',
        'last_month' => 'Mes anterior',
        'year' => 'Este año',
        'last_12' => 'Últimos 12 meses',
        'custom' => 'Fechas a mano',
    ];

    public function __construct(
        public readonly string $preset,
        public readonly string $from,
        public readonly string $to,
    ) {
    }

    /** Fechas en Y-m-d; un atajo desconocido es «este mes» y unas fechas al revés se ordenan. */
    public static function resolve(string $preset, string $from, string $to, DateTimeImmutable $today): self
    {
        $day = $today->setTime(0, 0);

        return match ($preset) {
            'last_month' => new self($preset, $day->modify('first day of last month')->format('Y-m-d'), $day->modify('last day of last month')->format('Y-m-d')),
            'year' => new self($preset, $day->format('Y') . '-01-01', $day->format('Y-m-d')),
            'last_12' => new self($preset, $day->modify('first day of this month')->modify('-11 months')->format('Y-m-d'), $day->format('Y-m-d')),
            'custom' => self::custom($from, $to, $day),
            default => new self('month', $day->modify('first day of this month')->format('Y-m-d'), $day->format('Y-m-d')),
        };
    }

    public function label(): string
    {
        return self::PRESETS[$this->preset] . ' (' . self::display($this->from) . ' – ' . self::display($this->to) . ')';
    }

    private static function custom(string $from, string $to, DateTimeImmutable $today): self
    {
        $start = self::parse($from) ?? $today->modify('first day of this month');
        $end = self::parse($to) ?? $today;
        if ($start > $end) {
            [$start, $end] = [$end, $start];
        }

        return new self('custom', $start->format('Y-m-d'), $end->format('Y-m-d'));
    }

    private static function parse(string $date): ?DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $parsed : null;
    }

    private static function display(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
