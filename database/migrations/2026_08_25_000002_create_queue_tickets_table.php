<?php

use App\Enums\QueueTicketStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // nullOnDelete, not cascade: a customer record disappearing must not erase
            // queue history. Customers are never deleted today (REQUIREMENTS §3) — this is
            // just the correct edge behaviour if that ever changes.
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedInteger('number');
            $table->date('queue_date');
            $table->enum('status', QueueTicketStatus::values())->default(QueueTicketStatus::Waiting->value);
            $table->timestamp('serving_started_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            // Deliberately NOT a unique index on (user_id, queue_date, number):
            // numbers are reusable once a coupon is completed/cancelled, so the same
            // number legitimately appears many times per barber per day. Uniqueness is
            // application-level against status IN ('waiting','serving') only
            // (REQUIREMENTS §8 note, AI_AGENT_INSTRUCTIONS §3).
            $table->index(['user_id', 'queue_date', 'status']);
            $table->index(['user_id', 'queue_date', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_tickets');
    }
};
