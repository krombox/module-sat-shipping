<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Rate;

use Krombox\SatShipping\Api\Data\Request\SenderInterface;
use Krombox\SatShipping\Api\Data\Request\SenderInterfaceFactory;
use Krombox\SatShipping\Model\Config;
use Magento\Framework\Exception\LocalizedException;

class SenderResolver
{
    /**
     * @param Config $config
     * @param SenderInterfaceFactory $senderFactory
     */
    public function __construct(
        private readonly Config $config,
        private readonly SenderInterfaceFactory $senderFactory
    ) {
    }

    /**
     * @param int|null $storeId
     * @return SenderInterface|null
     */
    public function resolveForRate(?int $storeId = null): ?SenderInterface
    {
        $senderCity = $this->config->getSenderCity($storeId);
        if ($senderCity === '') {
            return null;
        }

        return $this->senderFactory->create([
            'city' => $senderCity,
            'fromDoors' => $this->config->isSenderFromDoors($storeId),
        ]);
    }

    /**
     * @param int|null $storeId
     * @return SenderInterface
     * @throws LocalizedException
     */
    public function resolveForWaybill(?int $storeId = null): SenderInterface
    {
        $senderCity = $this->config->getSenderCity($storeId);
        if ($senderCity === '') {
            throw new LocalizedException(__('SAT sender city is not configured.'));
        }

        $fromDoors = $this->config->isSenderFromDoors($storeId);
        $address = null;
        $branchRef = null;

        if ($fromDoors) {
            $senderAddress = $this->config->getSenderAddress($storeId);
            if ($senderAddress !== '') {
                $address = $senderAddress;
            }
        } else {
            $senderBranch = $this->config->getSenderBranch($storeId);
            if ($senderBranch !== '') {
                $branchRef = $senderBranch;
            }
        }

        return $this->senderFactory->create([
            'city' => $senderCity,
            'fromDoors' => $fromDoors,
            'address' => $address,
            'branchRef' => $branchRef,
        ]);
    }
}
