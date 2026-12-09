<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_delivery_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->boolean('successful');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('response_message')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('attempted_at');
            $table->unique(['ticket_id', 'attempt_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_delivery_attempts');
    }
};
