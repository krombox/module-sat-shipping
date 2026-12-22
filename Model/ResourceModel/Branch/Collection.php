<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\ResourceModel\Branch;

use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Model\Branch;
use Krombox\SatShipping\Model\ResourceModel\Branch as BranchResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = BranchInterface::ID;

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(Branch::class, BranchResource::class);
    }
}
