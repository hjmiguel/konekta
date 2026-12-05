<?php
    $checkoutCountry = old('country', $user->country ?? '');
    if (!$checkoutCountry) $checkoutCountry = 'AO';
    $checkoutHasProfile = $user && $user->first_name && $user->last_name && $user->email && $user->phone;
?>
<div class="form-checkout" id="form-checkout">
    <input type="hidden" name="code" value="<?php echo e($booking->code); ?>">
    <div class="form-section kn-checkout-customer">
        <?php if($checkoutHasProfile): ?>
            <div class="kn-checkout-summary">
                <div class="kn-checkout-summary-heading"><strong><?php echo e(__('Your details')); ?></strong><a href="#" class="kn-checkout-edit"><?php echo e(__('Edit')); ?></a></div>
                <div><?php echo e($user->first_name); ?> <?php echo e($user->last_name); ?></div>
                <div><?php echo e($user->email); ?></div>
                <div><?php echo e($user->phone); ?></div>
                <div><?php echo e(get_country_name($checkoutCountry)); ?></div>
            </div>
        <?php endif; ?>
        <div class="row kn-checkout-fields <?php if($checkoutHasProfile): ?> kn-checkout-fields-collapsed <?php endif; ?>">
            <?php if(is_enable_guest_checkout() && is_enable_registration()): ?>
                <div class="col-12"><div class="form-group"><label for="confirmRegister"><input type="checkbox" name="confirmRegister" id="confirmRegister" value="1"> <?php echo e(__('Create a new account?')); ?></label></div></div>
            <?php endif; ?>
            <?php if(is_enable_guest_checkout()): ?>
                <div class="col-12 d-none" id="confirmRegisterContent"><div class="row">
                    <div class="col-md-6"><div class="form-group"><label><?php echo e(__('Password')); ?> <span class="required">*</span></label><input type="password" class="form-control" name="password" autocomplete="off"></div></div>
                    <div class="col-md-6"><div class="form-group"><label><?php echo e(__('Password confirmation')); ?> <span class="required">*</span></label><input type="password" class="form-control" name="password_confirmation" autocomplete="off"></div></div>
                </div><hr></div>
            <?php endif; ?>
            <div class="col-md-6"><div class="form-group"><label><?php echo e(__('First Name')); ?> <span class="required">*</span></label><input type="text" class="form-control" value="<?php echo e(old('first_name',$user->first_name ?? '')); ?>" name="first_name"></div></div>
            <div class="col-md-6"><div class="form-group"><label><?php echo e(__('Last Name')); ?> <span class="required">*</span></label><input type="text" class="form-control" value="<?php echo e(old('last_name',$user->last_name ?? '')); ?>" name="last_name"></div></div>
            <div class="col-md-6"><div class="form-group"><label><?php echo e(__('Email')); ?> <span class="required">*</span></label><input type="email" class="form-control" value="<?php echo e(old('email',$user->email ?? '')); ?>" name="email"></div></div>
            <div class="col-md-6"><div class="form-group"><label><?php echo e(__('Phone')); ?> <span class="required">*</span></label><input type="text" class="form-control" value="<?php echo e(old('phone',$user->phone ?? '')); ?>" name="phone"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label><?php echo e(__('Address line 1')); ?></label><input type="text" class="form-control" value="<?php echo e(old('address_line_1',$user->address ?? '')); ?>" name="address_line_1"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label><?php echo e(__('Address line 2')); ?></label><input type="text" class="form-control" value="<?php echo e(old('address_line_2',$user->address2 ?? '')); ?>" name="address_line_2"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label><?php echo e(__('City')); ?></label><input type="text" class="form-control" value="<?php echo e(old('city',$user->city ?? '')); ?>" name="city"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label><?php echo e(__('State/Province/Region')); ?></label><input type="text" class="form-control" value="<?php echo e(old('state',$user->state ?? '')); ?>" name="state"></div></div>
            <div class="col-md-6 kn-checkout-address d-none"><div class="form-group"><label><?php echo e(__('ZIP code/Postal code')); ?></label><input type="text" class="form-control" value="<?php echo e(old('zip_code',$user->zip_code ?? '')); ?>" name="zip_code"></div></div>
            <div class="col-md-6"><div class="form-group"><label><?php echo e(__('Country')); ?> <span class="required">*</span></label><select name="country" class="form-control"><option value=""><?php echo e(__('-- Select --')); ?></option><?php $__currentLoopData = get_country_lists(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id=>$name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if($checkoutCountry == $id): ?> selected <?php endif; ?> value="<?php echo e($id); ?>"><?php echo e($name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div></div>
        </div>
        <div class="form-group kn-checkout-nif"><label for="booking-nif"><?php echo e(__('NIF (for invoice)')); ?> <small>(<?php echo e(__('optional')); ?>)</small></label><input id="booking-nif" type="text" name="nif" class="form-control" value="<?php echo e(old('nif',$user->nif ?? '')); ?>" minlength="9" maxlength="14" pattern="[A-Za-z0-9]{9,14}" autocomplete="off"><small><?php echo e(__('Enter 9 to 14 letters or numbers.')); ?></small></div>
        <details class="form-group kn-checkout-notes"><summary><?php echo e(__('Add a message for the host')); ?></summary><textarea name="customer_notes" cols="30" rows="3" class="form-control" placeholder="<?php echo e(__('Arrival time, special requests...')); ?>"><?php echo e(old('customer_notes')); ?></textarea></details>
        <script>document.addEventListener('click',function(e){var a=e.target.closest('.kn-checkout-edit');if(a){e.preventDefault();var box=a.closest('.kn-checkout-customer');box.querySelector('.kn-checkout-fields').classList.toggle('kn-checkout-fields-collapsed');}});</script>
    </div>

    <?php echo $__env->make('Booking::frontend/booking/checkout-passengers', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('Booking::frontend/booking/checkout-deposit', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make($service->checkout_form_payment_file ?? 'Booking::frontend/booking/checkout-payment', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php $term_conditions = setting_item('booking_term_conditions'); ?>
    <div class="form-group"><label class="term-conditions-checkbox"><input type="checkbox" name="term_conditions"> <?php echo e(__('I have read and accept the')); ?> <a target="_blank" href="<?php echo e(get_page_url($term_conditions)); ?>"><?php echo e(__('terms and conditions')); ?></a></label></div>
    <?php if(setting_item("booking_enable_recaptcha")): ?><div class="form-group"><?php echo e(recaptcha_field('booking')); ?></div><?php endif; ?>
    <div class="html_before_actions"></div>
    <p class="alert-text mt10" v-show="message.content" v-html="message.content" v-bind:class="{'danger':!message.type,'success':message.type}"></p>
    <div class="form-actions"><button class="btn btn-danger" @click="doCheckout"><?php echo e(__('Submit')); ?> <i class="fa fa-spin fa-spinner" v-show="onSubmit"></i></button></div>
</div>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Booking/Views/frontend/booking/checkout-form.blade.php ENDPATH**/ ?>