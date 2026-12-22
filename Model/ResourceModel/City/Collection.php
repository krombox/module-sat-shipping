<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\ResourceModel\City;

use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\City;
use Krombox\SatShipping\Model\ResourceModel\City as CityResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = CityInterface::ID;

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(City::class, CityResource::class);
    }
}
