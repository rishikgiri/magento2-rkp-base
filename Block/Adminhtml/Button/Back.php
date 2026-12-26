<?php
declare(strict_types=1);

namespace Rkp\Base\Block\Adminhtml\Button;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class Back implements ButtonProviderInterface
{
    /**
     * @param UrlInterface $url
     */
    public function __construct(private readonly UrlInterface $url)
    {
    }

    /**
     * Get the button
     *
     * @return array
     */
    public function getButtonData(): array
    {
        return [
            'label' => __('Back'),
            'on_click' => sprintf("location.href = '%s';", $this->url->getUrl('*/*/index')),
            'class' => 'back',
            'sort_order' => 10
        ];
    }
}
