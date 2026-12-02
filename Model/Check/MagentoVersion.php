<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\App\ProductMetadataInterface;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Installed Magento version. Flags release lines older than 2.4.6.
 *
 * We do not ship a list of patch numbers: it would go stale. The check
 * points to Adobe's own release page instead.
 */
class MagentoVersion extends AbstractCheck
{
    private const OLDEST_LINE = '2.4.6';
    private const RELEASES_URL = 'https://experienceleague.adobe.com/en/docs/commerce-operations/release/versions';

    /**
     * @var ProductMetadataInterface
     */
    private $productMetadata;

    /**
     * @param ProductMetadataInterface $productMetadata
     */
    public function __construct(ProductMetadataInterface $productMetadata)
    {
        $this->productMetadata = $productMetadata;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'magento_version';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Magento version';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $version = (string)$this->productMetadata->getVersion();
        $edition = (string)$this->productMetadata->getEdition();
        $label = trim($edition . ' ' . $version);

        if (!preg_match('/^(\d+\.\d+\.\d+)/', $version, $match)) {
            return Result::warn(
                sprintf('Could not read the Magento version (got "%s").', $version),
                'Run "bin/magento --version" to see the installed version.',
                self::RELEASES_URL
            );
        }

        if (version_compare($match[1], self::OLDEST_LINE, '<')) {
            return Result::warn(
                sprintf('Magento %s. The %s release line is older than %s and may be out of support.', $label, $match[1], self::OLDEST_LINE),
                'Check Adobe\'s lifecycle page for the support end date of your release line and plan an upgrade.',
                self::RELEASES_URL
            );
        }

        return Result::ok(
            sprintf('Magento %s. Compare it with the latest patch for your release line on Adobe\'s release page.', $label),
            self::RELEASES_URL
        );
    }
}
