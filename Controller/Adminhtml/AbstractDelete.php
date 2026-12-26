<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

use Magento\Framework\App\Action\HttpPostActionInterface;

abstract class AbstractDelete extends AbstractEntity implements HttpPostActionInterface
{
    /**
     * Run it
     *
     * @return mixed
     */
    public function execute()
    {
        return $this->attempt(function () {
            $this->resource->delete($this->load((int) $this->getRequest()->getParam('id')));
            return __('Deleted.');
        });
    }
}
