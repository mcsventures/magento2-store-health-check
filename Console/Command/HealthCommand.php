<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Console\Command;

use Magento\Framework\Console\Cli;
use Mconnect\StoreHealthCheck\Model\Result;
use Mconnect\StoreHealthCheck\Model\Runner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento mconnect:health [--format=table|json]
 *
 * Exit code 0 when no check failed, 1 when at least one check returned FAIL.
 */
class HealthCommand extends Command
{
    private const OPTION_FORMAT = 'format';

    /**
     * @var Runner
     */
    private $runner;

    /**
     * @param Runner $runner
     * @param string|null $name
     */
    public function __construct(Runner $runner, ?string $name = null)
    {
        $this->runner = $runner;
        parent::__construct($name);
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('mconnect:health')
            ->setDescription('Read-only store health report (cron, indexers, cache, security, sizes, search).')
            ->addOption(
                self::OPTION_FORMAT,
                null,
                InputOption::VALUE_REQUIRED,
                'Output format: table or json',
                'table'
            );
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = strtolower((string)$input->getOption(self::OPTION_FORMAT));
        if (!in_array($format, ['table', 'json'], true)) {
            $output->writeln('<error>Unknown format "' . $format . '". Use table or json.</error>');
            return Cli::RETURN_FAILURE;
        }

        $rows = $this->runner->run();
        $summary = $this->runner->summarize($rows);

        if ($format === 'json') {
            $output->writeln((string)json_encode(
                ['summary' => $summary, 'checks' => $rows],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ));
        } else {
            $table = new Table($output);
            $table->setHeaders(['Status', 'Check', 'Result', 'How to fix']);
            foreach ($rows as $row) {
                $fix = $row['fix_hint'];
                if ($row['guide_url']) {
                    $fix = trim($fix . ' ' . $row['guide_url']);
                }
                $table->addRow([
                    $this->formatStatus($row['status']),
                    $row['label'],
                    wordwrap($row['message'], 60, "\n", true),
                    wordwrap($fix, 50, "\n", true),
                ]);
            }
            $table->render();
            $output->writeln(sprintf(
                'OK: %d  WARN: %d  FAIL: %d',
                $summary[Result::STATUS_OK],
                $summary[Result::STATUS_WARN],
                $summary[Result::STATUS_FAIL]
            ));
        }

        return $summary[Result::STATUS_FAIL] > 0 ? Cli::RETURN_FAILURE : Cli::RETURN_SUCCESS;
    }

    /**
     * @param string $status
     * @return string
     */
    private function formatStatus(string $status): string
    {
        if ($status === Result::STATUS_FAIL) {
            return '<error>FAIL</error>';
        }
        if ($status === Result::STATUS_WARN) {
            return '<comment>WARN</comment>';
        }
        return '<info>OK</info>';
    }
}
