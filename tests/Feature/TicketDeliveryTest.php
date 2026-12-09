<?php

namespace Tests\Feature;

use App\Actions\Tickets\ApproveTicketAction;
use App\Contracts\TicketDeliveryStrategy;
use App\Enums\TicketStatus as Status;
use App\Jobs\DeliverTicketJob;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TicketDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_delivery_waits_one_hour_then_succeeds_only_once(): void
    {
        $this->freezeSecond();
        Queue::fake();
        Http::fakeSequence()->push(['message' => 'Unavailable'], 500)->push(['message' => 'Accepted']);
        $ticket = Ticket::factory()->withStatus(Status::APPROVED)->create();
        $job = new DeliverTicketJob($ticket->id);
        $service = app(TicketDeliveryService::class);
        $this->artisan('tickets:retry-delivery')->assertSuccessful();
        Queue::assertPushed(DeliverTicketJob::class, 1);
        $job->handle($service);
        $this->assertSame(Status::DELIVERY_FAILED, $ticket->refresh()->status);
        $this->assertTrue($ticket->next_retry_at->equalTo(now()->addHour()));
        $this->assertDatabaseHas('ticket_delivery_attempts', ['ticket_id' => $ticket->id, 'attempt_number' => 1, 'http_status' => 500, 'successful' => false, 'error_message' => 'Unavailable']);
        $this->travel(3599)->seconds();
        $this->artisan('tickets:retry-delivery')->assertSuccessful();
        Queue::assertPushed(DeliverTicketJob::class, 1);
        $job->handle($service);
        Http::assertSentCount(1);
        $this->travel(1)->seconds();
        $this->artisan('tickets:retry-delivery')->assertSuccessful();
        Queue::assertPushed(DeliverTicketJob::class, 2);
        $job->handle($service);
        $job->handle($service);
        $this->artisan('tickets:retry-delivery')->assertSuccessful();
        Queue::assertPushed(DeliverTicketJob::class, 2);
        Http::assertSentCount(2);
        $this->assertSame(Status::DELIVERED, $ticket->refresh()->status);
        $this->assertNull($ticket->next_retry_at);
        $this->assertNotNull($ticket->delivered_at);
        $this->assertDatabaseHas('ticket_delivery_attempts', ['ticket_id' => $ticket->id, 'attempt_number' => 2, 'http_status' => 200, 'successful' => true, 'response_message' => 'Accepted']);
        $this->assertSame(2, $ticket->statusHistories()->whereNull('actor_id')->count());
    }

    public function test_exception_is_logged_and_missing_or_unapproved_tickets_are_ignored(): void
    {
        $this->mock(TicketDeliveryStrategy::class)->shouldReceive('deliver')->once()->andThrow(new \RuntimeException('private diagnostic'));
        $ticket = Ticket::factory()->withStatus(Status::APPROVED)->create();
        $service = app(TicketDeliveryService::class);
        $service->deliver($ticket->id);
        $service->deliver(Ticket::factory()->create()->id);
        $service->deliver(999999);
        $this->assertDatabaseCount('ticket_delivery_attempts', 1);
        $this->assertDatabaseHas('ticket_delivery_attempts', ['ticket_id' => $ticket->id, 'http_status' => null, 'error_message' => 'Delivery exception: RuntimeException']);
        $this->assertSame(Status::DELIVERY_FAILED, $ticket->fresh()->status);
    }

    public function test_job_is_not_published_if_outer_transaction_rolls_back(): void
    {
        Queue::fake();
        $ticket = Ticket::factory()->withStatus(Status::PENDING_LEVEL_2)->create();
        $admin = User::factory()->adminLevel2()->create();
        DB::beginTransaction();
        try {
            app(ApproveTicketAction::class)->execute($ticket, $admin, 'Verified');
            Queue::assertNothingPushed();
        } finally {
            DB::rollBack();
        }
        Queue::assertNothingPushed();
        $this->assertSame(Status::PENDING_LEVEL_2, $ticket->fresh()->status);
    }
}
