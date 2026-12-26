<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * Base for actions that work on one item. The model and its resource are set in di.xml.
 */
abstract class AbstractEntity extends Action
{
    /**
     * @param Context $context
     * @param AbstractModel $model
     * @param AbstractDb $resource
     */
    public function __construct(Context $context, protected AbstractModel $model, protected AbstractDb $resource)
    {
        parent::__construct($context);
    }

    /**
     * Load
     *
     * @param int $id
     * @return AbstractModel
     * @throws NoSuchEntityException
     */
    protected function load(int $id): AbstractModel
    {
        $this->resource->load($this->model, $id);
        if (!$this->model->getId()) {
            throw new NoSuchEntityException(__('This item no longer exists.'));
        }
        return $this->model;
    }

    /**
     * Runs the action, shows the result and goes back to the grid.
     *
     * @param callable $action
     * @param string $path
     * @param array $params
     * @return mixed
     */
    protected function attempt(callable $action, string $path = '*/*/index', array $params = [])
    {
        try {
            $this->messageManager->addSuccessMessage($action());
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong. See the exception log.'));
        }
        return $this->resultRedirectFactory->create()->setPath($path, $params);
    }
}
