<?php

namespace Modules\Flight\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\AdminController;
use Modules\Booking\Events\BookingUpdatedEvent;
use Modules\Flight\Models\DuffelFlightOrder;
use Modules\Flight\Services\DuffelAuthenticationException;
use Modules\Flight\Services\DuffelClient;
use Modules\Flight\Services\DuffelBookingService;

class DuffelController extends AdminController
{
    private DuffelClient $client;
    private DuffelBookingService $bookings;

    public function __construct(DuffelClient $client, DuffelBookingService $bookings)
    {
        $this->client = $client;
        $this->bookings = $bookings;
        $this->setActiveMenu(route('flight.admin.duffel.orders'));
    }

    public function orders(Request $request)
    {
        $this->checkPermission('booking_view');
        return view('Flight::admin.duffel.orders', [
            'rows' => DuffelFlightOrder::with(['booking','flight'])->latest()->paginate(25),
            'page_title' => __('Duffel flight orders'),
            'testMode' => true,
        ]);
    }

    public function testConnection()
    {
        $this->checkPermission('flight_update');
        try {
            $this->client->testConnection();
            return response()->json(['ok' => true, 'message' => __('Duffel test connection succeeded.')]);
        } catch (DuffelAuthenticationException $e) {
            return response()->json(['ok' => false, 'message' => $e->diagnostic], 422);
        } catch (\Throwable $e) {
            Log::warning('Duffel connection test failed', ['reason' => class_basename($e)]);
            return response()->json(['ok' => false, 'message' => __('Duffel test connection failed. Check the application logs and try again.')], 422);
        }
    }

    public function quoteCancellation(Request $request, int $id)
    {
        $this->checkPermission('booking_update');
        $row = DuffelFlightOrder::findOrFail($id);
        if (!$row->duffel_order_id || $row->status !== 'issued') return back()->with('error', __('Only issued Duffel orders can be cancelled.'));

        try {
            $response = $this->client->request('POST', '/air/order_cancellations', [], ['data' => ['order_id' => $row->duffel_order_id]], 'duffel-cancel-quote-' . $row->id . '-' . now()->timestamp);
            $cancellation = $response['data'] ?? [];
            $row->cancellation_id = $cancellation['id'] ?? null;
            $row->refund_amount = $cancellation['refund_amount'] ?? null;
            $row->refund_currency = $cancellation['refund_currency'] ?? null;
            $row->status = 'cancellation_quoted';
            $row->save();
            return back()->with('success', __('Refund quote received. Review the amount before confirming cancellation.'));
        } catch (\Throwable $e) {
            Log::warning('Duffel cancellation quote failed', ['duffel_flight_order_id' => $row->id]);
            return back()->with('error', __('Duffel could not quote this cancellation.'));
        }
    }

    public function confirmCancellation(Request $request, int $id)
    {
        $this->checkPermission('booking_update');
        $request->validate(['confirm_refund' => ['required', 'accepted']]);
        $row = DuffelFlightOrder::with('booking')->findOrFail($id);
        if (!$row->cancellation_id || $row->status !== 'cancellation_quoted') return back()->with('error', __('Create a fresh cancellation quote before confirming.'));

        try {
            $this->client->request('POST', '/air/order_cancellations/' . rawurlencode($row->cancellation_id) . '/actions/confirm');
            $row->status = 'cancelled';
            $row->save();
            if ($row->booking) {
                $row->booking->status = \Modules\Booking\Models\Booking::CANCELLED;
                $row->booking->save();
                try { event(new BookingUpdatedEvent($row->booking)); } catch (\Throwable $e) { }
                $this->bookings->sendUpdate($row->booking, __('Flight cancellation confirmed'), __('Your airline booking was cancelled. The airline refund quote is :amount :currency. Konekta will process the corresponding Multicaixa refund separately.', ['amount' => $row->refund_amount, 'currency' => $row->refund_currency]));
            }
            return back()->with('success', __('Duffel confirmed the flight cancellation. Process the Multicaixa refund to the customer.'));
        } catch (\Throwable $e) {
            Log::warning('Duffel cancellation confirmation failed', ['duffel_flight_order_id' => $row->id]);
            return back()->with('error', __('Duffel could not confirm this cancellation.'));
        }
    }
}
