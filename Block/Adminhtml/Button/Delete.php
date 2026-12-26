<?php
declare(strict_types=1);

namespace Rkp\Base\Block\Adminhtml\Button;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class Delete implements ButtonProviderInterface
{
    /**
     * @param UrlInterface $url
     * @param RequestInterface $request
     */
    public function __construct(private readonly UrlInterface $url, private readonly RequestInterface $request)
    {
    }

    /**
     * Get the button
     *
     * @return array
     */
    public function getButtonData(): array
    {
        $id = (int) $this->request->getParam('id');
        if (!$id) {
            return [];
        }
        return [
            'label' => __('Delete'),
            'class' => 'delete',
            'on_click' => sprintf(
                "deleteConfirm('%s', '%s', {data: {}})",
                __('Delete this item?'),
                $this->url->getUrl('*/*/delete', ['id' => $id])
            ),
            'sort_order' => 20
        ];
    }
}
