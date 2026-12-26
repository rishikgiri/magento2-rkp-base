<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

/**
 * For models with the schedule columns: works out when to run next.
 */
trait Schedulable
{
    /**
     * Check the values before saving
     *
     * @return $this
     */
    public function beforeSave()
    {
        $this->check();
        $interval = (int) $this->getData('interval_minutes');
        if (!$this->getData('is_active') || !$interval) {
            $this->setData('next_run_at', null);
        } elseif (!$this->getData('next_run_at') ||
            ($this->getOrigData('interval_minutes') !== null &&
                (int) $this->getOrigData('interval_minutes') !== $interval)
        ) {
            $this->setData('next_run_at', gmdate('Y-m-d H:i:s'));
        }
        if (!$this->getData('last_status')) {
            $this->setData('last_status', 'waiting');
        }
        return parent::beforeSave();
    }

    /**
     * Override to check the settings. Throw a LocalizedException when something is wrong.
     *
     * @return void
     */
    protected function check(): void
    {
    }
}
