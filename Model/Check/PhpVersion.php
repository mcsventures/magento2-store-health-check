<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Mconnect\StoreHealthCheck\Model\Result;

/**
 * PHP version of the process running the check.
 */
class PhpVersion extends AbstractCheck
{
    private const MIN_VERSION = '8.1.0';

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'php_version';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'PHP version';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $message = sprintf('PHP %s (%s).', PHP_VERSION, PHP_SAPI);
        if (version_compare(PHP_VERSION, self::MIN_VERSION, '<')) {
            return Result::warn(
                $message . ' PHP versions before 8.1 no longer get security fixes from the PHP project.',
                'Move to a PHP version supported by your Magento release. The CLI and the web server can '
                . 'use different PHP versions, so run this check from both.',
                'https://www.php.net/supported-versions.php'
            );
        }
        return Result::ok($message . ' The CLI and web server may use different PHP versions.');
    }
}
