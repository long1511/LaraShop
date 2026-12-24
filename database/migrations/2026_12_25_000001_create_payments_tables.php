<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('unpaid')->after('payment_method');
            $table->index(['payment_status', 'created_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('provider', 30);
            // Reference the gateway gives us; webhooks and settlement files use it
            $table->string('provider_ref', 100)->nullable();
            // Sent by the client: a retried "pay" request returns the same payment
            $table->string('idempotency_key', 100);
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('refunded_amount')->default(0);
            $table->char('currency', 3)->default('VND');
            $table->string('status', 20);
            $table->string('checkout_url', 500)->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_ref']);
            $table->unique(['order_id', 'idempotency_key']);
            $table->index(['provider', 'status', 'paid_at']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('reason');
            $table->string('idempotency_key', 100);
            $table->string('provider_ref', 100)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['payment_id', 'idempotency_key']);
        });

        // Inbox of gateway webhooks: the unique key makes a redelivered event a no-op
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('event_id', 100);
            $table->string('type', 50);
            $table->string('provider_ref', 100)->nullable();
            $table->string('result', 30)->nullable();
            $table->json('payload');
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_status', 'created_at']);
            $table->dropColumn('payment_status');
        });
    }
};
