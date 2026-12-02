<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Mconnect\StoreHealthCheck\Api\CheckInterface;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Base class: turns any exception inside a check into a WARN result.
 */
abstract class AbstractCheck implements CheckInterface
{
    /**
     * @inheritdoc
     */
    public function run(): Result
    {
        try {
            return $this->execute();
        } catch (\Throwable $e) {
            return Result::warn('Could not run: ' . $e->getMessage());
        }
    }

    /**
     * The actual check.
     *
     * @return Result
     */
    abstract protected function execute(): Result;

    /**
     * Current UTC time as a Y-m-d H:i:s string, minus a number of seconds.
     *
     * Magento stores cron_schedule and admin_user dates in UTC and its DB
     * connection runs with time_zone +00:00.
     *
     * @param int $secondsAgo
     * @return string
     */
    protected function utcDate(int $secondsAgo = 0): string
    {
        return gmdate('Y-m-d H:i:s', time() - $secondsAgo);
    }

    /**
     * @param array $items
     * @param int $max
     * @return string
     */
    protected function shortList(array $items, int $max = 10): string
    {
        $items = array_values($items);
        $text = implode(', ', array_slice($items, 0, $max));
        if (count($items) > $max) {
            $text .= sprintf(' and %d more', count($items) - $max);
        }
        return $text;
    }
}
