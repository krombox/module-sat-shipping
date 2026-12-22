<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

enum PayerType: string
{
    case SENDER = 'Отправитель';
    case RECIPIENT = 'Получатель';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::SENDER => (string)__('Sender'),
            self::RECIPIENT => (string)__('Recipient'),
        };
    }
}
