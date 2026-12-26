<?php
declare(strict_types=1);

namespace Rkp\Base\Model\ResourceModel\OptOut;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Rkp\Base\Model\OptOut as Model;
use Rkp\Base\Model\ResourceModel\OptOut as Resource;

class Collection extends AbstractCollection
{
    /**
     * @var mixed
     */
    protected $_idFieldName = 'entity_id';

    /**
     * Set the resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Model::class, Resource::class);
    }
}
