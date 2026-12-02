<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Sql\Expression;
use Mconnect\StoreHealthCheck\Model\Config;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Size of tables that tend to grow without limit, read from information_schema.
 */
class LargeTables extends AbstractCheck
{
    /**
     * Table name => Magento resource (connection) name.
     */
    private const TABLES = [
        'customer_visitor' => ResourceConnection::DEFAULT_CONNECTION,
        'report_event' => ResourceConnection::DEFAULT_CONNECTION,
        'report_viewed_product_index' => ResourceConnection::DEFAULT_CONNECTION,
        'cron_schedule' => ResourceConnection::DEFAULT_CONNECTION,
        'magento_bulk' => ResourceConnection::DEFAULT_CONNECTION,
        'magento_operation' => ResourceConnection::DEFAULT_CONNECTION,
        'quote' => 'checkout',
    ];

    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @var Config
     */
    private $config;

    /**
     * @param ResourceConnection $resource
     * @param Config $config
     */
    public function __construct(ResourceConnection $resource, Config $config)
    {
        $this->resource = $resource;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'large_tables';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Large tables';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $maxRows = $this->config->getTableRowsThreshold();
        $maxMb = $this->config->getTableSizeMbThreshold();

        $byConnection = [];
        foreach (self::TABLES as $table => $resourceName) {
            $byConnection[$resourceName][] = $this->resource->getTableName($table, $resourceName);
        }

        $stats = [];
        foreach ($byConnection as $resourceName => $tables) {
            $connection = $this->resource->getConnection($resourceName);
            $select = $connection->select()
                ->from(
                    'information_schema.TABLES',
                    [
                        'name' => 'TABLE_NAME',
                        'table_rows' => 'TABLE_ROWS',
                        'bytes' => new Expression('DATA_LENGTH + INDEX_LENGTH'),
                    ]
                )
                ->where('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME IN (?)', $tables);
            foreach ($connection->fetchAll($select) as $row) {
                $stats[] = $row;
            }
        }

        $big = [];
        $all = [];
        foreach ($stats as $row) {
            $rows = (int)$row['table_rows'];
            $mb = (int)round(((float)$row['bytes']) / 1048576);
            $text = sprintf('%s: about %s rows, %s MB', $row['name'], number_format($rows), number_format($mb));
            $all[] = $text;
            if ($rows > $maxRows || $mb > $maxMb) {
                $big[] = $text;
            }
        }

        if (!$big) {
            return Result::ok(
                sprintf('No watched table is over %s rows or %s MB. ', number_format($maxRows), number_format($maxMb))
                . implode('; ', $all)
            );
        }
        return Result::warn(
            sprintf('%d table(s) over %s rows or %s MB: %s', count($big), number_format($maxRows), number_format($maxMb), implode('; ', $big)),
            'Row counts are InnoDB estimates. Check the cleanup settings: Stores > Configuration > Customers > '
            . 'Customer Configuration > Online Customers Options, Advanced > System > Cron (history lifetimes), '
            . 'and Sales > Checkout > Shopping Cart > Quote Lifetime. Take a backup before deleting rows by hand.'
        );
    }
}
