<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\AdvancedSearch\Model\Client\ClientResolver;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Configured search engine (catalog/search/engine) answers a ping.
 *
 * Uses the same client call as the "Test Connection" button in
 * Stores > Configuration > Catalog > Catalog > Catalog Search.
 */
class SearchEngine extends AbstractCheck
{
    /**
     * @var ClientResolver
     */
    private $clientResolver;

    /**
     * @param ClientResolver $clientResolver
     */
    public function __construct(ClientResolver $clientResolver)
    {
        $this->clientResolver = $clientResolver;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'search_engine';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Search engine';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $engine = (string)$this->clientResolver->getCurrentEngine();
        $hint = 'Check that the search service is running and that the host and port in '
            . 'Stores > Configuration > Catalog > Catalog > Catalog Search are correct, then use "Test Connection".';

        if ($engine === '') {
            return Result::fail('No search engine is set in catalog/search/engine.', $hint);
        }

        try {
            $reachable = (bool)$this->clientResolver->create()->testConnection();
        } catch (\Throwable $e) {
            return Result::fail(sprintf('Search engine "%s" is not reachable: %s', $engine, $e->getMessage()), $hint);
        }

        if (!$reachable) {
            return Result::fail(sprintf('Search engine "%s" did not answer the ping.', $engine), $hint);
        }
        return Result::ok(sprintf('Search engine "%s" answered the ping.', $engine));
    }
}
