<?php $__env->startPush('css'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('module/flight/css/duffel.css?_ver='.config('app.asset_version'))); ?>">
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<main class="duffel-flights container py-5">
    <?php if($testMode): ?><div class="duffel-test-banner" role="status"><?php echo e(__('Test mode: flights are not real')); ?></div><?php endif; ?>
    <?php echo $__env->make('admin.message', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <header class="duffel-heading"><h1><?php echo e(__('Find flights')); ?></h1><p><?php echo e(__('Search real-time flight offers with Konekta.')); ?></p></header>
    <form method="post" action="<?php echo e(route('flight.duffel.search')); ?>" class="duffel-search-form" data-duffel-search>
        <?php echo csrf_field(); ?>
        <div class="duffel-field"><label for="duffel-origin"><?php echo e(__('From')); ?></label><input id="duffel-origin" name="origin" value="<?php echo e(old('origin','LAD')); ?>" maxlength="3" autocomplete="off" data-suggest-url="<?php echo e(route('flight.duffel.suggestions')); ?>" required><div class="duffel-suggestions" data-for="duffel-origin"></div></div>
        <div class="duffel-field"><label for="duffel-destination"><?php echo e(__('To')); ?></label><input id="duffel-destination" name="destination" value="<?php echo e(old('destination')); ?>" maxlength="3" autocomplete="off" data-suggest-url="<?php echo e(route('flight.duffel.suggestions')); ?>" required><div class="duffel-suggestions" data-for="duffel-destination"></div></div>
        <div class="duffel-field"><label for="duffel-departure"><?php echo e(__('Departure')); ?></label><input type="date" id="duffel-departure" name="departure_date" value="<?php echo e(old('departure_date')); ?>" min="<?php echo e(now()->toDateString()); ?>" required></div>
        <div class="duffel-field duffel-return-field"><label for="duffel-return"><?php echo e(__('Return (optional)')); ?></label><input type="date" id="duffel-return" name="return_date" value="<?php echo e(old('return_date')); ?>" min="<?php echo e(now()->toDateString()); ?>"></div>
        <div class="duffel-field"><label for="duffel-adults"><?php echo e(__('Adults')); ?></label><input type="number" id="duffel-adults" name="adults" min="1" max="9" value="<?php echo e(old('adults',1)); ?>" required></div>
        <div class="duffel-field"><label for="duffel-children"><?php echo e(__('Children')); ?></label><input type="number" id="duffel-children" name="children" min="0" max="8" value="<?php echo e(old('children',0)); ?>"></div>
        <div class="duffel-field"><label for="duffel-infants"><?php echo e(__('Infants')); ?></label><input type="number" id="duffel-infants" name="infants" min="0" max="8" value="<?php echo e(old('infants',0)); ?>"></div>
        <div class="duffel-field"><label for="duffel-cabin"><?php echo e(__('Cabin class')); ?></label><select id="duffel-cabin" name="cabin_class"><option value="economy"><?php echo e(__('Economy')); ?></option><option value="premium_economy"><?php echo e(__('Premium economy')); ?></option><option value="business"><?php echo e(__('Business')); ?></option><option value="first"><?php echo e(__('First')); ?></option></select></div>
        <button class="btn btn-primary duffel-search-button" type="submit"><?php echo e(__('Search flights')); ?></button>
    </form>

    <?php if(!$results): ?>
        <section class="duffel-popular"><h2><?php echo e(__('Popular destinations from Luanda')); ?></h2><div class="duffel-destination-list">
            <?php $__currentLoopData = $popularDestinations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $place): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" class="duffel-destination-chip" data-destination="<?php echo e($place['code']); ?>"><?php echo e($place['name']); ?> · <?php echo e($place['code']); ?></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div></section>
    <?php elseif(count($results)): ?>
        <section class="duffel-results" aria-live="polite">
            <div class="duffel-results-heading"><h2><?php echo e(__('Available flights')); ?> <small><?php echo e(count($results)); ?></small></h2>
                <form method="post" action="<?php echo e(route('flight.duffel.search')); ?>" class="duffel-filter-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="origin" value="<?php echo e($searchPayload['slices'][0]['origin']); ?>"><input type="hidden" name="destination" value="<?php echo e($searchPayload['slices'][0]['destination']); ?>">
                    <input type="hidden" name="departure_date" value="<?php echo e($searchPayload['slices'][0]['departure_date']); ?>">
                    <?php if(isset($searchPayload['slices'][1])): ?><input type="hidden" name="return_date" value="<?php echo e($searchPayload['slices'][1]['departure_date']); ?>"><?php endif; ?>
                    <input type="hidden" name="adults" value="<?php echo e(collect($searchPayload['passengers'])->where('type','adult')->count()); ?>"><input type="hidden" name="children" value="<?php echo e(collect($searchPayload['passengers'])->where('type','child')->count()); ?>"><input type="hidden" name="infants" value="<?php echo e(collect($searchPayload['passengers'])->where('type','infant_without_seat')->count()); ?>"><input type="hidden" name="cabin_class" value="<?php echo e($searchPayload['cabin_class']); ?>">
                    <label><?php echo e(__('Stops')); ?> <select name="stops"><option value="any"><?php echo e(__('Any')); ?></option><option value="0" <?php if(request('stops')==='0'): echo 'selected'; endif; ?>><?php echo e(__('Direct')); ?></option><option value="1" <?php if(request('stops')==='1'): echo 'selected'; endif; ?>><?php echo e(__('Up to 1 stop')); ?></option><option value="2" <?php if(request('stops')==='2'): echo 'selected'; endif; ?>><?php echo e(__('Up to 2 stops')); ?></option></select></label>
                    <label><?php echo e(__('Airline')); ?> <select name="airline"><option value=""><?php echo e(__('Any airline')); ?></option><?php $__currentLoopData = $airlines ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code=>$name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($code); ?>" <?php if(request('airline')===$code): echo 'selected'; endif; ?>><?php echo e($name); ?> (<?php echo e($code); ?>)</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
                    <label><?php echo e(__('Departure time')); ?> <select name="departure_period"><option value="any"><?php echo e(__('Any time')); ?></option><option value="morning" <?php if(request('departure_period')==='morning'): echo 'selected'; endif; ?>><?php echo e(__('Morning')); ?></option><option value="afternoon" <?php if(request('departure_period')==='afternoon'): echo 'selected'; endif; ?>><?php echo e(__('Afternoon')); ?></option><option value="evening" <?php if(request('departure_period')==='evening'): echo 'selected'; endif; ?>><?php echo e(__('Evening')); ?></option><option value="night" <?php if(request('departure_period')==='night'): echo 'selected'; endif; ?>><?php echo e(__('Night')); ?></option></select></label>
                    <label><?php echo e(__('Max price (AOA)')); ?> <input name="max_price" type="number" min="0" step="1000" value="<?php echo e(request('max_price')); ?>" style="width:120px"></label>
                    <label><?php echo e(__('Sort by')); ?> <select name="sort"><option value="cheapest" <?php if(request('sort','cheapest')==='cheapest'): echo 'selected'; endif; ?>><?php echo e(__('Cheapest')); ?></option><option value="fastest" <?php if(request('sort')==='fastest'): echo 'selected'; endif; ?>><?php echo e(__('Fastest')); ?></option></select></label>
                    <button type="submit" class="btn btn-outline-primary"><?php echo e(__('Apply')); ?></button>
                </form>
            </div>
            <?php $__currentLoopData = $results; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $offer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <article class="duffel-offer-card">
                    <div class="duffel-offer-carrier">
                        <?php $carrier = $offer['konekta_summary']['slices'][0]['carriers'][0] ?? ($offer['owner'] ?? []); ?>
                        <?php if(!empty($carrier['logo_symbol_url'])): ?><img src="<?php echo e($carrier['logo_symbol_url']); ?>" alt="<?php echo e($carrier['name'] ?? ''); ?>" loading="lazy"><?php else: ?><span class="duffel-carrier-mark"><?php echo e(substr($carrier['iata_code'] ?? '✈',0,2)); ?></span><?php endif; ?>
                        <span><strong><?php echo e($carrier['name'] ?? __('Airline')); ?></strong><small><?php echo e($carrier['iata_code'] ?? ''); ?></small></span>
                    </div>
                    <div class="duffel-offer-slices">
                        <?php $__currentLoopData = $offer['konekta_summary']['slices']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="duffel-flight-leg">
                                <div><strong><?php echo e($slice['origin']); ?> → <?php echo e($slice['destination']); ?></strong><small><?php echo e($slice['departing_at'] ? \Carbon\Carbon::parse($slice['departing_at'])->format('d/m H:i') : ''); ?> – <?php echo e($slice['arriving_at'] ? \Carbon\Carbon::parse($slice['arriving_at'])->format('d/m H:i') : ''); ?></small></div>
                                <span><?php echo e($slice['stops'] === 0 ? __('Direct') : trans_choice(':count stop|:count stops',$slice['stops'],['count'=>$slice['stops']])); ?></span>
                                <small><?php echo e(app(\Modules\Flight\Services\DuffelPricing::class)->formatDuration($slice['duration'] ?? null)); ?></small>
                                <?php $__currentLoopData = $slice['carriers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $segmentCarrier): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><small class="duffel-operating-carrier"><?php echo e(__('Operated by')); ?> <?php echo e($segmentCarrier['name']); ?></small><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <div class="duffel-offer-extras">
                        <span><?php echo e(__('Baggage')); ?>: <?php echo e($offer['konekta_summary']['baggage'] ? implode(', ', $offer['konekta_summary']['baggage']) : __('Check fare conditions')); ?></span>
                        <span><?php echo e(__('Changes')); ?>: <?php echo e($offer['konekta_summary']['changeable'] ? __('Allowed') : __('Not included')); ?></span>
                        <span><?php echo e(__('Refund')); ?>: <?php echo e($offer['konekta_summary']['refundable'] ? __('Allowed') : __('Not included')); ?></span>
                        <?php if($offer['konekta_summary']['expires_at']): ?><span data-countdown="<?php echo e($offer['konekta_summary']['expires_at']); ?>"><?php echo e(__('Offer expires')); ?>: <time><?php echo e(\Carbon\Carbon::parse($offer['konekta_summary']['expires_at'])->diffForHumans()); ?></time></span><?php endif; ?>
                    </div>
                    <div class="duffel-offer-buy"><strong>Kz <?php echo e(number_format($offer['konekta_price']['selling_aoa'],0,',','.')); ?></strong><small><?php echo e(__('Total for :count passengers', ['count'=>count($offer['passengers'] ?? [])])); ?></small>
                        <a class="btn btn-primary" href="<?php echo e(route('flight.duffel.book',['offerId'=>$offer['id'],'request_id'=>$offerRequestId])); ?>"><?php echo e(__('Select flight')); ?></a>
                    </div>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </section>
    <?php elseif($results): ?>
        <p class="alert alert-info"><?php echo e(__('No flight offers found for those dates. Try another date or destination.')); ?></p>
    <?php endif; ?>
</main>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('js'); ?>
<script src="<?php echo e(asset('module/flight/js/duffel.js?_ver='.config('app.asset_version'))); ?>" defer></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Flight/Views/frontend/duffel/search.blade.php ENDPATH**/ ?>