<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\App\State;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Application mode (MAGE_MODE).
 */
class DeployMode extends AbstractCheck
{
    /**
     * @var State
     */
    private $appState;

    /**
     * @param State $appState
     */
    public function __construct(State $appState)
    {
        $this->appState = $appState;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'deploy_mode';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Deploy mode';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $mode = (string)$this->appState->getMode();
        if ($mode === State::MODE_DEVELOPER) {
            return Result::warn(
                'Store runs in developer mode. It is slower and shows error details to visitors.',
                'On a live store run "bin/magento deploy:mode:set production". Ignore this on a local or dev copy.'
            );
        }
        if ($mode === State::MODE_PRODUCTION) {
            return Result::ok('Store runs in production mode.');
        }
        return Result::ok(
            sprintf('Store runs in %s mode. Production mode is recommended for live stores.', $mode)
        );
    }
}
