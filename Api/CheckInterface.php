<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Api;

use Mconnect\StoreHealthCheck\Model\Result;

/**
 * A single read-only store check.
 *
 * Add your own check by implementing this interface and adding it to the
 * "checks" argument of Mconnect\StoreHealthCheck\Model\CheckPool in di.xml.
 */
interface CheckInterface
{
    /**
     * Short machine code, for example "cron_last_run".
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Human readable name shown in the report.
     *
     * @return string
     */
    public function getLabel(): string;

    /**
     * Run the check. Must not change any data or config.
     *
     * @return Result
     */
    public function run(): Result;
}
