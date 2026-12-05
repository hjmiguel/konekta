<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bc_bookings')) {
            Schema::table('bc_bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bc_bookings', 'completed_at')) $table->dateTime('completed_at')->nullable();
                if (!Schema::hasColumn('bc_bookings', 'review_request_sent_at')) $table->dateTime('review_request_sent_at')->nullable();
                if (!Schema::hasColumn('bc_bookings', 'review_reminder_sent_at')) $table->dateTime('review_reminder_sent_at')->nullable();
            });
        }
        if (Schema::hasTable('bc_review') && !Schema::hasColumn('bc_review', 'booking_id')) {
            Schema::table('bc_review', function (Blueprint $table) {
                $table->unsignedBigInteger('booking_id')->nullable()->unique();
            });
        }
        if (!Schema::hasTable('bc_booking_status_history')) {
            Schema::create('bc_booking_status_history', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('booking_id');
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->string('note', 255)->nullable();
                $table->timestamps();
                $table->index(['booking_id', 'created_at'], 'bc_booking_status_history_booking_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bc_booking_status_history');
        if (Schema::hasTable('bc_review') && Schema::hasColumn('bc_review', 'booking_id')) {
            Schema::table('bc_review', function (Blueprint $table) { $table->dropUnique(['booking_id']); $table->dropColumn('booking_id'); });
        }
        if (Schema::hasTable('bc_bookings')) {
            Schema::table('bc_bookings', function (Blueprint $table) {
                foreach (['completed_at','review_request_sent_at','review_reminder_sent_at'] as $column) {
                    if (Schema::hasColumn('bc_bookings', $column)) $table->dropColumn($column);
                }
            });
        }
    }
};
