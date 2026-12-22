<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Convert;

use Krombox\SatShipping\Api\Data\Request\CounterpartySaveRequestInterface;

class CounterpartySaveRequestToPayload
{
    /**
     * @param CounterpartySaveRequestInterface $request
     * @return array<string, mixed>
     */
    public function execute(CounterpartySaveRequestInterface $request): array
    {
        $payload = [
            'description' => $request->getDescription(),
            'phone' => $request->getPhone(),
            'town' => $request->getTown(),
            'counterpartyType' => $request->getCounterpartyType(),
        ];

        if ($request->getAddress() !== null && $request->getAddress() !== '') {
            $payload['address'] = $request->getAddress();
        }

        return $payload;
    }
}
