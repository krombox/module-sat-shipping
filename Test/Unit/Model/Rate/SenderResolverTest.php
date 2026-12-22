<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Rate;

use Krombox\SatShipping\Api\Data\Request\SenderInterface;
use Krombox\SatShipping\Api\Data\Request\SenderInterfaceFactory;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Rate\SenderResolver;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SenderResolverTest extends TestCase
{
    private Config&MockObject $config;
    private SenderInterfaceFactory&MockObject $senderFactory;
    private SenderResolver $resolver;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->senderFactory = $this->createMock(SenderInterfaceFactory::class);
        $this->resolver = new SenderResolver($this->config, $this->senderFactory);
    }

    public function testResolveForRateReturnsNullWhenSenderCityIsEmpty(): void
    {
        $this->config->method('getSenderCity')->with(1)->willReturn('');
        $this->senderFactory->expects($this->never())->method('create');

        $this->assertNull($this->resolver->resolveForRate(1));
    }

    public function testResolveForRateCreatesSender(): void
    {
        $sender = $this->createMock(SenderInterface::class);
        $this->config->method('getSenderCity')->with(1)->willReturn('city-kyiv');
        $this->config->method('isSenderFromDoors')->with(1)->willReturn(true);

        $this->senderFactory->expects($this->once())
            ->method('create')
            ->with([
                'city' => 'city-kyiv',
                'fromDoors' => true,
            ])
            ->willReturn($sender);

        $this->assertSame($sender, $this->resolver->resolveForRate(1));
    }

    public function testResolveForWaybillThrowsWhenSenderCityIsEmpty(): void
    {
        $this->config->method('getSenderCity')->with(null)->willReturn('');

        $this->expectException(LocalizedException::class);
        $this->resolver->resolveForWaybill();
    }

    public function testResolveForWaybillFromDoorsWithAddress(): void
    {
        $sender = $this->createMock(SenderInterface::class);
        $this->config->method('getSenderCity')->with(2)->willReturn('city-kyiv');
        $this->config->method('isSenderFromDoors')->with(2)->willReturn(true);
        $this->config->method('getSenderAddress')->with(2)->willReturn('Main St 1');
        $this->config->expects($this->never())->method('getSenderBranch');

        $this->senderFactory->expects($this->once())
            ->method('create')
            ->with([
                'city' => 'city-kyiv',
                'fromDoors' => true,
                'address' => 'Main St 1',
                'branchRef' => null,
            ])
            ->willReturn($sender);

        $this->assertSame($sender, $this->resolver->resolveForWaybill(2));
    }

    public function testResolveForWaybillFromDoorsWithEmptyAddressPassesNull(): void
    {
        $sender = $this->createMock(SenderInterface::class);
        $this->config->method('getSenderCity')->willReturn('city-kyiv');
        $this->config->method('isSenderFromDoors')->willReturn(true);
        $this->config->method('getSenderAddress')->willReturn('');

        $this->senderFactory->expects($this->once())
            ->method('create')
            ->with([
                'city' => 'city-kyiv',
                'fromDoors' => true,
                'address' => null,
                'branchRef' => null,
            ])
            ->willReturn($sender);

        $this->assertSame($sender, $this->resolver->resolveForWaybill());
    }

    public function testResolveForWaybillFromBranchWithBranchRef(): void
    {
        $sender = $this->createMock(SenderInterface::class);
        $this->config->method('getSenderCity')->with(3)->willReturn('city-lviv');
        $this->config->method('isSenderFromDoors')->with(3)->willReturn(false);
        $this->config->method('getSenderBranch')->with(3)->willReturn('branch-1');
        $this->config->expects($this->never())->method('getSenderAddress');

        $this->senderFactory->expects($this->once())
            ->method('create')
            ->with([
                'city' => 'city-lviv',
                'fromDoors' => false,
                'address' => null,
                'branchRef' => 'branch-1',
            ])
            ->willReturn($sender);

        $this->assertSame($sender, $this->resolver->resolveForWaybill(3));
    }

    public function testResolveForWaybillFromBranchWithEmptyBranchPassesNull(): void
    {
        $sender = $this->createMock(SenderInterface::class);
        $this->config->method('getSenderCity')->willReturn('city-lviv');
        $this->config->method('isSenderFromDoors')->willReturn(false);
        $this->config->method('getSenderBranch')->willReturn('');

        $this->senderFactory->expects($this->once())
            ->method('create')
            ->with([
                'city' => 'city-lviv',
                'fromDoors' => false,
                'address' => null,
                'branchRef' => null,
            ])
            ->willReturn($sender);

        $this->assertSame($sender, $this->resolver->resolveForWaybill());
    }
}
