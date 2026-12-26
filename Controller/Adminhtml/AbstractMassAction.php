<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Runs something for each selected row of a grid.
 */
abstract class AbstractMassAction extends Action implements HttpPostActionInterface
{
    /**
     * @var string
     */
    protected string $redirect = '*/*/index';

    /**
     * @param Context $context
     * @param Filter $filter
     * @param AbstractDb $collection set in di.xml
     */
    public function __construct(Context $context, protected readonly Filter $filter, protected AbstractDb $collection)
    {
        parent::__construct($context);
    }

    /**
     * Process one item
     *
     * @param mixed $item
     * @return void
     * @throws LocalizedException when the item can't be processed
     */
    abstract protected function process($item): void;

    /**
     * Run it
     *
     * @return mixed
     */
    public function execute()
    {
        $done = 0;
        $errors = [];
        try {
            foreach ($this->filter->getCollection($this->collection) as $item) {
                try {
                    $this->process($item);
                    $done++;
                } catch (LocalizedException $e) {
                    $errors[] = $this->label($item) . ': ' . $e->getMessage();
                }
            }
        } catch (LocalizedException $e) {
            $errors[] = $e->getMessage();
        } catch (\Throwable $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong. See the exception log.'));
        }
        if ($done) {
            $this->messageManager->addSuccessMessage(__('%1 done.', $done));
        }
        foreach (array_slice($errors, 0, 10) as $error) {
            $this->messageManager->addErrorMessage($error);
        }
        if (count($errors) > 10) {
            $this->messageManager->addErrorMessage(__('%1 more were skipped.', count($errors) - 10));
        }
        return $this->resultRedirectFactory->create()->setPath($this->redirect);
    }

    /**
     * Get a name for messages
     *
     * @param mixed $item
     * @return string
     */
    protected function label($item): string
    {
        return '#' . $item->getId();
    }
}
