<?php

namespace Tests\Unit;

use App\Data\DeliveryResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DeliveryResultTest extends TestCase
{
    public static function statuses(): array
    {
        return [[200, true], [204, true], [302, false], [500, false], [null, false]];
    }

    #[DataProvider('statuses')]
    public function test_only_success_responses_confirm_delivery(?int $status, bool $expected): void
    {
        $this->assertSame($expected, (new DeliveryResult($status, 'Test response'))->successful());
    }
}
