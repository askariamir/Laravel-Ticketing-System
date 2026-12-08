<?php

namespace Tests\Unit;

use App\Enums\TicketStatus as Status;
use App\Enums\UserRole as Role;
use App\Exceptions\InvalidTicketTransitionException;
use App\Services\TicketWorkflowService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketWorkflowServiceTest extends TestCase
{
    public static function reviews(): iterable
    {
        foreach (Status::cases() as $status) {
            foreach (Role::cases() as $role) {
                [$approval, $rejection] = match ([$status, $role]) {
                    [Status::PENDING_LEVEL_1, Role::ADMIN_LEVEL_1] => [Status::PENDING_LEVEL_2, Status::REJECTED_LEVEL_1],
                    [Status::PENDING_LEVEL_2, Role::ADMIN_LEVEL_2] => [Status::APPROVED, Status::REJECTED_LEVEL_2],
                    default => [null, null],
                };
                yield "approve {$status->name} as {$role->name}" => ['approve', $status, $role, $approval];
                yield "reject {$status->name} as {$role->name}" => ['reject', $status, $role, $rejection];
            }
        }
    }

    #[DataProvider('reviews')]
    public function test_review(string $operation, Status $status, Role $role, ?Status $expected): void
    {
        if ($expected === null) {
            $this->expectException(InvalidTicketTransitionException::class);
        }

        $this->assertSame($expected, (new TicketWorkflowService)->$operation($status, $role));
    }

    public static function deliveries(): iterable
    {
        foreach (Status::cases() as $status) {
            $eligible = in_array($status, [Status::APPROVED, Status::DELIVERY_FAILED], true);
            yield "success from {$status->name}" => [$status, true, $eligible ? Status::DELIVERED : null];
            yield "failure from {$status->name}" => [$status, false, $eligible ? Status::DELIVERY_FAILED : null];
        }
    }

    #[DataProvider('deliveries')]
    public function test_delivery(Status $status, bool $successful, ?Status $expected): void
    {
        if ($expected === null) {
            $this->expectException(InvalidTicketTransitionException::class);
        }

        $this->assertSame($expected, (new TicketWorkflowService)->deliveryResult($status, $successful));
    }
}
