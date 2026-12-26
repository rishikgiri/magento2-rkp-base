<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

use Magento\Framework\App\Action\HttpPostActionInterface;

/**
 * Makes an item due now. The next cron run picks it up, so a long job never blocks the admin.
 */
abstract class AbstractRun extends AbstractEntity implements HttpPostActionInterface
{
    /**
     * Run it
     *
     * @return mixed
     */
    public function execute()
    {
        return $this->attempt(function () {
            $id = $this->load((int) $this->getRequest()->getParam('id'))->getId();
            $this->resource
                ->getConnection()
                ->update(
                    $this->resource->getMainTable(),
                    ['next_run_at' => gmdate('Y-m-d H:i:s')],
                    ['entity_id = ?' => (int) $id]
                );
            return __('It will start within a minute or two. Refresh this page to see the result.');
        });
    }
}
