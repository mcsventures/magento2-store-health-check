<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Cron\Model\Schedule;
use Magento\Framework\App\ResourceConnection;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Cron jobs left in "running" status for more than an hour.
 */
class CronStuck extends AbstractCheck
{
    private const MAX_RUNNING_SECONDS = 3600;

    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'cron_stuck';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Cron jobs stuck in running';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('cron_schedule'), ['job_code', 'total' => 'COUNT(*)'])
            ->where('status = ?', Schedule::STATUS_RUNNING)
            ->where('executed_at < ?', $this->utcDate(self::MAX_RUNNING_SECONDS))
            ->group('job_code');
        $rows = $connection->fetchPairs($select);

        if (!$rows) {
            return Result::ok('No cron job has been running for more than 1 hour.');
        }

        $jobs = [];
        foreach ($rows as $jobCode => $total) {
            $jobs[] = sprintf('%s (%d)', $jobCode, $total);
        }
        return Result::warn(
            sprintf('%d cron job(s) in "running" status for more than 1 hour: %s', array_sum($rows), $this->shortList($jobs)),
            'A PHP process may have died or still be working. Check the server with "ps aux | grep cron" '
            . 'and var/log/cron.log. Rows left behind by a killed process stay "running" until Magento '
            . 'cleans them up or you set them to "error" yourself.'
        );
    }
}
