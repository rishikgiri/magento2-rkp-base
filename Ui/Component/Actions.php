<?php
declare(strict_types=1);

namespace Rkp\Base\Ui\Component;

use Magento\Ui\Component\Listing\Columns\Column;

/**
 * The links in the last column of a grid.
 */
class Actions extends Column
{
    /**
     * Prepare data source
     *
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource): array
    {
        foreach ($dataSource['data']['items'] ?? [] as $index => $item) {
            foreach ($this->getData('links') ?: [] as $name => $link) {
                $action = [
                    'href' => $this->getContext()->getUrl($link['path'], ['id' => $item['entity_id']]),
                    'label' => __($link['label']),
                    'post' => (bool) $link['post']
                ];
                if (!empty($link['confirm'])) {
                    $action['confirm'] = ['title' => __($link['label']), 'message' => __($link['confirm'])];
                }
                $dataSource['data']['items'][$index][$this->getData('name')][$name] = $action;
            }
        }
        return $dataSource;
    }
}
