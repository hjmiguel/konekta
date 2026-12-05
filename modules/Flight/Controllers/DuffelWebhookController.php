<?php

namespace Modules\Flight\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Booking\Events\BookingUpdatedEvent;
use Modules\Booking\Models\Booking;
use Modules\Flight\Models\DuffelFlightOrder;
use Modules\Flight\Models\DuffelWebhookEvent;
use Modules\Flight\Services\DuffelBookingService;

class DuffelWebhookController extends Controller
{
    public function receive(Request $request, DuffelBookingService $bookings)
    {
        $raw = $request->getContent();
        if (!$this->validSignature($raw, (string) $request->header('X-Duffel-Signature'))) {
            Log::warning('Rejected Duffel webhook signature');
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $event = json_decode($raw, true);
        if (!is_array($event) || empty($event['id']) || empty($event['type'])) return response()->json(['error' => 'Invalid event'], 400);
        if (!empty($event['live_mode'])) return response()->json(['error' => 'Live-mode events are disabled'], 403);

        try {
            $record = DuffelWebhookEvent::firstOrCreate(
                ['event_id' => $event['id']],
                ['event_type' => $event['type'], 'processing_status' => 'received']
            );
            if (!$record->wasRecentlyCreated && $record->processing_status === 'processed') {
                return response()->json(['status' => 'already processed'], 200);
            }
        } catch (\Throwable $e) {
            Log::error('Could not record Duffel webhook event');
            return response()->json(['error' => 'Event store unavailable'], 503);
        }

        $object = $event['data']['object'] ?? [];
        $orderId = $object['order_id'] ?? ($event['idempotency_key'] ?? null);
        if (!$orderId && strpos((string) ($object['id'] ?? ''), 'ord_') === 0) $orderId = $object['id'];
        if (!$orderId && isset($object['order']['id'])) $orderId = $object['order']['id'];
        $row = $orderId ? DuffelFlightOrder::where('duffel_order_id', $orderId)->first() : null;
        if (!$row) {
            $record->processing_status = 'ignored';
            $record->save();
            return response()->json(['status' => 'unmatched test event'], 202);
        }

        $booking = $row->booking;
        $type = (string) $event['type'];
        if ($type === 'order.airline_initiated_change_detected') {
            $row->status = 'airline_change_detected';
            $row->order_snapshot = $bookings->safeOrderSnapshot($object);
            $bookings->sendUpdate($booking, __('Airline schedule change'), __('The airline has changed your itinerary. Please review your booking details or contact the Mbanji team.'));
            $this->notifyAdmin($booking, __('Duffel reported an airline-initiated flight change for booking :code.', ['code' => $booking->code]));
        } elseif ($type === 'order.cancelled' || (($type === 'order.updated') && ($object['status'] ?? '') === 'cancelled')) {
            $row->status = 'cancelled';
            $booking->status = Booking::CANCELLED;
            $booking->save();
            try { event(new BookingUpdatedEvent($booking)); } catch (\Throwable $e) { }
            $bookings->sendUpdate($booking, __('Flight booking cancelled'), __('The airline cancelled your flight booking. The Mbanji team will contact you about the next steps.'));
            $this->notifyAdmin($booking, __('Duffel cancelled flight booking :code.', ['code' => $booking->code]));
        } elseif (strpos($type, 'payment.') === 0 && (strpos($type, 'failed') !== false || ($object['status'] ?? '') === 'failed')) {
            $row->status = 'payment_failed';
            $booking->status = Booking::PROCESSING;
            $booking->save();
            $bookings->sendUpdate($booking, __('Flight payment needs review'), __('The airline payment for your booking did not complete. Our team will contact you shortly.'));
            $this->notifyAdmin($booking, __('Duffel payment failed for flight booking :code.', ['code' => $booking->code]));
        }

        $row->last_webhook_event_id = $event['id'];
        $row->save();
        $record->processing_status = 'processed';
        $record->save();
        return response()->json(['status' => 'processed'], 200);
    }

    private function validSignature(string $payload, string $header): bool
    {
        $secret = (string) config('services.duffel.webhook_secret');
        if (!$secret || !$header) return false;
        $parts = [];
        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) === 2) $parts[$pair[0]] = $pair[1];
        }
        $timestamp = $parts['t'] ?? '';
        $signature = strtolower($parts['v1'] ?? '');
        if (!ctype_digit((string) $timestamp) || abs(time() - (int) $timestamp) > 300 || !$signature) return false;
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        return hash_equals($expected, $signature);
    }

    private function notifyAdmin(Booking $booking, string $message): void
    {
        $email = setting_item('admin_email');
        if (!$email) return;
        try { \Illuminate\Support\Facades\Mail::raw($message, function ($mail) use ($email) { $mail->to($email)->subject(__('Flight update needs attention')); }); }
        catch (\Throwable $e) { Log::warning('Duffel webhook admin notification failed', ['booking_id' => $booking->id]); }
    }
}
