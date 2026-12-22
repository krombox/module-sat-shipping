<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Carrier\Method;

use Magento\Framework\Exception\LocalizedException;

class DeliveryMethodPool
{
    /**
     * @var array<string, DeliveryMethodInterface>
     */
    private readonly array $methods;

    /**
     * @param array<string, DeliveryMethodInterface> $methods
     * @throws \InvalidArgumentException
     */
    public function __construct(array $methods = [])
    {
        foreach ($methods as $methodCode => $method) {
            if (!$method instanceof DeliveryMethodInterface) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Delivery method "%s" must implement %s, got %s.',
                        (string)$methodCode,
                        DeliveryMethodInterface::class,
                        get_debug_type($method)
                    )
                );
            }
        }

        $this->methods = $methods;
    }

    /**
     * @param int|null $storeId
     * @return DeliveryMethodInterface[]
     */
    public function getEnabled(?int $storeId = null): array
    {
        $enabled = [];
        foreach ($this->methods as $method) {
            if ($method->getConfig()->isEnabled($storeId)) {
                $enabled[] = $method;
            }
        }

        return $enabled;
    }

    /**
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool
    {
        return isset($this->methods[$code]);
    }

    /**
     * @param string $code
     * @return DeliveryMethodInterface
     * @throws LocalizedException
     */
    public function get(string $code): DeliveryMethodInterface
    {
        if (!isset($this->methods[$code])) {
            throw new LocalizedException(__('Unsupported SAT Shipping method "%1".', $code));
        }

        return $this->methods[$code];
    }
}
