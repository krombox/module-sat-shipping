<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Quote\Address;

class CustomAttributeList
{
    public const ATTRIBUTE_SATSHIPPING_CITY_REF = 'satshipping_city_ref';
    public const ATTRIBUTE_SATSHIPPING_CITY_NAME = 'satshipping_city_name';
    public const ATTRIBUTE_SATSHIPPING_BRANCH_REF = 'satshipping_branch_ref';
    public const ATTRIBUTE_SATSHIPPING_BRANCH_NAME = 'satshipping_branch_name';
    public const ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS = 'satshipping_door_address';
    public const ATTRIBUTE_SATSHIPPING_PAYER_TYPE = 'satshipping_payer_type';

    public const ALL = [
        self::ATTRIBUTE_SATSHIPPING_CITY_REF,
        self::ATTRIBUTE_SATSHIPPING_CITY_NAME,
        self::ATTRIBUTE_SATSHIPPING_BRANCH_REF,
        self::ATTRIBUTE_SATSHIPPING_BRANCH_NAME,
        self::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS,
        self::ATTRIBUTE_SATSHIPPING_PAYER_TYPE,
    ];
}
