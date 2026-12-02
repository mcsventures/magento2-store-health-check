<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\Module\Manager;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Magento_TwoFactorAuth module enabled.
 */
class AdminTwoFactor extends AbstractCheck
{
    private const MODULE = 'Magento_TwoFactorAuth';

    /**
     * @var Manager
     */
    private $moduleManager;

    /**
     * @param Manager $moduleManager
     */
    public function __construct(Manager $moduleManager)
    {
        $this->moduleManager = $moduleManager;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'admin_2fa';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Admin two-factor authentication';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        if ($this->moduleManager->isEnabled(self::MODULE)) {
            return Result::ok(self::MODULE . ' is enabled.');
        }
        return Result::warn(
            self::MODULE . ' is disabled or not installed. Admin logins need only a password.',
            'Enable it with "bin/magento module:enable ' . self::MODULE . '" and "bin/magento setup:upgrade", '
            . 'then set up a 2FA provider for each admin user.'
        );
    }
}
