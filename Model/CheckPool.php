<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model;

use Mconnect\StoreHealthCheck\Api\CheckInterface;

/**
 * Holds every registered check. Filled from di.xml.
 */
class CheckPool
{
    /**
     * @var CheckInterface[]
     */
    private $checks = [];

    /**
     * @param CheckInterface[] $checks
     */
    public function __construct(array $checks = [])
    {
        foreach ($checks as $name => $check) {
            if (!$check instanceof CheckInterface) {
                throw new \InvalidArgumentException(
                    sprintf('Health check "%s" must implement %s', $name, CheckInterface::class)
                );
            }
            $this->checks[$name] = $check;
        }
    }

    /**
     * @return CheckInterface[]
     */
    public function getChecks(): array
    {
        return $this->checks;
    }
}
