<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model;

/**
 * Runs all checks from the pool and returns plain rows for the CLI and admin page.
 */
class Runner
{
    /**
     * @var CheckPool
     */
    private $checkPool;

    /**
     * @param CheckPool $checkPool
     */
    public function __construct(CheckPool $checkPool)
    {
        $this->checkPool = $checkPool;
    }

    /**
     * @return array[] each row: code, label, status, message, fix_hint, guide_url
     */
    public function run(): array
    {
        $rows = [];
        foreach ($this->checkPool->getChecks() as $name => $check) {
            $code = (string)$name;
            $label = (string)$name;
            try {
                $code = $check->getCode();
                $label = $check->getLabel();
                $result = $check->run();
            } catch (\Throwable $e) {
                // Checks that do not extend AbstractCheck still must not break the report.
                $result = Result::warn('Could not run: ' . $e->getMessage());
            }
            $rows[] = [
                'code' => $code,
                'label' => $label,
                'status' => $result->getStatus(),
                'message' => $result->getMessage(),
                'fix_hint' => $result->getFixHint(),
                'guide_url' => $result->getGuideUrl(),
            ];
        }
        return $rows;
    }

    /**
     * @param array[] $rows
     * @return int[] keyed by status
     */
    public function summarize(array $rows): array
    {
        $summary = [Result::STATUS_OK => 0, Result::STATUS_WARN => 0, Result::STATUS_FAIL => 0];
        foreach ($rows as $row) {
            if (isset($summary[$row['status']])) {
                $summary[$row['status']]++;
            }
        }
        return $summary;
    }
}
