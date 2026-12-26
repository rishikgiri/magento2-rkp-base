<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NoSuchEntityException;

abstract class AbstractEdit extends AbstractEntity implements HttpGetActionInterface
{
    /**
     * @var string
     */
    protected string $title = '';
    /**
     * @var string
     */
    protected string $menu = '';

    /**
     * Run it
     *
     * @return mixed
     */
    public function execute()
    {
        $id = (int) $this->getRequest()->getParam('id');
        try {
            $title = $id ? __('%1 %2', __($this->title), $this->load($id)->getId()) : __('New: %1', __($this->title));
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        }
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu($this->menu);
        $page->getConfig()->getTitle()->prepend($title);
        return $page;
    }
}
