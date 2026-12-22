<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Convert;

use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;

class CalculateRequestToPayload
{
    /**
     * @param CalculateRequestInterface $request
     * @return array<string, mixed>
     */
    public function execute(CalculateRequestInterface $request): array
    {
        $sender = $request->getSender();
        $recipient = $request->getRecipient();

        $payload = [
            'townSender' => $sender->getCity(),
            'departure' => $sender->isFromDoors(),
            'delivery' => $recipient->isDeliveryToDoors(),
            'isDetailingByUnits' => true,
            'units' => ['rows' => array_map($this->convertUnit(...), $request->getUnits())],
        ];

        if ($recipient->getBranchRef() !== null) {
            $payload['rspRecipient'] = $recipient->getBranchRef();
        }

        if ($recipient->getCityRef() !== null) {
            $payload['townRecipient'] = $recipient->getCityRef();
        }

        return $payload;
    }

    /**
     * @param CargoUnitInterface $unit
     * @return array<string, mixed>
     */
    private function convertUnit(CargoUnitInterface $unit): array
    {
        $row = [
            'weight' => $unit->getWeight(),
            'declaredCost' => $unit->getDeclaredCost(),
            'cargoType' => $unit->getCargoType(),
        ];

        $optional = [
            'description' => $unit->getDescription(),
            'length' => $unit->getLength(),
            'width' => $unit->getWidth(),
            'height' => $unit->getHeight(),
        ];

        return array_merge($row, array_filter($optional, static fn ($value): bool => $value !== null));
    }
}
