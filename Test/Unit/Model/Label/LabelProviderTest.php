<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Label;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Exception\ApiException;
use Krombox\SatShipping\Model\Label\LabelProvider;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Zend_Pdf;
use Zend_Pdf_Exception;

class LabelProviderTest extends TestCase
{
    private ClientInterface&MockObject $client;
    private LabelProvider $provider;

    protected function setUp(): void
    {
        $this->client = $this->createMock(ClientInterface::class);
        $this->provider = new LabelProvider($this->client);
    }

    public function testThrowsWhenWaybillRefIsEmpty(): void
    {
        $this->client->expects($this->never())->method('printWaybillLabel');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('SAT API did not return a waybill reference.');

        $this->provider->get('', 1);
    }

    public function testReturnsValidPdfBinary(): void
    {
        $pdfBinary = (new Zend_Pdf())->render();

        $this->client->expects($this->once())
            ->method('printWaybillLabel')
            ->with('wb-ref-1', 2)
            ->willReturn($pdfBinary);

        $this->assertSame($pdfBinary, $this->provider->get('wb-ref-1', 2));
    }

    public function testWrapsZendPdfExceptionWhenPdfIsUnreadable(): void
    {
        $this->client->expects($this->once())
            ->method('printWaybillLabel')
            ->with('wb-ref-1', null)
            ->willReturn('not-a-valid-pdf');

        try {
            $this->provider->get('wb-ref-1');
            $this->fail('Expected LocalizedException to be thrown.');
        } catch (LocalizedException $e) {
            $this->assertStringContainsString('SAT Shipping API returned an unreadable label PDF:', $e->getMessage());
            $this->assertInstanceOf(Zend_Pdf_Exception::class, $e->getPrevious());
        }
    }

    public function testPropagatesApiExceptionFromClient(): void
    {
        $this->client->method('printWaybillLabel')
            ->willThrowException(new ApiException(__('Network failure')));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Network failure');

        $this->provider->get('wb-ref-1', 1);
    }
}
