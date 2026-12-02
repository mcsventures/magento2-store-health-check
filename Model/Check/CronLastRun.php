<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\App\ResourceConnection;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * How long ago did any cron job last start (MAX(executed_at) in cron_schedule).
 */
class CronLastRun extends AbstractCheck
{
    private const WARN_MINUTES = 15;
    private const FAIL_MINUTES = 60;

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
        return 'cron_last_run';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Cron last run';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('cron_schedule'), ['last' => 'MAX(executed_at)']);
        $last = $connection->fetchOne($select);

        $hint = 'Check that the Magento crontab is installed for the web server user: run "crontab -l" '
            . 'as that user, or install it with "bin/magento cron:install". Run "bin/magento cron:run" '
            . 'once by hand to see errors.';

        if (!$last) {
            return Result::fail('No cron job has ever started (cron_schedule has no executed rows).', $hint);
        }

        $minutes = (int)floor((time() - strtotime($last . ' UTC')) / 60);
        $message = sprintf('Last cron job started %d minute(s) ago (%s UTC).', $minutes, $last);

        if ($minutes > self::FAIL_MINUTES) {
            return Result::fail($message, $hint);
        }
        if ($minutes > self::WARN_MINUTES) {
            return Result::warn($message, $hint);
        }
        return Result::ok($message);
    }
}
