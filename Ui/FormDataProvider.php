<?php
declare(strict_types=1);

namespace Rkp\Base\Ui;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Magento\Ui\DataProvider\AbstractDataProvider;

class FormDataProvider extends AbstractDataProvider
{
    /**
     * @param mixed $name
     * @param mixed $primaryFieldName
     * @param mixed $requestFieldName
     * @param AbstractCollection $collection set in di.xml
     * @param DataPersistorInterface $dataPersistor
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        AbstractCollection $collection,
        private readonly DataPersistorInterface $dataPersistor,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collection;
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * Get the values of the form
     *
     * @return array
     */
    public function getData(): array
    {
        $data = [];
        foreach ($this->collection->getItems() as $item) {
            $data[$item->getId()] = $item->getData();
            foreach ($data[$item->getId()] as $field => $value) {
                if ((string) $value !== '' && str_ends_with($field, '_secret')) {
                    $data[$item->getId()][$field] = '******';
                }
            }
        }
        // Bring back what the user typed when saving failed.
        $key = 'rkp_form_' . $this->collection->getMainTable();
        $typed = $this->dataPersistor->get($key);
        if ($typed) {
            $id = $typed['entity_id'] ?? '';
            $data[$id] = $typed + ($data[$id] ?? []);
            $this->dataPersistor->clear($key);
        }
        return $data;
    }
}
