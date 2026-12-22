<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Convert;

use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterface;

class WaybillRequestToPayload
{
    /**
     * @param CalculateRequestToPayload $calculateRequestToPayload
     */
    public function __construct(
        private readonly CalculateRequestToPayload $calculateRequestToPayload
    ) {
    }

    /**
     * @param WaybillRequestInterface $request
     * @return array<string, mixed>
     */
    public function execute(WaybillRequestInterface $request): array
    {
        $sender = $request->getSender();
        $recipient = $request->getRecipient();

        $payload = array_merge(
            $this->calculateRequestToPayload->execute($request),
            [
                'ID' => $request->getExternalId(),
                'payerType' => $request->getPayerType(),
                'paymentMethod' => $request->getPaymentMethod(),
            ]
        );

        $optional = [
            'recipient' => $recipient->getRef(),
            'recipientPhone' => $recipient->getPhone(),
            'contactRecipient' => $recipient->getContactName(),
            'senderAddress' => $sender->getAddress(),
            'rspSender' => $sender->getBranchRef(),
            'recipientAddress' => $recipient->getAddress(),
        ];

        return array_merge($payload, array_filter($optional, static fn ($value): bool => $value !== null));
    }
}
