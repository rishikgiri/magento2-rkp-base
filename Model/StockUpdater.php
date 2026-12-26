<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\InventoryApi\Api\Data\SourceItemInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;

/**
 * Sets the quantities of one warehouse, and saves only what changed.
 */
class StockUpdater
{
    private const BATCH = 500;

    /**
     * @param ResourceConnection $resource
     * @param SourceItemInterfaceFactory $sourceItemFactory
     * @param SourceItemsSaveInterface $sourceItemsSave
     */
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly SourceItemInterfaceFactory $sourceItemFactory,
        private readonly SourceItemsSaveInterface $sourceItemsSave
    ) {
    }

    /**
     * Update
     *
     * @param string $source
     * @param array $quantities by SKU
     * @param int $buffer
     * @param bool $missingToZero
     * @return array{changes: array, unknown: int, kept: int} kept is the number of missing products that were not set to 0
     */
    public function update(string $source, array $quantities, int $buffer = 0, bool $missingToZero = false): array
    {
        $wanted = [];
        foreach ($quantities as $sku => $qty) {
            $key = mb_strtolower((string) $sku);
            // The same SKU can be on several shelves.
            $wanted[$key] = ['sku' => (string) $sku, 'qty' => ($wanted[$key]['qty'] ?? 0) + (float) $qty];
        }
        $products = $this->existingProducts(array_column($wanted, 'sku'));
        $current = $this->current($source);
        $changes = [];
        foreach ($wanted as $key => $item) {
            if (isset($products[$key])) {
                $this->compare(
                    $changes,
                    $products[$key],
                    (float) max(0, $item['qty'] - $buffer),
                    $current[$key] ?? null
                );
            }
        }
        $kept = 0;
        if ($missingToZero) {
            $missing = array_diff_key($current, $wanted);
            if (count($missing) * 2 > count($current)) {
                $kept = count($missing); // the file is probably cut off
            } else {
                foreach ($missing as $item) {
                    $this->compare($changes, $item['sku'], 0.0, $item);
                }
            }
        }
        foreach (array_chunk($changes, self::BATCH) as $batch) {
            $this->save($batch, $source);
        }
        return ['changes' => $changes, 'unknown' => count(array_diff_key($wanted, $products)), 'kept' => $kept];
    }

    /**
     * Compare
     *
     * @param array $changes
     * @param string $sku
     * @param float $qty
     * @param array|null $current
     * @return void
     */
    private function compare(array &$changes, string $sku, float $qty, ?array $current): void
    {
        $status = $qty > 0 ? SourceItemInterface::STATUS_IN_STOCK : SourceItemInterface::STATUS_OUT_OF_STOCK;
        if (!$current ||
            abs((float) $current['quantity'] - $qty) > 0.00001 ||
            ($qty > 0 && (int) $current['status'] !== $status)
        ) {
            $changes[] = ['sku' => $sku, 'qty' => $qty, 'status' => $status, 'old' => $current['quantity'] ?? null];
        }
    }

    /**
     * Save
     *
     * @param array $batch
     * @param string $source
     * @return void
     */
    private function save(array $batch, string $source): void
    {
        $items = [];
        foreach ($batch as $change) {
            $item = $this->sourceItemFactory->create();
            $item->setSourceCode($source);
            $item->setSku($change['sku']);
            $item->setQuantity($change['qty']);
            $item->setStatus($change['status']);
            $items[] = $item;
        }
        $this->sourceItemsSave->execute($items);
    }

    /**
     * Existing products
     *
     * @param array $skus
     * @return array<string, string> the SKU as it is in the catalog, by lower-case SKU
     */
    private function existingProducts(array $skus): array
    {
        $connection = $this->resource->getConnection();
        $found = [];
        foreach (array_chunk($skus, 1000) as $chunk) {
            $select = $connection
                ->select()
                ->from($this->resource->getTableName('catalog_product_entity'), 'sku')
                ->where('sku IN (?)', $chunk)
                ->where('type_id IN (?)', ['simple', 'virtual', 'downloadable']);
            foreach ($connection->fetchCol($select) as $sku) {
                $found[mb_strtolower($sku)] = $sku;
            }
        }
        return $found;
    }

    /**
     * Current
     *
     * @param string $source
     * @return array
     */
    private function current(string $source): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection
            ->select()
            ->from($this->resource->getTableName('inventory_source_item'), ['sku', 'quantity', 'status'])
            ->where('source_code = ?', $source);
        $current = [];
        foreach ($connection->fetchAll($select) as $item) {
            $current[mb_strtolower($item['sku'])] = $item;
        }
        return $current;
    }
}
