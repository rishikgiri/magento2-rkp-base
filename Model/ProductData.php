<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\InventorySalesApi\Api\Data\SalesChannelInterface;
use Magento\InventorySalesApi\Api\GetProductSalableQtyInterface;
use Magento\InventorySalesApi\Api\StockResolverInterface;

/**
 * Reads one field of a product as text, for feeds and exports.
 */
class ProductData
{
    /**
     * @var array
     */
    private array $categories = [];

    /**
     * @param MediaConfig $mediaConfig
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param StockResolverInterface $stockResolver
     * @param GetProductSalableQtyInterface $salableQty
     */
    public function __construct(
        private readonly MediaConfig $mediaConfig,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly StockResolverInterface $stockResolver,
        private readonly GetProductSalableQtyInterface $salableQty
    ) {
    }

    /**
     * Get
     *
     * @param Product $product
     * @param string $field
     * @return string
     */
    public function get(Product $product, string $field): string
    {
        $value = match ($field) {
            'id' => $product->getId(),
            'type' => $product->getTypeId(),
            'url' => $product->getProductUrl(),
            'image_url' => $this->image($product->getData('image')),
            'additional_images' => $this->gallery($product),
            'final_price' => round((float) $product->getFinalPrice(), 2),
            'price' => round((float) $product->getPrice(), 2),
            'price_with_currency' => $this->money($product, (float) $product->getPrice()),
            'final_price_with_currency' => $this->money($product, (float) $product->getFinalPrice()),
            'currency' => $product->getStore()->getBaseCurrencyCode(),
            'qty' => $this->qty($product),
            'availability' => $product->isSalable() ? 'in_stock' : 'out_of_stock',
            'category' => $this->category($product, false),
            'category_path' => $this->category($product, true),
            default => $this->attribute($product, $field)
        };
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Attribute
     *
     * @param Product $product
     * @param string $code
     * @return string
     */
    private function attribute(Product $product, string $code): string
    {
        $value = $product->getData($code);
        if ($value === null || $value === '' || is_array($value)) {
            return is_array($value) ? implode(', ', array_filter($value, 'is_scalar')) : '';
        }
        $attribute = $product->getResource()->getAttribute($code);
        if ($attribute && $attribute->usesSource()) {
            $text = $attribute->setStoreId($product->getStoreId())->getSource()->getOptionText($value);
            return is_array($text) ? implode(', ', $text) : (string) $text;
        }
        return (string) $value;
    }

    /**
     * Money
     *
     * @param Product $product
     * @param float $price
     * @return string
     */
    private function money(Product $product, float $price): string
    {
        return number_format($price, 2, '.', '') . ' ' . $product->getStore()->getBaseCurrencyCode();
    }

    /**
     * Image
     *
     * @param string|null $file
     * @return string
     */
    private function image(?string $file): string
    {
        return $file && $file !== 'no_selection' ? $this->mediaConfig->getMediaUrl($file) : '';
    }

    /**
     * Gallery
     *
     * @param Product $product
     * @return string
     */
    private function gallery(Product $product): string
    {
        $images = [];
        foreach ($product->getMediaGalleryImages() ?: [] as $image) {
            if ($image->getFile() !== $product->getData('image')) {
                $images[] = $image->getUrl();
            }
        }
        return implode(',', array_slice($images, 0, 10));
    }

    /**
     * Qty
     *
     * @param Product $product
     * @return float
     */
    private function qty(Product $product): float
    {
        try {
            $stock = $this->stockResolver->execute(
                SalesChannelInterface::TYPE_WEBSITE,
                $product->getStore()->getWebsite()->getCode()
            );
            return $this->salableQty->execute((string) $product->getSku(), (int) $stock->getStockId());
        } catch (LocalizedException $e) {
            return 0.0; // products without own stock, such as configurable ones
        }
    }

    /**
     * The deepest category of the product.
     *
     * @param Product $product
     * @param bool $withParents
     * @return string
     */
    private function category(Product $product, bool $withParents): string
    {
        $storeId = (int) $product->getStoreId();
        if (!isset($this->categories[$storeId])) {
            $this->categories[$storeId] = [];
            $collection = $this->categoryCollectionFactory
                ->create()
                ->setStoreId($storeId)
                ->addAttributeToSelect('name')
                ->addFieldToFilter('level', ['gt' => 1]);
            foreach ($collection as $category) {
                $this->categories[$storeId][$category->getId()] = [
                    'name' => $category->getName(),
                    'path' => explode('/', (string) $category->getPath())
                ];
            }
        }
        $best = [];
        foreach ($product->getCategoryIds() as $id) {
            $path = $this->categories[$storeId][$id]['path'] ?? [];
            $best = count($path) > count($best) ? $path : $best;
        }
        $names = array_filter(array_map(fn($id) => $this->categories[$storeId][$id]['name'] ?? '', $best));
        return $withParents ? implode(' > ', $names) : (string) end($names);
    }
}
