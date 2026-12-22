<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Shipment;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartyListRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartyListRequestInterfaceFactory;
use Krombox\SatShipping\Api\Data\Request\CounterpartySaveRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartySaveRequestInterfaceFactory;
use Krombox\SatShipping\Model\Api\Request\CounterpartyListRequest;
use Krombox\SatShipping\Model\Api\Request\CounterpartySaveRequest;
use Krombox\SatShipping\Model\Api\Response\CounterpartyResponse;
use Krombox\SatShipping\Model\Shipment\CounterpartyResolver;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CounterpartyResolverTest extends TestCase
{
    private ClientInterface&MockObject $client;
    private CounterpartyListRequestInterfaceFactory&MockObject $listRequestFactory;
    private CounterpartySaveRequestInterfaceFactory&MockObject $saveRequestFactory;
    private CounterpartyResolver $resolver;

    protected function setUp(): void
    {
        $this->client = $this->createMock(ClientInterface::class);
        $this->listRequestFactory = $this->createMock(CounterpartyListRequestInterfaceFactory::class);
        $this->saveRequestFactory = $this->createMock(CounterpartySaveRequestInterfaceFactory::class);

        $this->listRequestFactory->method('create')->willReturnCallback(
            static fn (array $args): CounterpartyListRequestInterface => new CounterpartyListRequest(
                searchString: $args['searchString'] ?? null
            )
        );
        $this->saveRequestFactory->method('create')->willReturnCallback(
            static fn (array $args): CounterpartySaveRequestInterface => new CounterpartySaveRequest(
                description: $args['description'],
                phone: $args['phone'],
                town: $args['town'],
                address: $args['address'] ?? null
            )
        );

        $this->resolver = new CounterpartyResolver(
            $this->client,
            $this->listRequestFactory,
            $this->saveRequestFactory
        );
    }

    public function testThrowsWhenNameIsEmptyAfterNormalization(): void
    {
        $this->client->expects($this->never())->method('getCounterparties');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('SAT recipient name is missing on the order address.');

        $this->resolver->resolve("  \t\n ", '+380501234567', 'city-ref-1');
    }

    public function testThrowsWhenCityRefIsEmpty(): void
    {
        $this->client->expects($this->never())->method('getCounterparties');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('SAT recipient city ref is missing on the order address.');

        $this->resolver->resolve('Ivan Petrenko', '+380501234567', '');
    }

    public function testReturnsExistingCounterpartyRefMatchingCaseAndWhitespaceInsensitively(): void
    {
        $this->client->expects($this->once())
            ->method('getCounterparties')
            ->with(
                $this->callback(
                    static fn (CounterpartyListRequestInterface $req): bool =>
                        $req->getSearchString() === 'Іван Петренко (+380 50 123)'
                ),
                3
            )
            ->willReturn([
                new CounterpartyResponse(['ref' => 'cp-other', 'description' => 'Іван Петренко']),
                new CounterpartyResponse(['ref' => 'cp-match', 'description' => '  іван   ПЕТРЕНКО (+380 50 123) ']),
            ]);

        $this->client->expects($this->never())->method('saveCounterparty');

        $ref = $this->resolver->resolve('  Іван   Петренко ', ' +380  50 123 ', 'city-ref-1', null, 3);

        $this->assertSame('cp-match', $ref);
    }

    public function testCreatesCounterpartyWhenNoExactMatchFound(): void
    {
        $this->client->expects($this->once())
            ->method('getCounterparties')
            ->willReturn([
                new CounterpartyResponse(['ref' => 'cp-partial', 'description' => 'Olena Koval Junior']),
            ]);

        $this->client->expects($this->once())
            ->method('saveCounterparty')
            ->with(
                $this->callback(
                    static fn (CounterpartySaveRequestInterface $req): bool =>
                        $req->getDescription() === 'Olena Koval'
                        && $req->getPhone() === ''
                        && $req->getTown() === 'city-ref-2'
                        && $req->getAddress() === 'Main St, 5'
                ),
                1
            )
            ->willReturn(new CounterpartyResponse(['ref' => 'cp-new']));

        $ref = $this->resolver->resolve('Olena   Koval', '   ', 'city-ref-2', 'Main St, 5', 1);

        $this->assertSame('cp-new', $ref);
    }

    public function testThrowsWhenSavedCounterpartyHasEmptyRef(): void
    {
        $this->client->method('getCounterparties')->willReturn([]);
        $this->client->method('saveCounterparty')->willReturn(new CounterpartyResponse(['ref' => '']));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('SAT API did not return a counterparty reference.');

        $this->resolver->resolve('Ivan Petrenko', '+380501234567', 'city-ref-1');
    }
}
