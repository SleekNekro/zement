<?php

/**
 * Cálculo de los portes de Zement a partir de data/shipping.json, sin depender de PrestaShop
 * (se prueba con tests/shipping-rates.php).
 *
 * - Paquetería: los envases se reparten en bultos de hasta «maxKg» (primero los más pesados, cada
 *   uno en el primer bulto donde quepa). Precio = bultos × tarifa del grupo de destino + recogida
 *   una sola vez, todo con IVA en la tarifa; se devuelve el neto.
 * - Palé completo: precio neto del código postal exacto, si el pedido no pasa de «maxKg».
 *
 * null = ese servicio no está disponible para el destino o el pedido (se pide presupuesto).
 */

declare(strict_types=1);

final class ZementShippingRates
{
    /** @param array<string, mixed> $data contenido de data/shipping.json */
    public function __construct(private readonly array $data)
    {
    }

    public static function fromFile(string $path): self
    {
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return new self($data);
    }

    /**
     * Neto (sin IVA) de la paquetería, o null si no hay tarifa para ese destino.
     *
     * @param list<float> $unitWeights peso en kg de cada envase del pedido (uno por unidad)
     * @param string $postcode vacío si aún no hay dirección (precio orientativo del país)
     */
    public function parcelNet(string $country, string $postcode, array $unitWeights): ?float
    {
        $group = $this->parcelGroup($country, $postcode);
        if ($group === null || $unitWeights === []) {
            return null;
        }

        $parcel = $this->data['parcel'];
        $price = (float) ($parcel['pricesWithVat'][$group][$parcel['class']] ?? 0);
        if ($price <= 0) {
            return null;
        }

        $withVat = $this->countParcels($unitWeights) * $price + (float) $parcel['pickupWithVat'];

        return round($withVat / (1 + (float) $parcel['vatRate'] / 100), 6);
    }

    /** Grupo de tarifa de la paquetería (ES_PEN, ES_BAL, PT, EURO_I…) o null si no se cubre. */
    public function parcelGroup(string $country, string $postcode): ?string
    {
        $parcel = $this->data['parcel'];
        $country = strtoupper($country);
        $postcode = self::normalizePostcode($postcode);
        $group = $parcel['countries'][$country] ?? null;
        if ($group === null) {
            return null;
        }

        $excluded = $parcel['excludedPostcodes'][$country] ?? null;
        if ($postcode !== '' && is_string($excluded) && preg_match('/' . $excluded . '/', $postcode)) {
            return null;
        }

        if ($country === 'ES' && $postcode !== '') {
            return $parcel['spainPrefixes'][substr($postcode, 0, 2)] ?? $group;
        }

        return $group;
    }

    /**
     * Bultos necesarios: cada envase entero en un bulto, sin pasar de «maxKg» por bulto. Un envase
     * que pese más que el límite va solo en el suyo.
     *
     * @param list<float> $unitWeights
     */
    public function countParcels(array $unitWeights): int
    {
        $max = (float) $this->data['parcel']['maxKg'];
        rsort($unitWeights);
        $parcels = [];

        foreach ($unitWeights as $weight) {
            foreach ($parcels as $index => $load) {
                if ($load + $weight <= $max) {
                    $parcels[$index] += $weight;

                    continue 2;
                }
            }
            $parcels[] = $weight;
        }

        return max(1, count($parcels));
    }

    /** Neto (sin IVA) del palé completo al código postal exacto, o null si no hay precio. */
    public function palletNet(string $country, string $postcode, float $netKg): ?float
    {
        $pallet = $this->data['pallet'];
        $postcode = self::normalizePostcode($postcode);
        if ($postcode === '' || $netKg > (float) $pallet['maxKg']) {
            return null;
        }

        foreach ($pallet['rates'] as $rate) {
            if ($rate['country'] === strtoupper($country) && self::normalizePostcode($rate['postcode']) === $postcode) {
                return (float) $rate['price'];
            }
        }

        return null;
    }

    /** CP sin espacios ni guiones y en mayúsculas, para comparar («1000-001» y «1000 001» → «1000001»). */
    public static function normalizePostcode(string $postcode): string
    {
        return strtoupper(preg_replace('/[\s-]+/', '', $postcode) ?? '');
    }
}
