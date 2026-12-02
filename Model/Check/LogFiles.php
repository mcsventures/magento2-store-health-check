<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Mconnect\StoreHealthCheck\Model\Config;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Files in var/log larger than the configured size.
 */
class LogFiles extends AbstractCheck
{
    private const MAX_DEPTH = 3;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @var Config
     */
    private $config;

    /**
     * @param Filesystem $filesystem
     * @param Config $config
     */
    public function __construct(Filesystem $filesystem, Config $config)
    {
        $this->filesystem = $filesystem;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'log_files';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Log file sizes';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $maxMb = $this->config->getLogSizeMbThreshold();
        $directory = $this->filesystem->getDirectoryRead(DirectoryList::LOG);
        if (!$directory->isExist()) {
            return Result::ok('var/log does not exist yet.');
        }

        $big = [];
        $count = 0;
        $this->scan($directory, null, 0, $maxMb * 1048576, $big, $count);

        if (!$big) {
            return Result::ok(sprintf('%d log file(s), none over %s MB.', $count, number_format($maxMb)));
        }
        return Result::warn(
            sprintf('%d log file(s) over %s MB: %s', count($big), number_format($maxMb), $this->shortList($big)),
            'Read the end of each file to find what keeps writing to it, fix the cause, then rotate or empty '
            . 'the file. Set up logrotate for var/log so it does not fill the disk.'
        );
    }

    /**
     * @param ReadInterface $directory
     * @param string|null $path
     * @param int $depth
     * @param int $maxBytes
     * @param string[] $big
     * @param int $count
     * @return void
     */
    private function scan(ReadInterface $directory, ?string $path, int $depth, int $maxBytes, array &$big, int &$count): void
    {
        foreach ($directory->read($path) as $entry) {
            if ($directory->isFile($entry)) {
                $count++;
                $stat = $directory->stat($entry);
                $size = isset($stat['size']) ? (int)$stat['size'] : 0;
                if ($size > $maxBytes) {
                    $big[] = sprintf('var/log/%s (%s MB)', $entry, number_format((int)round($size / 1048576)));
                }
            } elseif ($depth < self::MAX_DEPTH && $directory->isDirectory($entry)) {
                $this->scan($directory, $entry, $depth + 1, $maxBytes, $big, $count);
            }
        }
    }
}
