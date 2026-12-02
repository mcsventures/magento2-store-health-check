<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Cron\Model\Schedule;
use Magento\Framework\App\ResourceConnection;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Cron jobs with status "error" scheduled in the last 24 hours.
 */
class CronErrors extends AbstractCheck
{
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
        return 'cron_errors';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Cron errors in the last 24 hours';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('cron_schedule'), ['job_code', 'total' => 'COUNT(*)'])
            ->where('status = ?', Schedule::STATUS_ERROR)
            ->where('scheduled_at >= ?', $this->utcDate(86400))
            ->group('job_code');
        $rows = $connection->fetchPairs($select);

        if (!$rows) {
            return Result::ok('No cron errors in the last 24 hours.');
        }

        $jobs = [];
        foreach ($rows as $jobCode => $total) {
            $jobs[] = sprintf('%s (%d)', $jobCode, $total);
        }
        return Result::warn(
            sprintf('%d cron error(s) in the last 24 hours: %s', array_sum($rows), $this->shortList($jobs)),
            'Read the error text in the "messages" column: SELECT job_code, messages, scheduled_at FROM '
            . 'cron_schedule WHERE status = \'error\' ORDER BY scheduled_at DESC LIMIT 20; and check var/log/cron.log.'
        );
    }
}
