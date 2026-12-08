<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owners_can_list_create_and_access_only_their_own_records(): void
    {
        $owner = User::factory()->create();
        $own = Ticket::factory()->for($owner)->create();
        $other = Ticket::factory()->create();

        $this->assertTrue($owner->can('viewAny', Ticket::class));
        $this->assertTrue($owner->can('create', Ticket::class));
        $this->assertFalse($owner->can('bulkApprove', Ticket::class));
        $this->assertTrue(Ticket::visibleTo($owner)->sole()->is($own));
        foreach (['view', 'downloadAttachment'] as $ability) {
            $this->assertTrue($owner->can($ability, $own));
            $this->assertFalse($owner->can($ability, $other));
        }
        foreach (['approve', 'reject'] as $ability) {
            $this->assertFalse($owner->can($ability, $own));
        }
    }

    public function test_admin_visibility_and_decision_permissions_across_all_statuses(): void
    {
        $levelOne = User::factory()->adminLevel1()->create();
        $levelTwo = User::factory()->adminLevel2()->create();
        foreach ([$levelOne, $levelTwo] as $admin) {
            $this->assertTrue($admin->can('viewAny', Ticket::class));
            $this->assertFalse($admin->can('create', Ticket::class));
            $this->assertTrue($admin->can('bulkApprove', Ticket::class));
        }

        foreach (TicketStatus::cases() as $status) {
            $ticket = Ticket::factory()->withStatus($status)->create();
            $forwarded = ! in_array($status, [TicketStatus::PENDING_LEVEL_1, TicketStatus::REJECTED_LEVEL_1], true);
            foreach (['view', 'downloadAttachment'] as $ability) {
                $this->assertTrue($levelOne->can($ability, $ticket));
                $this->assertSame($forwarded, $levelTwo->can($ability, $ticket));
            }
            foreach (['approve', 'reject'] as $ability) {
                $this->assertSame($status === TicketStatus::PENDING_LEVEL_1, $levelOne->can($ability, $ticket));
                $this->assertSame($status === TicketStatus::PENDING_LEVEL_2, $levelTwo->can($ability, $ticket));
            }
        }
        $this->assertSame(7, Ticket::visibleTo($levelOne)->count());
        $this->assertSame(5, Ticket::visibleTo($levelTwo)->count());
    }
}
