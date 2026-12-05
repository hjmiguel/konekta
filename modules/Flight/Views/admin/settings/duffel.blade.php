<div class="row">
    <div class="col-sm-4">
        <h3 class="form-group-title">{{ __('Duffel flight integration') }}</h3>
        <p class="form-group-desc">{{ __('The current deployment is locked to Duffel test mode.') }}</p>
    </div>
    <div class="col-sm-8">
        <div class="panel">
            <div class="panel-title"><strong>{{ __('Test settings') }}</strong></div>
            <div class="panel-body">
                <div class="alert alert-warning">{{ __('Test mode only. No real airline bookings or live Duffel balance will be used.') }} {{ __('Duffel Airways and its test balance are simulated.') }}</div>
                <div class="form-group"><label>{{ __('Duffel mode') }}</label><select class="form-control" disabled><option selected>test</option></select><small>{{ __('Set DUFFEL_MODE=test and DUFFEL_ACCESS_TOKEN_TEST in the server environment. Do not add tokens to this panel.') }}</small></div>
                <div class="form-group"><label>{{ __('USD to AOA rate') }}</label><input class="form-control" type="number" name="flight_duffel_usd_rate" min="0.01" step="0.01" value="{{ setting_item('flight_duffel_usd_rate',920) }}"></div>
                <div class="form-group"><label>{{ __('EUR to AOA rate') }}</label><input class="form-control" type="number" name="flight_duffel_eur_rate" min="0.01" step="0.01" value="{{ setting_item('flight_duffel_eur_rate',1000) }}"></div>
                <div class="form-group"><label>{{ __('Konekta margin (%)') }}</label><input class="form-control" type="number" name="flight_duffel_margin_percent" min="0" step="0.01" value="{{ setting_item('flight_duffel_margin_percent',0) }}"></div>
                <div class="form-group"><label>{{ __('Fixed margin per passenger (AOA)') }}</label><input class="form-control" type="number" name="flight_duffel_margin_fixed_aoa" min="0" step="1" value="{{ setting_item('flight_duffel_margin_fixed_aoa',0) }}"></div>
                <div class="form-group"><label>{{ __('ProxyPay sandbox reference validity (minutes)') }}</label><input class="form-control" type="number" name="flight_duffel_reference_minutes" min="5" max="1440" step="1" value="{{ setting_item('flight_duffel_reference_minutes',30) }}"></div>
                <div class="form-group"><button type="button" class="btn btn-primary" id="duffel-test-connection" data-url="{{ route('flight.admin.duffel.test') }}">{{ __('Test connection') }}</button> <a class="btn btn-default" href="{{ route('flight.admin.duffel.orders') }}">{{ __('View Duffel orders') }}</a><span class="ml-2" id="duffel-test-result" role="status"></span></div>
                <p class="text-muted">{{ __('The test balance is unlimited. Balance alerts apply only after an approved live launch.') }}</p>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('duffel-test-connection')?.addEventListener('click', async function () {
    const button = this;
    const result = document.getElementById('duffel-test-result');
    button.disabled = true;
    result.textContent = @json(__('Testing Duffel test connection…'));
    try {
        const response = await fetch(button.dataset.url, {method:'POST', headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept':'application/json'}});
        const data = await response.json();
        result.textContent = data.message || @json(__('Connection test failed.'));
        result.className = data.ok ? 'ml-2 text-success' : 'ml-2 text-danger';
    } catch (e) {
        result.textContent = @json(__('Connection test failed.'));
        result.className = 'ml-2 text-danger';
    } finally { button.disabled = false; }
});
</script>
