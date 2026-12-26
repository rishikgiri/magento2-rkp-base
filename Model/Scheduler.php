<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Runs the items of a table when they are due, one at a time, and records the result.
 */
class Scheduler
{
    /** A run that takes longer than this has crashed */
    private const STALE_SECONDS = 7200;

    /**
     * @param Logger $logger
     */
    public function __construct(private readonly Logger $logger)
    {
    }

    /**
     * Run due
     *
     * @param AbstractCollection $collection
     * @param callable $job gets the item, and returns a short text about the result
     * @return void
     */
    public function runDue(AbstractCollection $collection, callable $job): void
    {
        $collection
            ->addFieldToFilter('next_run_at', ['notnull' => true])
            ->addFieldToFilter('next_run_at', ['lteq' => gmdate('Y-m-d H:i:s')])
            ->setOrder('next_run_at', 'ASC');
        foreach ($collection as $item) {
            $this->run($item, $job);
        }
    }

    /**
     * Run
     *
     * @param mixed $item
     * @param callable $job
     * @return bool|null whether it worked, or null when it's already running
     */
    public function run($item, callable $job): ?bool
    {
        $resource = $item->getResource();
        $connection = $resource->getConnection();
        $table = $resource->getMainTable();
        $claimed = $connection->update(
            $table,
            ['last_status' => 'running', 'last_run_at' => gmdate('Y-m-d H:i:s')],
            [
                'entity_id = ?' => (int) $item->getId(),
                "last_status IS NULL OR last_status <> 'running' OR last_run_at < ?" => gmdate(
                    'Y-m-d H:i:s',
                    time() - self::STALE_SECONDS
                )
            ]
        );
        if (!$claimed) {
            return null;
        }
        $success = false;
        try {
            $message = (string) $job($item);
            $success = true;
        } catch (LocalizedException $e) {
            $message = $e->getMessage();
        } catch (\Throwable $e) {
            $this->logger->error($e);
            $message = 'Something went wrong. See var/log/rkp.log.';
        }
        $interval = (int) $item->getData('interval_minutes');
        $connection->update(
            $table,
            [
                'last_status' => $success ? 'success' : 'error',
                'last_message' => mb_substr($message, 0, 5000),
                'next_run_at' =>
                    $interval && $item->getData('is_active') ? gmdate('Y-m-d H:i:s', time() + $interval * 60) : null
            ],
            ['entity_id = ?' => (int) $item->getId()]
        );
        $item->setData('last_message', $message);
        return $success;
    }
}
