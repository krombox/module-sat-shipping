<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Api\Convert;

use Krombox\SatShipping\Api\Data\Request\TownRequestInterface;
use Krombox\SatShipping\Model\Api\Convert\TownRequestToQueryParams;
use Krombox\SatShipping\Model\Api\Request\TownRequest;
use PHPUnit\Framework\TestCase;

class TownRequestToQueryParamsTest extends TestCase
{
    private TownRequestToQueryParams $converter;

    protected function setUp(): void
    {
        $this->converter = new TownRequestToQueryParams();
    }

    public function testReturnsEmptyArrayWhenAllFieldsAreNull(): void
    {
        $request = new TownRequest();

        $this->assertSame([], $this->converter->execute($request));
    }

    public function testIncludesAllPopulatedFieldsWithStringifiedLimit(): void
    {
        $request = new TownRequest(
            language: 'uk',
            searchString: 'Odesa',
            rsp: 'rsp-ref-1',
            ref: 'town-ref-1',
            limit: 25
        );

        $this->assertSame(
            [
                TownRequestInterface::LANGUAGE => 'uk',
                TownRequestInterface::SEARCH_STRING => 'Odesa',
                TownRequestInterface::RSP => 'rsp-ref-1',
                TownRequestInterface::REF => 'town-ref-1',
                TownRequestInterface::LIMIT => '25',
            ],
            $this->converter->execute($request)
        );
    }

    public function testOmitsEmptyStringsAndNonPositiveLimits(): void
    {
        $zeroLimitRequest = new TownRequest(
            language: '',
            searchString: 'Dnipro',
            rsp: '',
            ref: null,
            limit: 0
        );
        $negativeLimitRequest = new TownRequest(
            searchString: 'Kharkiv',
            limit: -5
        );

        $this->assertSame(
            [TownRequestInterface::SEARCH_STRING => 'Dnipro'],
            $this->converter->execute($zeroLimitRequest)
        );
        $this->assertSame(
            [TownRequestInterface::SEARCH_STRING => 'Kharkiv'],
            $this->converter->execute($negativeLimitRequest)
        );
    }
}
