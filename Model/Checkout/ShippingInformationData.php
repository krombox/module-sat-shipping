<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout;

readonly class ShippingInformationData
{
    /**
     * @param string $methodCode
     * @param string $cityRef
     * @param string $branchRef
     * @param string $doorAddress
     */
    public function __construct(
        private string $methodCode,
        private string $cityRef,
        private string $branchRef,
        private string $doorAddress
    ) {
    }

    /**
     * @return string
     */
    public function getMethodCode(): string
    {
        return $this->methodCode;
    }

    /**
     * @return string
     */
    public function getCityRef(): string
    {
        return $this->cityRef;
    }

    /**
     * @return string
     */
    public function getBranchRef(): string
    {
        return $this->branchRef;
    }

    /**
     * @return string
     */
    public function getDoorAddress(): string
    {
        return $this->doorAddress;
    }
}
