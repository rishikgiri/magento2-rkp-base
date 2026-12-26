<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\Model\AbstractModel;

class OptOut extends AbstractModel
{
    /**
     * Set the resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(ResourceModel\OptOut::class);
    }
}
