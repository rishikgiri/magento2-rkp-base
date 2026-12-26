<?php
declare(strict_types=1);

namespace Rkp\Base\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class OptOut extends AbstractDb
{
    /**
     * Set the resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('rkp_base_optout', 'entity_id');
    }
}
