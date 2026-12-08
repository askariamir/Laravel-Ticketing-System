<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\TicketDeliveryAttempt;
use App\Models\TicketStatusHistory;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class PersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_defaults_and_native_enum_casts(): void
    {
        $id = DB::table('users')->insertGetId(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
        $owner = User::findOrFail($id);
        $this->assertSame(UserRole::USER, $owner->role);
        $id = DB::table('tickets')->insertGetId([
            'user_id' => $owner->id,
            'title' => 'Repair',
            'description' => 'Repair the scanner.',
            'attachment_path' => 'test/file.png',
            'attachment_name' => 'file.png',
            'attachment_mime_type' => 'image/png',
        ]);
        $ticket = Ticket::findOrFail($id);
        $this->assertSame(TicketStatus::PENDING_LEVEL_1, $ticket->status);
        $this->assertTrue($ticket->user->is($owner));
        $this->assertTrue($owner->tickets->sole()->is($ticket));
        $this->assertFalse($owner->isFillable('role'));
        $this->assertFalse($ticket->isFillable('status'));
        $this->assertArrayNotHasKey('password', $owner->toArray());
    }

    public function test_audit_models_preserve_actor_status_time_and_transport_failure(): void
    {
        $ticket = Ticket::factory()->withStatus(TicketStatus::DELIVERY_FAILED)->create();
        $admin = User::factory()->adminLevel2()->create();
        $approval = TicketStatusHistory::factory()->for($ticket)->for($admin, 'actor')->create([
            'from_status' => TicketStatus::PENDING_LEVEL_2,
            'to_status' => TicketStatus::APPROVED,
        ]);
        $system = TicketStatusHistory::factory()->for($ticket)->create([
            'from_status' => TicketStatus::APPROVED,
            'to_status' => TicketStatus::DELIVERY_FAILED,
        ]);
        $attempt = TicketDeliveryAttempt::factory()->for($ticket)->create()->refresh();

        $this->assertTrue($approval->actor->is($admin));
        $this->assertTrue($admin->ticketStatusHistories->sole()->is($approval));
        $this->assertTrue($ticket->statusHistories->contains($system));
        $this->assertTrue($system->ticket->is($ticket));
        $this->assertNull($system->actor);
        $this->assertSame(TicketStatus::APPROVED, $system->fresh()->from_status);
        $this->assertSame(TicketStatus::DELIVERY_FAILED, $system->fresh()->to_status);
        $this->assertTrue($attempt->ticket->is($ticket));
        $this->assertTrue($ticket->deliveryAttempts->sole()->is($attempt));
        $this->assertFalse($attempt->successful);
        $this->assertNull($attempt->http_status);
        $this->assertNotNull($attempt->attempted_at);

        $this->expectException(QueryException::class);
        TicketDeliveryAttempt::factory()->for($ticket)->create(['attempt_number' => 1]);
    }

    public function test_reseeding_admins_preserves_passwords_and_roles(): void
    {
        $this->seed(AdminSeeder::class);
        $admin = User::where('email', 'admin1@example.com')->sole();
        $this->assertSame(UserRole::ADMIN_LEVEL_1, $admin->role);
        $this->assertTrue(Hash::check('password', $admin->password));
        $admin->password = 'changed-password';
        $admin->save();
        $this->seed(AdminSeeder::class);
        $this->assertDatabaseCount('users', 2);
        $this->assertSame($admin->password, $admin->fresh()->password);
        $this->assertSame(UserRole::ADMIN_LEVEL_2, User::where('email', 'admin2@example.com')->sole()->role);
    }

    public function test_demo_fixture_covers_every_status_and_can_be_reseeded(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('tickets', 7);
        $this->assertDatabaseCount('ticket_status_histories', 20);
        $this->assertDatabaseCount('ticket_delivery_attempts', 3);

        foreach (TicketStatus::cases() as $status) {
            $ticket = Ticket::where('status', $status)->sole();
            $this->assertSame($status, $ticket->statusHistories()->latest('created_at')->firstOrFail()->to_status);
            $this->assertSame($status === TicketStatus::DELIVERED, $ticket->delivered_at !== null);
            $this->assertSame($status === TicketStatus::DELIVERY_FAILED, $ticket->next_retry_at !== null);
            Storage::disk('local')->assertExists($ticket->attachment_path);
        }
    }

    public function test_demo_seeding_is_blocked_in_production(): void
    {
        $this->app->instance('env', 'production');
        $this->expectException(LogicException::class);
        (new AdminSeeder)->run();
    }
}
