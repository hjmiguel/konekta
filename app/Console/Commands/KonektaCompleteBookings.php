<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Modules\Booking\Events\BookingUpdatedEvent;
use Modules\Booking\Models\Booking;
use Modules\Review\Emails\ReviewRequestEmail;
use Modules\Review\Models\Review;
use Throwable;

class KonektaCompleteBookings extends Command
{
    protected $signature = 'konekta:complete-bookings {--dry-run : Show eligible transitions without updating or emailing}';
    protected $description = 'Complete past paid or confirmed bookings and send review emails.';

    public function handle(): int
    {
        $expired = Booking::query()->whereIn('status', [Booking::PAID, Booking::CONFIRMED])
            ->whereRaw('DATE(COALESCE(end_date, start_date)) < ?', [now()->toDateString()]);
        $count = (clone $expired)->count();
        $this->info("Bookings eligible for completion: {$count}");
        if ($this->option('dry-run')) return self::SUCCESS;

        (clone $expired)->orderBy('id')->chunkById(100, function ($bookings) {
            foreach ($bookings as $booking) {
                $from = $booking->status;
                DB::transaction(function () use ($booking, $from) {
                    $booking->status = Booking::COMPLETED;
                    $booking->completed_at = now();
                    $booking->save();
                    DB::table('bc_booking_status_history')->insert([
                        'booking_id' => $booking->id, 'from_status' => $from,
                        'to_status' => Booking::COMPLETED,
                        'note' => 'Automatically completed after service date.',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                });
                event(new BookingUpdatedEvent($booking));
            }
        });
        $this->sendReviewEmails();
        return self::SUCCESS;
    }

    private function sendReviewEmails(): void
    {
        if (!setting_item('review_request_enabled', 0)) return;
        $requestDays = max(0, (int) setting_item('review_request_delay_days', 1));
        $reminderDays = max(1, (int) setting_item('review_reminder_delay_days', 5));
        $requestCutoff = now()->subDays($requestDays);

        Booking::query()->where('status', Booking::COMPLETED)->whereNotNull('completed_at')
            ->where('completed_at', '<=', $requestCutoff)->whereNull('review_request_sent_at')
            ->whereNotNull('email')->orderBy('id')->chunkById(100, function ($bookings) {
                foreach ($bookings as $booking) $this->sendOne($booking, false);
            });

        $reminderCutoff = now()->subDays($reminderDays);
        Booking::query()->where('status', Booking::COMPLETED)->whereNotNull('review_request_sent_at')
            ->where('review_request_sent_at', '<=', $reminderCutoff)->whereNull('review_reminder_sent_at')
            ->whereNotNull('email')->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('bc_review')->whereColumn('bc_review.booking_id', 'bc_bookings.id')->whereNull('bc_review.deleted_at');
            })->orderBy('id')->chunkById(100, function ($bookings) {
                foreach ($bookings as $booking) $this->sendOne($booking, true);
            });
    }

    private function sendOne(Booking $booking, bool $reminder): void
    {
        if (Review::where('booking_id', $booking->id)->exists()) return;
        $oldLocale = app()->getLocale();
        $locale = strtolower(substr((string) ($booking->getMeta('locale') ?: config('app.locale')), 0, 2));
        if (!in_array($locale, ['pt', 'en', 'fr'], true)) $locale = 'pt';
        app()->setLocale($locale);
        try {
            $service = $booking->service;
            $serviceName = $service ? ($service->translate()->title ?? $service->title) : __('your stay');
            $url = URL::temporarySignedRoute('review.booking.form', now()->addDays(30), ['bookingId' => $booking->id, 'lang' => $locale]);
            Mail::to($booking->email)->send(new ReviewRequestEmail($serviceName, $url, $reminder));
            $booking->forceFill($reminder ? ['review_reminder_sent_at' => now()] : ['review_request_sent_at' => now()])->save();
        } catch (Throwable $e) {
            Log::error('Konekta review request email failed', ['booking_id' => $booking->id, 'reminder' => $reminder, 'exception' => $e->getMessage()]);
        } finally {
            app()->setLocale($oldLocale);
        }
    }
}
