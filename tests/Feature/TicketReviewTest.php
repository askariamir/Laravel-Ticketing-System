<?php

namespace Tests\Feature;

use App\Actions\Tickets\ApproveTicketAction;
use App\Enums\TicketStatus as Status;
use App\Enums\UserRole as Role;
use App\Jobs\DeliverTicketJob;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

class TicketReviewTest extends TestCase
{
    use RefreshDatabase;

    public static function decisions(): array
    {
        return [
            ['approve', Role::ADMIN_LEVEL_1, Status::PENDING_LEVEL_1, Status::PENDING_LEVEL_2],
            ['approve', Role::ADMIN_LEVEL_2, Status::PENDING_LEVEL_2, Status::APPROVED],
            ['reject', Role::ADMIN_LEVEL_1, Status::PENDING_LEVEL_1, Status::REJECTED_LEVEL_1],
            ['reject', Role::ADMIN_LEVEL_2, Status::PENDING_LEVEL_2, Status::REJECTED_LEVEL_2],
        ];
    }

    #[DataProvider('decisions')]
    public function test_decision_is_recorded_once(string $decision, Role $role, Status $from, Status $to): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => $role]);
        $ticket = Ticket::factory()->withStatus($from)->create();
        $url = route("tickets.$decision", $ticket);
        $input = ['reason' => 'Checked the evidence.', 'actor_id' => $ticket->user_id, 'status' => Status::DELIVERED->value];

        $this->actingAs($admin)->postJson($url, $input)->assertOk()
            ->assertExactJson(['data' => ['id' => $ticket->id, 'status' => $to->value]]);
        $this->postJson($url, $input)->assertForbidden();
        $this->assertSame($to, $ticket->fresh()->status);
        $history = $ticket->statusHistories()->sole();
        $this->assertSame($from, $history->from_status);
        $this->assertSame($to, $history->to_status);
        $this->assertTrue($history->actor->is($admin));
        $this->assertSame($input['reason'], $history->reason);
        $this->assertNotNull($history->created_at);
        $notice = $ticket->user->notifications()->sole()->data;
        $this->assertSame($to->value, $notice['status']);
        $this->assertSame($ticket->id, $notice['ticket_id']);
        $this->assertSame($ticket->title, $notice['title']);
        $this->assertSame($decision === 'reject' ? $input['reason'] : null, $notice['rejection_reason']);
        Queue::assertPushed(DeliverTicketJob::class, $to === Status::APPROVED ? 1 : 0);
    }

    public function test_review_requires_authentication_correct_level_and_reason(): void
    {
        $ticket = Ticket::factory()->create();
        $wrongLevel = User::factory()->adminLevel2()->create();
        $admin = User::factory()->adminLevel1()->create();
        $this->postJson(route('tickets.approve', $ticket))->assertUnauthorized();
        foreach (['approve', 'reject'] as $decision) {
            $url = route("tickets.$decision", $ticket);
            foreach ([$ticket->user, $wrongLevel] as $user) {
                $this->actingAs($user)->postJson($url, ['reason' => 'Reviewed'])->assertForbidden();
            }
            foreach ([' ', str_repeat('a', 2001), []] as $invalid) {
                $this->actingAs($admin)->postJson($url, ['reason' => $invalid])->assertUnprocessable()->assertJsonValidationErrors('reason');
            }
        }
        $this->postJson('/api/tickets/999999/approve', ['reason' => 'Reviewed'])->assertNotFound();
        $this->assertSame(Status::PENDING_LEVEL_1, $ticket->fresh()->status);
        $this->assertDatabaseCount('ticket_status_histories', 0);
    }

    public function test_terminal_tickets_cannot_be_approved(): void
    {
        $this->actingAs(User::factory()->adminLevel1()->create());
        foreach ([Status::REJECTED_LEVEL_1, Status::REJECTED_LEVEL_2, Status::DELIVERED] as $status) {
            $ticket = Ticket::factory()->withStatus($status)->create();
            $this->postJson(route('tickets.approve', $ticket), ['reason' => 'Reviewed'])->assertForbidden();
            $this->assertSame($status, $ticket->fresh()->status);
        }
        $this->assertDatabaseCount('ticket_status_histories', 0);
    }

    public function test_stale_ticket_is_rechecked_under_lock(): void
    {
        $ticket = Ticket::factory()->create();
        $admin = User::factory()->adminLevel1()->create();
        $action = app(ApproveTicketAction::class);
        $action->execute($ticket, $admin, 'First decision');
        try {
            $action->execute($ticket, $admin, 'Stale decision');
            $this->fail('Expected a conflicting decision.');
        } catch (ConflictHttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertSame('First decision', $ticket->statusHistories()->sole()->reason);
    }

    public function test_bulk_approval_records_each_decision_at_both_levels(): void
    {
        Queue::fake();
        $tickets = Ticket::factory()->count(2)->create();
        $ids = $tickets->modelKeys();
        foreach ([Role::ADMIN_LEVEL_1, Role::ADMIN_LEVEL_2] as $role) {
            $admin = User::factory()->create(['role' => $role]);
            $previous = $tickets->first()->fresh()->status;
            $expected = $role === Role::ADMIN_LEVEL_1 ? Status::PENDING_LEVEL_2 : Status::APPROVED;
            $this->actingAs($admin)->postJson(route('tickets.bulk-approve'), [
                'ticket_ids' => array_reverse($ids), 'reason' => 'Batch verified',
            ])->assertOk()->assertExactJson(['data' => array_map(fn ($id) => ['id' => $id, 'status' => $expected->value], $ids)]);
            foreach ($tickets as $ticket) {
                $this->assertSame($expected, $ticket->fresh()->status);
                $this->assertDatabaseHas('ticket_status_histories', [
                    'ticket_id' => $ticket->id, 'actor_id' => $admin->id, 'from_status' => $previous->value,
                    'to_status' => $expected->value, 'reason' => 'Batch verified',
                ]);
            }
        }
        $this->assertDatabaseCount('ticket_status_histories', 4);
        foreach ($tickets as $ticket) {
            $this->assertCount(2, $ticket->user->notifications()->get()->filter(fn ($notice) => $notice->data['ticket_id'] === $ticket->id));
        }
        Queue::assertPushed(DeliverTicketJob::class, 2);
        foreach ($ids as $id) {
            Queue::assertPushed(DeliverTicketJob::class, fn ($job) => $job->ticketId === $id);
        }
    }

    public function test_bulk_validation_and_authorization(): void
    {
        $ticket = Ticket::factory()->create();
        $url = route('tickets.bulk-approve');
        $this->actingAs($ticket->user)->postJson($url, ['ticket_ids' => [$ticket->id], 'reason' => 'Reviewed'])->assertForbidden();
        $this->actingAs(User::factory()->adminLevel1()->create());
        foreach ([[], [$ticket->id, $ticket->id], [999999], ['bad'], array_fill(0, 101, $ticket->id)] as $ids) {
            $this->postJson($url, ['ticket_ids' => $ids, 'reason' => 'Reviewed'])->assertUnprocessable();
        }
        $this->postJson($url, ['ticket_ids' => [$ticket->id]])->assertJsonValidationErrors('reason');
        $this->assertSame(Status::PENDING_LEVEL_1, $ticket->fresh()->status);
        $this->assertDatabaseCount('ticket_status_histories', 0);
    }

    public function test_bulk_rolls_back_earlier_decision_when_later_ticket_is_ineligible(): void
    {
        $first = Ticket::factory()->create();
        $last = Ticket::factory()->withStatus(Status::PENDING_LEVEL_2)->create();
        $this->actingAs(User::factory()->adminLevel1()->create())->postJson(route('tickets.bulk-approve'), [
            'ticket_ids' => [$last->id, $first->id], 'reason' => 'Reviewed',
        ])->assertForbidden();

        $this->assertSame(Status::PENDING_LEVEL_1, $first->fresh()->status);
        $this->assertSame(Status::PENDING_LEVEL_2, $last->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('ticket_status_histories', 0);
    }
}
