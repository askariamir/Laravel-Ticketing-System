<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private array $temporaryFiles = [];

    private const PDF = "%PDF-1.4\n% Ticket attachment\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function upload(string $name, string $content): UploadedFile
    {
        $file = UploadedFile::fake()->createWithContent($name, $content);

        $this->temporaryFiles[] = $file;

        return new UploadedFile($file->getPathname(), $name, null, null, true);
    }

    public function test_owner_can_create_ticket_and_download_private_attachment(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('tickets.create'))->assertOk()->assertSee('multipart/form-data');
        $this->post(route('tickets.store'), [
            'title' => 'Printer repair',
            'description' => 'The printer needs servicing.',
            'attachment' => $this->upload('report.pdf', self::PDF),
            'user_id' => User::factory()->create()->id,
            'status' => TicketStatus::DELIVERED->value,
            'delivered_at' => now()->toDateTimeString(),
        ])->assertRedirect(route('dashboard'));

        $ticket = Ticket::sole();
        $this->assertTrue($ticket->user->is($owner));
        $this->assertSame(TicketStatus::PENDING_LEVEL_1, $ticket->status);
        $this->assertNull($ticket->delivered_at);
        $history = $ticket->statusHistories()->sole();
        $this->assertTrue($history->actor->is($owner));
        $this->assertNull($history->from_status);
        $this->assertSame($ticket->status, $history->to_status);
        Storage::disk('local')->assertExists($ticket->attachment_path);
        Storage::disk('public')->assertMissing($ticket->attachment_path);
        $this->assertSame('application/pdf', $ticket->attachment_mime_type);
        $this->assertNotSame('report.pdf', basename($ticket->attachment_path));
        $response = $this->get(route('tickets.attachment', $ticket))->assertDownload('report.pdf');
        $this->assertSame(self::PDF, $response->streamedContent());
    }

    public function test_creation_is_restricted_to_regular_users(): void
    {
        $this->get('/tickets/create')->assertRedirect(route('login'));
        $this->post('/tickets')->assertRedirect(route('login'));
        foreach ([User::factory()->adminLevel1()->create(), User::factory()->adminLevel2()->create()] as $admin) {
            $this->actingAs($admin)->get('/tickets/create')->assertForbidden();
            $this->post('/tickets')->assertForbidden();
        }
    }

    public function test_attachment_contents_and_size_are_validated(): void
    {
        $this->actingAs(User::factory()->create());
        $input = ['title' => 'Repair', 'description' => 'Details'];
        $this->post('/tickets', $input)->assertSessionHasErrors('attachment');
        $this->post('/tickets', $input + ['attachment' => $this->upload('fake.pdf', 'plain text')])
            ->assertSessionHasErrors('attachment');
        $this->post('/tickets', $input + ['attachment' => $this->upload('large.pdf', str_pad(self::PDF, 10240 * 1024 + 1))])
            ->assertSessionHasErrors('attachment');
        $this->assertDatabaseCount('tickets', 0);
        $this->post('/tickets', $input + ['attachment' => $this->upload('sample.png', file_get_contents(database_path('seeders/fixtures/sample.png')))])
            ->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
        $this->assertSame('image/png', Ticket::sole()->attachment_mime_type);
    }

    public function test_submission_validates_mysql_storage_limits(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/tickets', [
            'title' => 'Storage limits',
            'description' => str_repeat('é', 32768),
            'attachment' => $this->upload(str_repeat('a', 252).'.pdf', self::PDF),
        ])->assertUnprocessable()->assertJsonValidationErrors(['description', 'attachment']);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_database_failure_rolls_back_ticket_and_removes_file(): void
    {
        DB::statement("CREATE TRIGGER fail_history BEFORE INSERT ON ticket_status_histories BEGIN SELECT RAISE(FAIL, 'test history failure'); END");
        $this->withoutExceptionHandling()->actingAs(User::factory()->create());
        try {
            $this->post('/tickets', ['title' => 'Example', 'description' => 'Details', 'attachment' => $this->upload('file.pdf', self::PDF)]);
            $this->fail('Expected history insertion to fail.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('test history failure', $error->getMessage());
        }
        $this->assertDatabaseCount('tickets', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_attachment_access_uses_review_visibility_before_checking_storage(): void
    {
        $ticket = Ticket::factory()->create();
        $url = route('tickets.attachment', $ticket);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $levelTwo = User::factory()->adminLevel2()->create();
        $this->actingAs($levelTwo)->get($url)->assertForbidden();
        $this->actingAs($ticket->user)->get($url)->assertNotFound();
        Storage::disk('local')->put($ticket->attachment_path, 'attachment');
        $this->actingAs(User::factory()->adminLevel1()->create())->get($url)->assertDownload();
        $ticket->status = TicketStatus::PENDING_LEVEL_2;
        $ticket->save();
        $this->actingAs($levelTwo)->get($url)->assertDownload();
    }
}
