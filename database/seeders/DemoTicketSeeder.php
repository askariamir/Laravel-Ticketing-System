<?php

namespace Database\Seeders;

use App\Enums\TicketStatus as Status;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemoTicketSeeder extends LocalDemoSeeder
{
    protected function seedDemo(): void
    {
        $levelOne = User::where('email', 'admin1@example.com')->firstOrFail();
        $levelTwo = User::where('email', 'admin2@example.com')->firstOrFail();
        $pending = Status::PENDING_LEVEL_1;
        $forwarded = Status::PENDING_LEVEL_2;
        $approved = Status::APPROVED;
        $failed = Status::DELIVERY_FAILED;

        $samples = [
            ['Scanner leaves blank pages', [$pending]],
            ['Restore access to the shared calendar', [$pending, $forwarded]],
            ['Replace a personal keyboard', [$pending, Status::REJECTED_LEVEL_1]],
            ['Purchase another conference display', [$pending, $forwarded, Status::REJECTED_LEVEL_2]],
            ['Repair the reception printer', [$pending, $forwarded, $approved]],
            ['Replace a damaged network socket', [$pending, $forwarded, $approved, $failed]],
            ['Restore the training room projector', [$pending, $forwarded, $approved, $failed, Status::DELIVERED]],
        ];

        $disk = Storage::disk('local');
        $image = file_get_contents(database_path('seeders/fixtures/sample.png'));

        foreach ($samples as $index => [$title, $timeline]) {
            $slug = str($title)->slug();
            $path = "demo/tickets/{$slug}.png";
            if (! $disk->put($path, $image)) {
                throw new RuntimeException("Cannot create sample attachment {$path}.");
            }

            DB::transaction(function () use ($index, $title, $timeline, $path, $levelOne, $levelTwo) {
                $email = $index % 2 === 0 ? 'user@example.com' : 'user2@example.com';
                $owner = User::where('email', $email)->lockForUpdate()->firstOrFail();
                if ($owner->tickets()->where('attachment_path', $path)->exists()) {
                    return;
                }

                $start = CarbonImmutable::parse('2026-01-05 09:00:00', 'UTC')->addDays($index);
                $end = $start->addHours(count($timeline) - 1);
                $status = end($timeline);
                $ticket = $owner->tickets()->create([
                    'title' => $title,
                    'description' => "Facilities request: {$title}. See the attached sample image.",
                    'attachment_path' => $path,
                    'attachment_name' => 'sample.png',
                    'attachment_mime_type' => 'image/png',
                    'status' => $status,
                    'created_at' => $start,
                    'updated_at' => $end,
                    'next_retry_at' => $status === Status::DELIVERY_FAILED ? $end->addHour() : null,
                    'delivered_at' => $status === Status::DELIVERED ? $end : null,
                ]);

                $attempt = 0;
                foreach ($timeline as $step => $state) {
                    $at = $start->addHours($step);
                    [$actor, $reason] = match ($state) {
                        Status::PENDING_LEVEL_1 => [$owner, null],
                        Status::PENDING_LEVEL_2 => [$levelOne, 'Request verified against the asset register.'],
                        Status::REJECTED_LEVEL_1 => [$levelOne, 'Personal equipment is outside the support agreement.'],
                        Status::REJECTED_LEVEL_2 => [$levelTwo, 'The purchase exceeds the approved equipment budget.'],
                        Status::APPROVED => [$levelTwo, 'Service and budget approved.'],
                        Status::DELIVERY_FAILED, Status::DELIVERED => [null, null],
                    };

                    $ticket->statusHistories()->create([
                        'from_status' => $timeline[$step - 1] ?? null,
                        'to_status' => $state,
                        'actor_id' => $actor?->id,
                        'reason' => $reason,
                        'created_at' => $at,
                    ]);

                    if (in_array($state, [Status::DELIVERY_FAILED, Status::DELIVERED], true)) {
                        $this->recordSampleAttempt($ticket, ++$attempt, $state === Status::DELIVERED, $at);
                    }
                }
            });
        }
    }

    private function recordSampleAttempt(Ticket $ticket, int $number, bool $successful, CarbonImmutable $at): void
    {
        $ticket->deliveryAttempts()->create([
            'attempt_number' => $number,
            'successful' => $successful,
            'http_status' => $successful ? 200 : 500,
            'error_message' => $successful ? null : 'Demo service returned HTTP 500.',
            'duration_ms' => $successful ? 90 : 140,
            'attempted_at' => $at,
        ]);
    }
}
