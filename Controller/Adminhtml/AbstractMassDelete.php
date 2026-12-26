<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

abstract class AbstractMassDelete extends AbstractMassAction
{
    /**
     * Process one item
     *
     * @param mixed $item
     * @return void
     */
    protected function process($item): void
    {
        $resource = $item->getResource();
        $resource->delete($item);
    }
}
