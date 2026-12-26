<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Magento\ImportExport\Model\Import;
use Magento\ImportExport\Model\Import\ErrorProcessing\ProcessingErrorAggregatorInterface;
use Magento\ImportExport\Model\Import\Source\CsvFactory;
use Magento\ImportExport\Model\ImportFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Hands rows with Magento's import columns to Magento's own product import.
 */
class ProductImporter
{
    private const FOLDER = 'rkp_import/';

    /**
     * @param FileWriter $writer
     * @param Filesystem $filesystem
     * @param ImportFactory $importFactory
     * @param CsvFactory $csvFactory
     * @param ResourceConnection $resource
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly FileWriter $writer,
        private readonly Filesystem $filesystem,
        private readonly ImportFactory $importFactory,
        private readonly CsvFactory $csvFactory,
        private readonly ResourceConnection $resource,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Run
     *
     * @param array[] $rows with the same keys, and a sku in each
     * @param bool $defaults fill in the fields that a new product needs
     * @param string $name for the temporary files
     * @return string a short text about the result
     * @throws LocalizedException when nothing could be imported
     */
    public function run(array $rows, bool $defaults, string $name): string
    {
        $new = $existing = [];
        $noSku = 0;
        foreach (array_chunk($rows, 1000) as $chunk) {
            $mapped = [];
            foreach ($chunk as $row) {
                $row = array_map([$this, 'text'], $row);
                $row['sku'] = trim($row['sku']);
                if ($row['sku'] === '') {
                    $noSku++;
                    continue;
                }
                $mapped[] = $row;
            }
            $known = $this->existingSkus(array_column($mapped, 'sku'));
            foreach ($mapped as $row) {
                if (isset($known[mb_strtolower($row['sku'])])) {
                    $existing[] = $row;
                } else {
                    $new[] = $defaults ? $this->withDefaults($row) : $row;
                }
            }
        }
        // New products need more columns. In one file, the extra columns would be empty for the others.
        $result = $failed = [];
        foreach (['new' => $new, 'existing' => $existing] as $kind => $group) {
            try {
                $result[] = $this->import($group, $kind, $name);
            } catch (LocalizedException $e) {
                $failed[] = $e->getMessage();
            }
        }
        $result = array_filter($result);
        if (!$result) {
            throw new LocalizedException(__(implode(' ', $failed) ?: 'No row has a SKU.'));
        }
        array_push($result, ...$failed);
        if ($noSku) {
            $result[] = (string) __('%1 rows have no SKU.', $noSku);
        }
        return implode(' ', $result);
    }

    /**
     * Import
     *
     * @param array $rows
     * @param string $kind
     * @param string $name
     * @return string
     */
    private function import(array $rows, string $kind, string $name): string
    {
        if (!$rows) {
            return '';
        }
        $file = self::FOLDER . $name . '_' . $kind . '.csv';
        $total = count($rows);
        $import = $this->validate($rows, $file);
        $problems = $bad = [];
        foreach ($import->getErrorAggregator()->getAllErrors() as $error) {
            $row = $error->getRowNumber();
            if ($row !== null) {
                $bad[$row] = true;
            }
            $sku = $rows[$row]['sku'] ?? '';
            $problems[] = ($sku !== '' ? $sku . ': ' : '') . $error->getErrorMessage();
        }
        if ($bad) {
            // Magento skips every row after a bad one in the same process, so the bad rows have to go first.
            $rows = array_values(array_diff_key($rows, $bad));
            $import = $rows ? $this->validate($rows, $file) : null;
        }
        $details = $problems ? ' ' . implode('; ', array_slice(array_unique($problems), 0, 10)) . '.' : '';
        if (!$import || !$import->getValidatedIds()) {
            throw new LocalizedException(__('Nothing was imported.%1', $details));
        }
        $import->importSource();
        $import->invalidateIndex();
        return __(
            '%1 products: %2 created, %3 updated, %4 skipped.',
            $kind === 'new' ? __('New') : __('Existing'),
            (int) $import->getCreatedItemsCount(),
            (int) $import->getUpdatedItemsCount(),
            $total - count($rows)
        ) . $details;
    }

    /**
     * Validate
     *
     * @param array $rows
     * @param string $file
     * @return Import
     */
    private function validate(array $rows, string $file): Import
    {
        $this->writer->write($rows, $file, 'csv');
        $import = $this->importFactory->create();
        $import->setData([
            'entity' => 'catalog_product',
            'behavior' => Import::BEHAVIOR_APPEND,
            Import::FIELD_NAME_VALIDATION_STRATEGY =>
                ProcessingErrorAggregatorInterface::VALIDATION_STRATEGY_SKIP_ERRORS,
            Import::FIELD_NAME_ALLOWED_ERROR_COUNT => count($rows) + 1,
            Import::FIELD_FIELD_SEPARATOR => ',',
            Import::FIELD_FIELD_MULTIPLE_VALUE_SEPARATOR => Import::DEFAULT_GLOBAL_MULTI_VALUE_SEPARATOR,
            Import::FIELD_EMPTY_ATTRIBUTE_VALUE_CONSTANT => Import::DEFAULT_EMPTY_ATTRIBUTE_VALUE_CONSTANT
        ]);
        $directory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $import->validateSource($this->csvFactory->create(['file' => $file, 'directory' => $directory]));
        return $import;
    }

    /**
     * With defaults
     *
     * @param array $row
     * @return array
     */
    private function withDefaults(array $row): array
    {
        $website = $this->storeManager->getDefaultStoreView()->getWebsite()->getCode();
        $defaults = [
            'attribute_set_code' => 'Default',
            'product_type' => 'simple',
            'product_websites' => $website,
            'product_online' => '1',
            'visibility' => 'Catalog, Search',
            'tax_class_name' => 'Taxable Goods'
        ];
        foreach ($defaults as $column => $value) {
            if (($row[$column] ?? '') === '') {
                $row[$column] = $value;
            }
        }
        return $row;
    }

    /**
     * Existing skus
     *
     * @param array $skus
     * @return array<string, true> lower-case SKUs
     */
    private function existingSkus(array $skus): array
    {
        if (!$skus) {
            return [];
        }
        $connection = $this->resource->getConnection();
        $found = $connection->fetchCol(
            $connection
                ->select()
                ->from($this->resource->getTableName('catalog_product_entity'), 'sku')
                ->where('sku IN (?)', $skus)
        );
        return array_fill_keys(array_map('mb_strtolower', $found), true);
    }

    /**
     * Text
     *
     * @param mixed $value
     * @return string
     */
    private function text($value): string
    {
        if (is_array($value)) {
            return implode(',', array_filter($value, 'is_scalar'));
        }
        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }
}
