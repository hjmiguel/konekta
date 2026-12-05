<!doctype html>
<html lang="<?php echo e(app()->getLocale()); ?>"><body style="font-family:Arial,sans-serif;color:#222;line-height:1.55">
<div style="max-width:680px;margin:0 auto;padding:24px">
    <h1 style="color:#e21c5b"><?php echo e(__('Flight booking confirmed')); ?></h1>
    <p><?php echo e(__('Hello :name, your flight booking has been issued.', ['name'=>$booking->first_name])); ?></p>
    <p><strong><?php echo e(__('Airline booking reference')); ?>:</strong> <?php echo e($flightOrder->booking_reference ?: __('Pending')); ?><br>
       <strong><?php echo e(__('Konekta booking number')); ?>:</strong> <?php echo e($booking->code); ?></p>
    <h2><?php echo e(__('Itinerary')); ?></h2>
    <?php $__currentLoopData = ($flightOrder->order_snapshot['slices'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $__currentLoopData = ($slice['segments'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $segment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <p style="border-left:3px solid #e21c5b;padding-left:12px">
                <strong><?php echo e($segment['origin']['iata_code'] ?? ''); ?> → <?php echo e($segment['destination']['iata_code'] ?? ''); ?></strong><br>
                <?php echo e($segment['departing_at'] ?? ''); ?> – <?php echo e($segment['arriving_at'] ?? ''); ?><br>
                <?php echo e(__('Operated by')); ?> <?php echo e($segment['operating_carrier']['name'] ?? $segment['marketing_carrier']['name'] ?? ''); ?>

            </p>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <p><?php echo e(__('Total paid')); ?>: Kz <?php echo e(number_format($booking->total,0,',','.')); ?></p>
    <p><?php echo e(__('This email is your booking confirmation. Keep your airline reference available for check-in.')); ?></p>
    <p><?php echo e(__('Equipa Mbanji')); ?></p>
</div>
</body></html>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/modules/Flight/Views/emails/duffel_booking.blade.php ENDPATH**/ ?>