<?php
namespace Modules\Booking\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Booking\Events\BookingCreatedEvent;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\Payment;
use RuntimeException;

class ProxyPayGateway extends BaseGateway
{
    public $name = 'Multicaixa (ProxyPay)';

    public function getOptionsConfigs()
    {
        return [
            ['type'=>'checkbox','id'=>'enable','label'=>__('Enable ProxyPay Multicaixa?')],
            ['type'=>'input','id'=>'name','label'=>__('Custom Name'),'std'=>__('Multicaixa (ProxyPay)'),'multi_lang'=>'1'],
            ['type'=>'upload','id'=>'logo_id','label'=>__('Custom Logo')],
            ['type'=>'editor','id'=>'html','label'=>__('Custom HTML Description'),'multi_lang'=>'1'],
            ['type'=>'checkbox','id'=>'sandbox','label'=>__('Enable ProxyPay Sandbox?')],
            ['type'=>'input','id'=>'sandbox_api_key','label'=>__('ProxyPay Sandbox API Token')],
            ['type'=>'input','id'=>'api_key','label'=>__('ProxyPay Production API Token')],
            ['type'=>'input','id'=>'entity_id','label'=>__('Multicaixa Entity Number')],
            ['type'=>'input','id'=>'expiry_days','label'=>__('Reference validity in days'),'std'=>'2'],
        ];
    }

    protected function apiBase()
    {
        return $this->getOption('sandbox') ? 'https://api.sandbox.proxypay.co.ao' : 'https://api.proxypay.co.ao';
    }

    protected function apiRequest()
    {
        $sandboxToken = trim((string)$this->getOption('sandbox_api_key'));
        $token = trim((string)($this->getOption('sandbox') && $sandboxToken ? $sandboxToken : $this->getOption('api_key')));
        if (!$token) throw new RuntimeException(__('ProxyPay API Token is not configured.'));
        return Http::withHeaders(['Authorization'=>'Token '.$token,'Accept'=>'application/vnd.proxypay.v2+json'])->timeout(30);
    }

    public function process(Request $request, $booking, $service)
    {
        if (in_array($booking->status, [$booking::PAID,$booking::COMPLETED,$booking::CANCELLED])) throw new RuntimeException(__('Booking status does not allow payment.'));
        if (!$booking->pay_now || (float)$booking->pay_now <= 0) throw new RuntimeException(__('Booking total is zero. Can not process payment gateway!'));
        if (strtolower((string)setting_item('currency_main')) !== 'aoa') throw new RuntimeException(__('ProxyPay requires Angolan Kwanza (AOA) as the main currency.'));
        if (!trim($this->getOption('entity_id'))) throw new RuntimeException(__('Multicaixa Entity Number is not configured.'));

        $flightExpiryMinutes = (int) $booking->getMeta('proxypay_expiry_minutes', 0);
        $expires = $flightExpiryMinutes > 0
            ? now()->addMinutes(max(5, min(1440, $flightExpiryMinutes)))->setTimezone('Africa/Luanda')
            : now()->addDays(max(1,min(30,(int)$this->getOption('expiry_days',2))))->setTimezone('Africa/Luanda');
        $create = $this->apiRequest()->bodyFormat('body')->send('POST', $this->apiBase().'/reference_ids');
        if (!$create->successful()) {
            Log::error('ProxyPay reference allocation failed',['status'=>$create->status(),'body'=>$create->body()]);
            throw new RuntimeException(__('Could not create a Multicaixa reference. Please try again later.'));
        }
        $created = $create->json();
        $reference = is_array($created) ? ($created['reference_id'] ?? $created['id'] ?? null) : trim($create->body(), " \n\r\t\"");
        if (!$reference || !preg_match('/^\d+$/',(string)$reference)) {
            Log::error('ProxyPay returned invalid reference identifier',['body'=>$create->body()]);
            throw new RuntimeException(__('ProxyPay returned an invalid payment reference.'));
        }
        // ProxyPay v2 expects a decimal amount string, including two decimal places.
        $amount = number_format((float)$booking->pay_now,2,'.','');
        $payload = ['amount'=>$amount,'end_datetime'=>$expires->format('Y-m-d\TH:i:sP'),'custom_fields'=>['booking_id'=>(string)$booking->id,'booking_code'=>(string)$booking->code,'callback_url'=>$this->getWebhookUrl()]];
        $provision = $this->apiRequest()->asJson()->put($this->apiBase().'/references/'.$reference,$payload);
        if (!$provision->successful()) {
            Log::error('ProxyPay reference provisioning failed',['reference_id'=>$reference,'status'=>$provision->status(),'body'=>$provision->body()]);
            throw new RuntimeException(__('Could not activate the Multicaixa reference. Please try again.'));
        }

        $payment = new Payment();
        $payment->booking_id = $booking->id;
        $payment->payment_gateway = $this->id;
        $payment->status = 'draft';
        $payment->save();
        $payment->addMeta('proxypay_reference_id',(string)$reference);
        $payment->addMeta('proxypay_amount',$amount);
        $booking->status = $booking::UNPAID;
        $booking->payment_id = $payment->id;
        $booking->save();
        $booking->addMeta('proxypay_reference_id',(string)$reference);
        $booking->addMeta('proxypay_entity_id',trim($this->getOption('entity_id')));
        $booking->addMeta('proxypay_expires_at',$expires->format('d/m/Y H:i'));
        try { event(new BookingCreatedEvent($booking)); } catch (\Throwable $e) { Log::warning($e->getMessage()); }
        $response = response()->json(['url'=>$booking->getDetailUrl()]);
        return $booking->getMeta('duffel_flight_order_id') ? $response : $response->send();
    }

    public function callbackPayment(Request $request)
    {
        $token = trim((string) ($this->getOption('sandbox') ? $this->getOption('sandbox_api_key') : $this->getOption('api_key')));
        $signature = strtolower((string)$request->header('X-Signature'));
        $expected = hash_hmac('sha256',$request->getContent(),$token);
        if (!$token || !$signature || !hash_equals($expected,$signature)) {
            Log::warning('ProxyPay webhook rejected: invalid signature');
            return response()->json(['error'=>'Invalid signature'],401);
        }
        $data = $request->json()->all();
        $reference = (string)($data['reference_id'] ?? '');
        if (!$reference || !preg_match('/^\d+$/',$reference)) return response()->json(['error'=>'Missing reference_id'],400);
        $meta = \DB::table('bc_booking_meta')->where('name','proxypay_reference_id')->where('val',$reference)->first();
        $booking = $meta ? Booking::find($meta->booking_id) : null;
        $payment = $booking ? $booking->payment : null;
        if (!$payment || $payment->payment_gateway !== $this->id) return response()->json(['error'=>'Unknown reference'],404);
        $entity = trim($this->getOption('entity_id'));
        if ($entity !== '' && (string)($data['entity_id'] ?? '') !== $entity) {
            Log::warning('ProxyPay webhook entity mismatch',['booking_id'=>$booking->id]);
            return response()->json(['error'=>'Entity mismatch'],400);
        }
        if ($payment->status === 'completed') return response()->json(['status'=>'already processed'],200);
        $expectedCents = (int)round((float)$booking->pay_now*100);
        $receivedCents = (int)round((float)($data['amount'] ?? 0)*100);
        if ($expectedCents !== $receivedCents) {
            Log::warning('ProxyPay webhook amount mismatch',['booking_id'=>$booking->id,'expected_cents'=>$expectedCents,'received_cents'=>$receivedCents]);
            return response()->json(['error'=>'Amount mismatch'],400);
        }

        if ($booking->getMeta('duffel_flight_order_id')) {
            $issued = false;
            try {
                $issued = app(\Modules\Flight\Services\DuffelBookingService::class)->completeProxyPayPayment($booking);
            } catch (\Throwable $e) {
                Log::error('Duffel payment completion handler failed', ['booking_id' => $booking->id]);
            }
            $payment->status = 'completed';
            $payment->logs = json_encode(['source' => 'proxypay_sandbox_callback', 'reference_id' => $reference]);
            $payment->save();
            if ($issued) {
                $booking->paid += (float) $booking->pay_now;
                $booking->markAsPaid();
                return response()->json(['status'=>'flight issued'], 200);
            }
            $booking->status = Booking::PROCESSING;
            $booking->save();
            app(\Modules\Flight\Services\DuffelBookingService::class)->sendUpdate(
                $booking,
                __('Flight booking is being checked'),
                __('We received your test payment, but could not issue the flight automatically. Our team will contact you shortly.')
            );
            return response()->json(['status'=>'payment received; flight needs review'], 200);
        }

        $payment->status = 'completed';
        $payment->logs = json_encode($data);
        $payment->save();
        $booking->paid += (float)$booking->pay_now;
        $booking->markAsPaid();
        return response()->json(['status'=>'processed'],200);
    }

    public function confirmPayment(Request $request)
    {
        $booking = $request->query('code') ? Booking::where('code',$request->query('code'))->first() : null;
        return $booking ? redirect($booking->getDetailUrl()) : redirect('/');
    }
}
