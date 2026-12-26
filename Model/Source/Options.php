<?php
declare(strict_types=1);

namespace Rkp\Base\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * A list of options set in di.xml.
 */
class Options implements OptionSourceInterface
{
    /**
     * @param array $options
     */
    public function __construct(private readonly array $options = [])
    {
    }

    /**
     * Get the options
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        $result = [];
        foreach ($this->options as $value => $label) {
            $result[] = ['value' => (string) $value, 'label' => __($label)];
        }
        return $result;
    }
}
