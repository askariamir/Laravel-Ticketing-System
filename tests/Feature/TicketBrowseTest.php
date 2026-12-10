<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Events\TicketReviewed;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketBrowseTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_filters_and_paginates_only_visible_tickets(): void
    {
        $owner = User::factory()->create();
        Ticket::factory()->count(16)->for($owner)->create();
        $forwarded = Ticket::factory()->withStatus(TicketStatus::PENDING_LEVEL_2)->create();
        $this->getJson('/api/tickets')->assertUnauthorized();
        $this->getJson('/api/tickets/'.$forwarded->id)->assertUnauthorized();
        $this->actingAs($owner)->getJson('/api/tickets?page=2')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 16);
        $this->getJson('/api/tickets?status=pending_level_2')->assertJsonCount(0, 'data');
        $this->getJson('/api/tickets?status=other')->assertUnprocessable();
        $this->getJson('/api/tickets/'.$forwarded->id)->assertForbidden();
        $this->get('/tickets/'.$forwarded->id)->assertForbidden();
        $this->actingAs(User::factory()->adminLevel2()->create())->getJson('/api/tickets')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $forwarded->id);
        $this->actingAs(User::factory()->adminLevel1()->create())->getJson('/api/tickets')->assertJsonPath('meta.total', 17);
        $this->getJson('/api/tickets?status=pending_level_2')->assertJsonCount(1, 'data');
    }

    public function test_detail_limits_fields_and_delivery_attempts_by_permission(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs($ticket->user)->get('/tickets')->assertOk()->assertSee('js/tickets.js');
        $this->get('/tickets/'.$ticket->id)->assertOk();
        $this->getJson('/api/tickets/'.$ticket->id)->assertOk()->assertJsonPath('data.description', $ticket->description)
            ->assertJsonPath('data.attachment_url', route('tickets.attachment', $ticket))->assertJsonPath('data.can_approve', false)
            ->assertJsonMissingPath('data.attempts')->assertJsonMissingPath('data.attachment_path')->assertJsonPath('data.history', []);
        $this->actingAs(User::factory()->adminLevel1()->create())->getJson('/api/tickets/'.$ticket->id)
            ->assertJsonPath('data.attempts', [])->assertJsonPath('data.can_approve', true);
        $this->actingAs(User::factory()->adminLevel2()->create())->getJson('/api/tickets/'.$ticket->id)->assertForbidden();
    }

    public function test_read_actions_are_scoped_to_the_owner(): void
    {
        $ticket = Ticket::factory()->create();
        $owner = $ticket->user;
        $event = new TicketReviewed($owner->id, $ticket->id, $ticket->title, TicketStatus::REJECTED_LEVEL_1, 'Requires receipt');
        event($event);
        event($event);
        $notice = $owner->notifications()->firstOrFail();
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee('Requires receipt');
        $this->post(route('notifications.read', $notice))->assertNotFound();
        $this->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(2, $owner->unreadNotifications()->count());
        $this->actingAs($owner)->get('/dashboard')->assertSee('Requires receipt')->assertSee('2 unread');
        $this->post(route('notifications.read', $notice))->assertRedirect();
        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->post(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }
}
