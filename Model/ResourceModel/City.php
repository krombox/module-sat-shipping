<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\ResourceModel;

use Krombox\SatShipping\Api\Data\CityInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class City extends AbstractDb
{
    public const TABLE_NAME = 'krombox_satshipping_city';
    private const BATCH_SIZE = 500;

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE_NAME, CityInterface::ID);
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
            ->where(CityInterface::IS_ACTIVE . ' = ?', 1);

        return (int)$connection->fetchOne($select);
    }

    /**
     * @param string $description
     * @return array<int, array<string, mixed>>
     */
    public function findActiveByDescription(string $description): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(
                $this->getMainTable(),
                [CityInterface::REF, CityInterface::REGION, CityInterface::HAS_BRANCH]
            )
            ->where(CityInterface::DESCRIPTION . ' = ?', $description)
            ->where(CityInterface::IS_ACTIVE . ' = ?', 1);

        return $connection->fetchAll($select);
    }

    /**
     * @param string $cityRef
     * @return array<string, mixed>|null
     */
    public function getServiceAvailability(string $cityRef): ?array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(
                $this->getMainTable(),
                [CityInterface::HAS_BRANCH, CityInterface::HAS_DOOR_DELIVERY]
            )
            ->where(CityInterface::REF . ' = ?', $cityRef)
            ->where(CityInterface::IS_ACTIVE . ' = ?', 1)
            ->limit(1);

        $row = $connection->fetchRow($select);

        return is_array($row) ? $row : null;
    }

    /**
     * @param string $beforeTimestamp
     * @return int
     */
    public function deactivateStale(string $beforeTimestamp): int
    {
        return $this->getConnection()->update(
            $this->getMainTable(),
            [CityInterface::IS_ACTIVE => 0],
            [
                CityInterface::IS_ACTIVE . ' = ?' => 1,
                CityInterface::UPDATED_AT . ' < ?' => $beforeTimestamp,
            ]
        );
    }
}
