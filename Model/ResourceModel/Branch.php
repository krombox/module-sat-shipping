<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\ResourceModel;

use Krombox\SatShipping\Api\Data\BranchInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Branch extends AbstractDb
{
    public const TABLE_NAME = 'krombox_satshipping_branch';
    private const BATCH_SIZE = 500;

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE_NAME, BranchInterface::ID);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return int
     */
    public function bulkUpsert(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $connection = $this->getConnection();
        $table = $this->getMainTable();

        $total = 0;
        $connection->beginTransaction();
        try {
            foreach (array_chunk($rows, self::BATCH_SIZE) as $chunk) {
                $connection->insertOnDuplicate($table, $chunk);
                $total += count($chunk);
            }
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }

        return $total;
    }

    /**
     * @return int
     */
    public function countActive(): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['COUNT(*)'])
            ->where(BranchInterface::IS_ACTIVE . ' = ?', 1);

        return (int)$connection->fetchOne($select);
    }

    /**
     * @param string $beforeTimestamp
     * @return int
     */
    public function deactivateStale(string $beforeTimestamp): int
    {
        return $this->getConnection()->update(
            $this->getMainTable(),
            [BranchInterface::IS_ACTIVE => 0],
            [
                BranchInterface::IS_ACTIVE . ' = ?' => 1,
                BranchInterface::UPDATED_AT . ' < ?' => $beforeTimestamp,
            ]
        );
    }
}
