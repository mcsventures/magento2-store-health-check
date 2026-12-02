<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Mconnect\StoreHealthCheck\Model\Config;
use Mconnect\StoreHealthCheck\Model\Runner;

/**
 * Report table on the admin page.
 */
class Report extends Template
{
    /**
     * @var string
     */
    protected $_template = 'Mconnect_StoreHealthCheck::report.phtml';

    /**
     * @var Runner
     */
    private $runner;

    /**
     * @var Config
     */
    private $moduleConfig;

    /**
     * @var array[]|null
     */
    private $rows;

    /**
     * @param Context $context
     * @param Runner $runner
     * @param Config $moduleConfig
     * @param array $data
     */
    public function __construct(Context $context, Runner $runner, Config $moduleConfig, array $data = [])
    {
        $this->runner = $runner;
        $this->moduleConfig = $moduleConfig;
        parent::__construct($context, $data);
    }

    /**
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->moduleConfig->isEnabled();
    }

    /**
     * @return array[]
     */
    public function getRows(): array
    {
        if ($this->rows === null) {
            $this->rows = $this->runner->run();
        }
        return $this->rows;
    }

    /**
     * @return int[]
     */
    public function getSummary(): array
    {
        return $this->runner->summarize($this->getRows());
    }

    /**
     * @return string
     */
    public function getRunAgainUrl(): string
    {
        return $this->getUrl('*/*/index');
    }

    /**
     * @return string
     */
    public function getSettingsUrl(): string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'mconnect_store_health_check']);
    }
}
