<?php $__env->startPush('css'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('module/flight/css/duffel.css?_ver='.config('app.asset_version'))); ?>">
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<main class="duffel-flights container py-5">
    <div class="duffel-test-banner" role="status"><?php echo e(__('Test mode: flights are not real')); ?></div>
    <?php echo $__env->make('admin.message', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <h1><?php echo e(__('Passenger details')); ?></h1>
    <div class="duffel-price-check">
        <strong><?php echo e(__('Current flight price')); ?>: Kz <?php echo e(number_format($quote['selling_aoa'],0,',','.')); ?></strong>
        <span><?php echo e(__('Duffel offer')); ?>: <?php echo e($quote['currency']); ?> <?php echo e(number_format($quote['offer_amount'],2,',','.')); ?></span>
        <?php if(session('price_changed')): ?><p class="alert alert-warning"><?php echo e(__('The flight price changed. Review the updated total before continuing.')); ?> <strong>Kz <?php echo e(number_format($quote['selling_aoa'],0,',','.')); ?></strong></p><?php endif; ?>
    </div>
    <form method="post" action="<?php echo e(route('flight.duffel.book.store')); ?>" class="duffel-passenger-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="offer_id" value="<?php echo e($offer['id']); ?>">
        <input type="hidden" name="offer_request_id" value="<?php echo e($offerRequestId); ?>">
        <input type="hidden" name="expected_offer_amount" value="<?php echo e($quote['offer_amount']); ?>">
        <section class="duffel-contact-fields">
            <h2><?php echo e(__('Booking contact')); ?></h2>
            <label><?php echo e(__('First name')); ?><input name="first_name" value="<?php echo e(old('first_name',$profile->first_name ?? '')); ?>" required></label>
            <label><?php echo e(__('Last name')); ?><input name="last_name" value="<?php echo e(old('last_name',$profile->last_name ?? '')); ?>" required></label>
            <label><?php echo e(__('Email')); ?><input type="email" name="email" value="<?php echo e(old('email',$profile->email ?? '')); ?>" required></label>
            <label><?php echo e(__('Phone')); ?><input name="phone" value="<?php echo e(old('phone',$profile->phone ?? '')); ?>" required></label>
            <label><?php echo e(__('Country code')); ?><input name="country" value="<?php echo e(old('country',$profile->country ?? 'AO')); ?>" minlength="2" maxlength="2" required></label>
        </section>
        <?php $__currentLoopData = $offer['passengers'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $offerPassenger): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <section class="duffel-passenger-card">
                <h2><?php echo e(__('Passenger :number', ['number'=>$index+1])); ?> <small><?php echo e(__(ucfirst(str_replace('_',' ',$offerPassenger['type'] ?? 'adult')))); ?></small></h2>
                <div class="duffel-passenger-fields">
                    <label><?php echo e(__('Given name (as in passport)')); ?><input name="passengers[<?php echo e($index); ?>][given_name]" value="<?php echo e(old("passengers.$index.given_name", $index === 0 ? ($profile->first_name ?? '') : '')); ?>" autocomplete="given-name" required></label>
                    <label><?php echo e(__('Family name (as in passport)')); ?><input name="passengers[<?php echo e($index); ?>][family_name]" value="<?php echo e(old("passengers.$index.family_name", $index === 0 ? ($profile->last_name ?? '') : '')); ?>" autocomplete="family-name" required></label>
                    <label><?php echo e(__('Date of birth')); ?><input type="date" name="passengers[<?php echo e($index); ?>][born_on]" value="<?php echo e(old("passengers.$index.born_on", $index === 0 ? ($profile->birthday ?? '') : '')); ?>" required></label>
                    <label><?php echo e(__('Title')); ?><select name="passengers[<?php echo e($index); ?>][title]" required><option value=""><?php echo e(__('Select')); ?></option><option value="mr" <?php if(old("passengers.$index.title")==='mr'): echo 'selected'; endif; ?>><?php echo e(__('Mr')); ?></option><option value="mrs" <?php if(old("passengers.$index.title")==='mrs'): echo 'selected'; endif; ?>><?php echo e(__('Mrs')); ?></option><option value="miss" <?php if(old("passengers.$index.title")==='miss'): echo 'selected'; endif; ?>><?php echo e(__('Miss')); ?></option><option value="ms" <?php if(old("passengers.$index.title")==='ms'): echo 'selected'; endif; ?>><?php echo e(__('Ms')); ?></option><option value="dr" <?php if(old("passengers.$index.title")==='dr'): echo 'selected'; endif; ?>><?php echo e(__('Dr')); ?></option></select></label>
                    <label><?php echo e(__('Gender')); ?><select name="passengers[<?php echo e($index); ?>][gender]" required><option value=""><?php echo e(__('Select')); ?></option><option value="f" <?php if(old("passengers.$index.gender")==='f'): echo 'selected'; endif; ?>><?php echo e(__('Female')); ?></option><option value="m" <?php if(old("passengers.$index.gender")==='m'): echo 'selected'; endif; ?>><?php echo e(__('Male')); ?></option></select></label>
                    <label><?php echo e(__('Email')); ?><input type="email" name="passengers[<?php echo e($index); ?>][email]" value="<?php echo e(old("passengers.$index.email", $index === 0 ? ($profile->email ?? '') : '')); ?>" required></label>
                    <label><?php echo e(__('Phone')); ?><input name="passengers[<?php echo e($index); ?>][phone_number]" value="<?php echo e(old("passengers.$index.phone_number", $index === 0 ? ($profile->phone ?? '') : '')); ?>" required></label>
                    <?php if(!empty($offerPassenger['identity_documents_required'])): ?>
                        <label><?php echo e(__('Passport number')); ?><input name="passengers[<?php echo e($index); ?>][passport_number]" value="<?php echo e(old("passengers.$index.passport_number")); ?>" required></label>
                        <label><?php echo e(__('Passport expiry')); ?><input type="date" name="passengers[<?php echo e($index); ?>][passport_expires_on]" value="<?php echo e(old("passengers.$index.passport_expires_on")); ?>" required></label>
                        <label><?php echo e(__('Passport issuing country')); ?><input name="passengers[<?php echo e($index); ?>][passport_issuing_country]" value="<?php echo e(old("passengers.$index.passport_issuing_country")); ?>" minlength="2" maxlength="2" required></label>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <p class="duffel-reference-note"><?php echo e(__('A Multicaixa reference will be created in ProxyPay sandbox. No real payment will be taken.')); ?></p>
        <label class="duffel-terms"><input type="checkbox" name="accept_terms" value="1" required> <?php echo e(__('I have read and accept the terms and conditions.')); ?></label>
        <button type="submit" class="btn btn-primary duffel-search-button"><?php echo e(__('Continue to Multicaixa sandbox')); ?></button>
    </form>
</main>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Flight/Views/frontend/duffel/passengers.blade.php ENDPATH**/ ?>