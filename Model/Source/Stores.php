<?php
declare(strict_types=1);

namespace Rkp\Base\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Store\Model\StoreManagerInterface;

class Stores implements OptionSourceInterface
{
    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    /**
     * Get the options
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '0', 'label' => __('All store views')]];
        foreach ($this->storeManager->getStores() as $store) {
            $options[] = [
                'value' => (string) $store->getId(),
                'label' => $store->getWebsite()->getName() . ' / ' . $store->getName()
            ];
        }
        return $options;
    }
}
