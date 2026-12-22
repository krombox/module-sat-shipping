<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Api\Convert;

use Krombox\SatShipping\Api\Data\Request\BranchRequestInterface;
use Krombox\SatShipping\Model\Api\Convert\BranchRequestToQueryParams;
use Krombox\SatShipping\Model\Api\Request\BranchRequest;
use PHPUnit\Framework\TestCase;

class BranchRequestToQueryParamsTest extends TestCase
{
    private BranchRequestToQueryParams $converter;

    protected function setUp(): void
    {
        $this->converter = new BranchRequestToQueryParams();
    }

    public function testReturnsEmptyArrayWhenAllFieldsAreNull(): void
    {
        $request = new BranchRequest();

        $this->assertSame([], $this->converter->execute($request));
    }

    public function testIncludesAllPopulatedFields(): void
    {
        $request = new BranchRequest(
            language: 'uk',
            searchString: 'Kyiv',
            ref: 'branch-ref-1'
        );

        $this->assertSame(
            [
                BranchRequestInterface::LANGUAGE => 'uk',
                BranchRequestInterface::SEARCH_STRING => 'Kyiv',
                BranchRequestInterface::REF => 'branch-ref-1',
            ],
            $this->converter->execute($request)
        );
    }

    public function testFiltersOutEmptyStringsAndNulls(): void
    {
        $request = new BranchRequest(
            language: '',
            searchString: 'Lviv',
            ref: null
        );

        $this->assertSame(
            [
                BranchRequestInterface::SEARCH_STRING => 'Lviv',
            ],
            $this->converter->execute($request)
        );
    }
}
