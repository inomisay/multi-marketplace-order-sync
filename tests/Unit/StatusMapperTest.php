<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use App\Support\StatusMapper;

class StatusMapperTest extends TestCase
{
    #[Test]
    public function it_normalizes_trendyol_statuses_correctly()
    {
        $this->assertEquals('created', StatusMapper::normalize('trendyol', 'Created'));
        $this->assertEquals('picking', StatusMapper::normalize('trendyol', 'Picking'));
        $this->assertEquals('invoiced', StatusMapper::normalize('trendyol', 'Invoiced'));
        $this->assertEquals('shipped', StatusMapper::normalize('trendyol', 'Shipped'));
        $this->assertEquals('delivered', StatusMapper::normalize('trendyol', 'Delivered'));
        $this->assertEquals('cancelled', StatusMapper::normalize('trendyol', 'Cancelled'));
        $this->assertEquals('returned', StatusMapper::normalize('trendyol', 'Returned'));
    }

    #[Test]
    public function it_normalizes_status_with_spaces()
    {
        $this->assertEquals('ready_for_pickup', StatusMapper::normalize('trendyol', 'At Collection Point'));
        $this->assertEquals('ready_for_pickup', StatusMapper::normalize('trendyol', 'AtCollectionPoint'));
    }

    #[Test]
    public function it_handles_case_insensitive_statuses()
    {
        $this->assertEquals('shipped', StatusMapper::normalize('trendyol', 'SHIPPED'));
        $this->assertEquals('shipped', StatusMapper::normalize('trendyol', 'shipped'));
        $this->assertEquals('shipped', StatusMapper::normalize('trendyol', 'Shipped'));
    }

    #[Test]
    public function it_returns_unknown_for_unmapped_statuses()
    {
        $this->assertEquals('unknown', StatusMapper::normalize('trendyol', 'SomeWeirdStatus'));
        $this->assertEquals('unknown', StatusMapper::normalize('trendyol', 'NonExistent'));
    }

    #[Test]
    public function it_returns_unknown_for_null_status()
    {
        $this->assertEquals('unknown', StatusMapper::normalize('trendyol', null));
    }

    #[Test]
    public function it_returns_unknown_for_unsupported_platform()
    {
        $this->assertEquals('unknown', StatusMapper::normalize('unknown_platform', 'Shipped'));
    }

    #[Test]
    public function it_handles_exception_statuses()
    {
        $this->assertEquals('exception', StatusMapper::normalize('trendyol', 'Undelivered'));
        $this->assertEquals('exception', StatusMapper::normalize('trendyol', 'Repack'));
        $this->assertEquals('exception', StatusMapper::normalize('trendyol', 'Unsupplied'));
    }

    #[Test]
    public function it_normalizes_pending_status()
    {
        $this->assertEquals('pending', StatusMapper::normalize('trendyol', 'Unpacked'));
    }
}
