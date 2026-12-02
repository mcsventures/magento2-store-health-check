<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\App\Cache\TypeListInterface;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Disabled cache types.
 */
class CacheTypes extends AbstractCheck
{
    /**
     * @var TypeListInterface
     */
    private $typeList;

    /**
     * @param TypeListInterface $typeList
     */
    public function __construct(TypeListInterface $typeList)
    {
        $this->typeList = $typeList;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'cache_types';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Cache types';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $disabled = [];
        $types = $this->typeList->getTypes();
        foreach ($types as $code => $type) {
            if (!(int)$type->getData('status')) {
                $disabled[] = (string)$code;
            }
        }

        if (!$disabled) {
            return Result::ok(sprintf('All %d cache types are enabled.', count($types)));
        }
        return Result::warn(
            sprintf('%d cache type(s) disabled: %s', count($disabled), implode(', ', $disabled)),
            'On a live store enable them with "bin/magento cache:enable ' . implode(' ', $disabled) . '".'
        );
    }
}
