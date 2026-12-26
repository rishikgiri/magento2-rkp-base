<?php
declare(strict_types=1);

namespace Rkp\Base\Controller\Adminhtml;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

abstract class AbstractSave extends AbstractEntity implements HttpPostActionInterface
{
    /**
     * @param Context $context
     * @param AbstractModel $model
     * @param AbstractDb $resource
     * @param DataPersistorInterface $dataPersistor
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        Context $context,
        AbstractModel $model,
        AbstractDb $resource,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly EncryptorInterface $encryptor
    ) {
        parent::__construct($context, $model, $resource);
    }

    /**
     * Run it
     *
     * @return mixed
     */
    public function execute()
    {
        $data = (array) $this->getRequest()->getPostValue();
        $id = (int) ($data['entity_id'] ?? 0);
        $redirect = $this->resultRedirectFactory->create();
        try {
            $model = $id ? $this->load($id) : $this->model;
            $model->addData($this->clean($data));
            $this->resource->save($model);
            $this->messageManager->addSuccessMessage(__('Saved.'));
            return $redirect->setPath('*/*/index');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addExceptionMessage($e, __('The item could not be saved. See the exception log.'));
        }
        unset($data['form_key'], $data['key']);
        $data = array_filter($data, fn($name) => !str_ends_with((string) $name, '_secret'), ARRAY_FILTER_USE_KEY);
        $this->dataPersistor->set('rkp_form_' . $this->resource->getMainTable(), $data);
        return $redirect->setPath('*/*/edit', $id ? ['id' => $id] : []);
    }

    /**
     * Keeps table columns that a person may set, and stores empty values as NULL where the table allows it.
     *
     * @param array $data
     * @return array
     */
    private function clean(array $data): array
    {
        $clean = [];
        foreach ($this->resource->getConnection()->describeTable($this->resource->getMainTable()) as $name => $column) {
            if (!array_key_exists($name, $data) || in_array($name, $this->protectedFields(), true)) {
                continue;
            }
            $value = is_array($data[$name]) ? implode(',', $data[$name]) : trim((string) $data[$name]);
            if (str_ends_with($name, '_secret') && $value !== '') {
                if (trim($value, '*') === '') {
                    continue; // the masked value was not changed
                }
                $value = $this->encryptor->encrypt($value);
            }
            $clean[$name] = $value === '' && $column['NULLABLE'] ? null : $value;
        }
        return $clean;
    }

    /**
     * Protected fields
     *
     * @return string[]
     */
    protected function protectedFields(): array
    {
        return ['entity_id', 'created_at', 'next_run_at', 'last_run_at', 'last_status', 'last_message'];
    }
}
