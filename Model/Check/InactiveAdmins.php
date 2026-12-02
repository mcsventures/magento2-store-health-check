<?php
declare(strict_types=1);

namespace Mconnect\StoreHealthCheck\Model\Check;

use Magento\Framework\App\ResourceConnection;
use Mconnect\StoreHealthCheck\Model\Result;

/**
 * Active admin users who have not logged in for 90 days (admin_user.logdate).
 */
class InactiveAdmins extends AbstractCheck
{
    private const DAYS = 90;

    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return 'inactive_admins';
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return 'Unused admin accounts';
    }

    /**
     * @inheritdoc
     */
    protected function execute(): Result
    {
        $cutoff = $this->utcDate(self::DAYS * 86400);
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('admin_user'), ['username'])
            ->where('is_active = ?', 1)
            ->where('(logdate < ?) OR (logdate IS NULL AND created < ?)', $cutoff)
            ->order('username ASC');
        $users = $connection->fetchCol($select);

        if (!$users) {
            return Result::ok(sprintf('Every active admin user has logged in within the last %d days.', self::DAYS));
        }
        return Result::warn(
            sprintf(
                '%d active admin user(s) with no login in %d days: %s',
                count($users),
                self::DAYS,
                $this->shortList($users, 20)
            ),
            'Unused accounts are an easy way in if their password leaks. Deactivate or delete them in '
            . 'System > Permissions > All Users.'
        );
    }
}
