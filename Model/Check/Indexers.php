<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\Indexer\ConfigInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Any indexer in "invalid" (reindex required) state.
 */
class Indexers extends AbstractCheck
{
    /**
     * @var ConfigInterface
     */
    private $indexerConfig;

    /**
     * @var IndexerRegistry
     */
    private $indexerRegistry;

    /**
     * @param ConfigInterface $indexerConfig
     * @param IndexerRegistry $indexerRegistry
     */
    public function __construct(ConfigInterface $indexerConfig, IndexerRegistry $indexerRegistry)
    {
        $this->indexerConfig = $indexerConfig;
        $this->indexerRegistry = $indexerRegistry;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'indexers';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Indexers';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $invalid = [];
        $ids = array_keys($this->indexerConfig->getIndexers());
        foreach ($ids as $indexerId) {
            $indexer = $this->indexerRegistry->get($indexerId);
            if ($indexer->isInvalid()) {
                $invalid[] = (string)$indexerId;
            }
        }

        if (!$invalid) {
            return Result::ok(sprintf('All %d indexers are valid.', count($ids)));
        }
        return Result::fail(
            sprintf('%d indexer(s) need a reindex: %s', count($invalid), $this->shortList($invalid)),
            'Run "bin/magento indexer:reindex ' . implode(' ', $invalid) . '". If they keep going invalid, '
            . 'check that cron runs and set the indexers to "Update by Schedule".'
        );
    }
}
