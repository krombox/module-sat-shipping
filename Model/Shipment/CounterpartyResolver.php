<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Shipment;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartyListRequestInterfaceFactory;
use Krombox\SatShipping\Api\Data\Request\CounterpartySaveRequestInterfaceFactory;
use Magento\Framework\Exception\LocalizedException;

class CounterpartyResolver
{
    /**
     * @param ClientInterface $client
     * @param CounterpartyListRequestInterfaceFactory $listRequestFactory
     * @param CounterpartySaveRequestInterfaceFactory $saveRequestFactory
     */
    public function __construct(
        private readonly ClientInterface $client,
        private readonly CounterpartyListRequestInterfaceFactory $listRequestFactory,
        private readonly CounterpartySaveRequestInterfaceFactory $saveRequestFactory
    ) {
    }

    /**
     * @param string $name
     * @param string $phone
     * @param string $cityRef
     * @param string|null $address
     * @param int|null $storeId
     * @return string SAT counterparty UUID
     * @throws LocalizedException
     */
    public function resolve(
        string $name,
        string $phone,
        string $cityRef,
        ?string $address = null,
        ?int $storeId = null
    ): string {
        $normalizedName = $this->normalizeSpaces($name);
        if ($normalizedName === '') {
            throw new LocalizedException(__('SAT recipient name is missing on the order address.'));
        }

        if ($cityRef === '') {
            throw new LocalizedException(__('SAT recipient city ref is missing on the order address.'));
        }

        $normalizedPhone = $this->normalizeSpaces($phone);
        // TODO: Clarify with SAT API support why counterparty uniqueness is enforced on `description` only,
        // how two different customers with the same name should be handled, and whether "name (phone)" is acceptable.
        $description = $normalizedPhone !== ''
            ? sprintf('%s (%s)', $normalizedName, $normalizedPhone)
            : $normalizedName;

        $existing = $this->findExistingRef($description, $storeId);
        if ($existing !== null) {
            return $existing;
        }

        $saved = $this->client->saveCounterparty(
            $this->saveRequestFactory->create([
                'description' => $description,
                'phone' => $normalizedPhone,
                'town' => $cityRef,
                'address' => $address,
            ]),
            $storeId
        );

        if ($saved->getRef() === '') {
            throw new LocalizedException(__('SAT API did not return a counterparty reference.'));
        }

        return $saved->getRef();
    }

    /**
     * @param string $description
     * @param int|null $storeId
     * @return string|null
     */
    private function findExistingRef(string $description, ?int $storeId): ?string
    {
        $target = mb_strtolower($description);
        $counterparties = $this->client->getCounterparties(
            $this->listRequestFactory->create(['searchString' => $description]),
            $storeId
        );

        foreach ($counterparties as $counterparty) {
            if (mb_strtolower($this->normalizeSpaces($counterparty->getDescription())) === $target) {
                return $counterparty->getRef();
            }
        }

        return null;
    }

    /**
     * @param string $value
     * @return string
     */
    private function normalizeSpaces(string $value): string
    {
        return (string)preg_replace('/\s+/', ' ', trim($value));
    }
}
