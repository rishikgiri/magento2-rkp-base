<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

abstract class AbstractIndex extends Action implements HttpGetActionInterface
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
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu($this->menu);
        $page
            ->getConfig()
            ->getTitle()
            ->prepend(__($this->title));
        return $page;
    }
}
