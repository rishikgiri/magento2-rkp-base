<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\Exception\LocalizedException;

/**
 * Reads "target = source" lines. A value in quotes is fixed text: status = "1".
 */
class Mapping
{
    /**
     * Parse
     *
     * @param string|null $text
     * @return array<string, string> target => source
     * @throws LocalizedException
     */
    public function parse(?string $text): array
    {
        $map = [];
        foreach (preg_split('/\R/', (string) $text) as $number => $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $parts = array_map('trim', explode('=', $line, 2));
            if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
                throw new LocalizedException(
                    __('Line %1 of the field mapping must look like: name = source', $number + 1)
                );
            }
            $map[$parts[0]] = $parts[1];
        }
        return $map;
    }

    /**
     * Builds a row from the source data. Use dots to go deeper: price.amount
     *
     * @param array $map
     * @param array $data
     * @return array
     */
    public function apply(array $map, array $data): array
    {
        $row = [];
        foreach ($map as $target => $source) {
            $row[$target] = $this->value($source, $data);
        }
        return $row;
    }

    /**
     * Value
     *
     * @param string $source
     * @param array $data
     * @return mixed
     */
    public function value(string $source, array $data)
    {
        if (preg_match('/^"(.*)"$/s', $source, $match)) {
            return $match[1];
        }
        if (array_key_exists($source, $data)) {
            return $data[$source];
        }
        $value = $data;
        foreach (explode('.', $source) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }
        return $value;
    }

    /**
     * Reads a SKU and a quantity from each row. Adds up rows with the same SKU.
     *
     * @param array $rows
     * @param string $skuField
     * @param string $qtyField
     * @return array{0: array<string|int, float>, 1: int} quantities by SKU, and the number of rows without a valid one
     */
    public function quantities(array $rows, string $skuField, string $qtyField): array
    {
        $quantities = [];
        $invalid = 0;
        foreach ($rows as $row) {
            $sku = $this->value($skuField, $row);
            $qty = $this->value($qtyField, $row);
            $sku = is_scalar($sku) ? trim((string) $sku) : '';
            $qty = is_scalar($qty) ? trim((string) $qty) : '';
            if ($sku === '' || !is_numeric($qty)) {
                $invalid++;
                continue;
            }
            $quantities[$sku] = ($quantities[$sku] ?? 0) + (float) $qty;
        }
        return [$quantities, $invalid];
    }

    /**
     * Turns dotted names into nested arrays: address.city becomes address > city.
     *
     * @param array $row
     * @return array
     */
    public function nest(array $row): array
    {
        $result = [];
        foreach ($row as $name => $value) {
            $place = &$result;
            foreach (explode('.', (string) $name) as $key) {
                if (!is_array($place)) {
                    $place = [];
                }
                $place = &$place[$key];
            }
            $place = $value;
            unset($place);
        }
        return $result;
    }
}
