<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Resolver;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Resolver\ShippingDetailsResolver;
use Magento\Framework\Api\AttributeInterface;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ShippingDetailsResolverTest extends TestCase
{
    private ShippingDetailsInterfaceFactory&MockObject $shippingDetailsFactory;
    private ShippingDetailsResolver $resolver;

    protected function setUp(): void
    {
        $this->shippingDetailsFactory = $this->createMock(ShippingDetailsInterfaceFactory::class);
        $this->resolver = new ShippingDetailsResolver($this->shippingDetailsFactory);
    }

    public function testResolveReturnsNullForNullQuote(): void
    {
        $this->assertNull($this->resolver->resolve(null));
    }

    public function testResolveReturnsNullWhenQuoteHasNoId(): void
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getId')->willReturn(null);
        $quote->expects($this->never())->method('getShippingAddress');

        $this->assertNull($this->resolver->resolve($quote));
    }

    public function testResolveReturnsNullWhenQuoteHasNoShippingAddress(): void
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getId')->willReturn(10);
        $quote->method('getShippingAddress')->willReturn(null);

        $this->assertNull($this->resolver->resolve($quote));
    }

    public function testResolveFromQuoteReturnsDetails(): void
    {
        $address = $this->createMock(Address::class);
        $address->method('getData')->willReturnCallback(static fn (string $key): mixed => match ($key) {
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => '  city-1  ',
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => ' branch-2 ',
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => '   ',
            default => null,
        });

        $quote = $this->createMock(Quote::class);
        $quote->method('getId')->willReturn(10);
        $quote->method('getShippingAddress')->willReturn($address);

        $details = $this->createDetailsMock('city-1', 'branch-2', null);
        $this->shippingDetailsFactory->expects($this->once())->method('create')->willReturn($details);

        $this->assertSame($details, $this->resolver->resolve($quote));
    }

    public function testResolveFromAddressReturnsNullWhenCityRefIsMissingOrBlank(): void
    {
        $address = new DataObject([
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => '   ',
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => 'branch-1',
        ]);

        $this->shippingDetailsFactory->expects($this->never())->method('create');

        $this->assertNull($this->resolver->resolveFromAddress($address));
    }

    public function testResolveFromAddressReadsAttributeInterfaceValues(): void
    {
        $cityAttr = $this->createMock(AttributeInterface::class);
        $cityAttr->method('getValue')->willReturn(' city-ref ');

        $doorAttr = $this->createMock(AttributeInterface::class);
        $doorAttr->method('getValue')->willReturn(' Street 5 ');

        $address = new DataObject([
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => $cityAttr,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => $doorAttr,
        ]);

        $details = $this->createDetailsMock('city-ref', null, 'Street 5');
        $this->shippingDetailsFactory->expects($this->once())->method('create')->willReturn($details);

        $this->assertSame($details, $this->resolver->resolveFromAddress($address));
    }

    /**
     * @param string $cityRef
     * @param string|null $branchRef
     * @param string|null $doorAddress
     * @return ShippingDetailsInterface&MockObject
     */
    private function createDetailsMock(
        string $cityRef,
        ?string $branchRef,
        ?string $doorAddress
    ): ShippingDetailsInterface&MockObject {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->expects($this->once())->method('setCityRef')->with($cityRef)->willReturnSelf();
        $details->expects($this->once())->method('setBranchRef')->with($branchRef)->willReturnSelf();
        $details->expects($this->once())->method('setDoorAddress')->with($doorAddress)->willReturnSelf();

        return $details;
    }
}
