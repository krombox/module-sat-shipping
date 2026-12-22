<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Handler;

use Magento\Framework\Exception\LocalizedException;

class MethodHandlerPool
{
    /**
     * @var array<string, MethodHandlerInterface>
     */
    private readonly array $handlers;

    /**
     * @param array<string, MethodHandlerInterface> $handlers
     * @throws \InvalidArgumentException
     */
    public function __construct(array $handlers = [])
    {
        foreach ($handlers as $methodCode => $handler) {
            if (!$handler instanceof MethodHandlerInterface) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Handler for method "%s" must implement %s, got %s.',
                        (string)$methodCode,
                        MethodHandlerInterface::class,
                        get_debug_type($handler)
                    )
                );
            }
        }

        $this->handlers = $handlers;
    }

    /**
     * @param string $methodCode
     * @return MethodHandlerInterface
     * @throws LocalizedException
     */
    public function get(string $methodCode): MethodHandlerInterface
    {
        if (!isset($this->handlers[$methodCode])) {
            throw new LocalizedException(__('Unsupported SAT Shipping method "%1".', $methodCode));
        }

        return $this->handlers[$methodCode];
    }
}
