<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Backend\App\Area\FrontNameResolver;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Admin path left at the default "admin".
 */
class AdminUrl extends AbstractCheck
{
    /**
     * @var FrontNameResolver
     */
    private $frontNameResolver;

    /**
     * @param FrontNameResolver $frontNameResolver
     */
    public function __construct(FrontNameResolver $frontNameResolver)
    {
        $this->frontNameResolver = $frontNameResolver;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'admin_url';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Admin URL path';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        // Returns admin/url/custom_path when "use custom path" is on, else backend/frontName from env.php.
        $frontName = (string)$this->frontNameResolver->getFrontName();
        if (strtolower($frontName) === 'admin') {
            return Result::warn(
                'The admin panel uses the default path "/admin". Bots try this path first.',
                'Set a new path with "bin/magento setup:config:set --backend-frontname=<new_path>" and '
                . 'share it only with your team.'
            );
        }
        return Result::ok('The admin panel does not use the default "/admin" path.');
    }
}
