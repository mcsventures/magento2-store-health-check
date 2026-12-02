<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads module settings. All values are global (default scope).
 */
class Config
{
    public const XML_PATH_ENABLED = 'mconnect_store_health_check/general/enabled';
    public const XML_PATH_TABLE_ROWS = 'mconnect_store_health_check/thresholds/table_rows';
    public const XML_PATH_TABLE_SIZE_MB = 'mconnect_store_health_check/thresholds/table_size_mb';
    public const XML_PATH_LOG_SIZE_MB = 'mconnect_store_health_check/thresholds/log_size_mb';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Controls the admin report page only. The CLI command always works.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * @return int
     */
    public function getTableRowsThreshold(): int
    {
        return $this->positiveInt(self::XML_PATH_TABLE_ROWS, 1000000);
    }

    /**
     * @return int
     */
    public function getTableSizeMbThreshold(): int
    {
        return $this->positiveInt(self::XML_PATH_TABLE_SIZE_MB, 1024);
    }

    /**
     * @return int
     */
    public function getLogSizeMbThreshold(): int
    {
        return $this->positiveInt(self::XML_PATH_LOG_SIZE_MB, 500);
    }

    /**
     * @param string $path
     * @param int $default
     * @return int
     */
    private function positiveInt(string $path, int $default): int
    {
        $value = (int)$this->scopeConfig->getValue($path);
        return $value > 0 ? $value : $default;
    }
}
