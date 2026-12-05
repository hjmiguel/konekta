<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDuffelFlightOrders extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('bc_duffel_flight_orders')) Schema::create('bc_duffel_flight_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('booking_id')->nullable()->index();
            $table->unsignedBigInteger('flight_id')->nullable()->index();
            $table->string('duffel_offer_request_id', 80)->nullable();
            $table->string('duffel_offer_id', 80)->index();
            $table->string('duffel_order_id', 80)->nullable()->unique();
            $table->string('duffel_payment_id', 80)->nullable();
            $table->string('order_type', 16)->nullable();
            $table->string('status', 40)->default('awaiting_payment')->index();
            $table->string('currency', 3);
            $table->decimal('offer_amount', 12, 2);
            $table->decimal('selling_amount_aoa', 14, 2);
            $table->decimal('exchange_rate', 14, 4);
            $table->decimal('margin_amount_aoa', 14, 2)->default(0);
            $table->timestamp('offer_expires_at')->nullable();
            $table->timestamp('payment_required_by')->nullable();
            $table->longText('passengers_encrypted')->nullable();
            $table->longText('offer_snapshot')->nullable();
            $table->longText('order_snapshot')->nullable();
            $table->string('booking_reference', 40)->nullable();
            $table->string('cancellation_id', 80)->nullable();
            $table->decimal('refund_amount', 12, 2)->nullable();
            $table->string('refund_currency', 3)->nullable();
            $table->string('last_webhook_event_id', 80)->nullable()->index();
            $table->timestamps();
        });

        if (!Schema::hasTable('bc_duffel_webhook_events')) Schema::create('bc_duffel_webhook_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('event_id', 80)->unique();
            $table->string('event_type', 100);
            $table->string('processing_status', 30)->default('received');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('bc_duffel_webhook_events');
        Schema::dropIfExists('bc_duffel_flight_orders');
    }
}
