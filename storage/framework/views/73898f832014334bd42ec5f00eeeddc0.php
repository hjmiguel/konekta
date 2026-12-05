<?php $__env->startPush('css'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('module/flight/css/duffel.css?_ver='.config('app.asset_version'))); ?>">
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<main class="duffel-flights container py-5">
    <div class="duffel-test-banner" role="status"><?php echo e(__('Test mode: flights are not real')); ?></div>
    <section class="duffel-price-check">
        <h1><?php echo e(__('Simulate test payment')); ?></h1>
        <p><?php echo e(__('This button simulates the Multicaixa payment callback. No real payment or payment reference will be created.')); ?></p>
        <p><strong><?php echo e(__('Konekta booking number')); ?>:</strong> <?php echo e($booking->code); ?></p>
        <p><strong><?php echo e(__('Test amount')); ?>:</strong> Kz <?php echo e(number_format($booking->total, 0, ',', '.')); ?></p>
        <form method="post" action="<?php echo e(request()->fullUrl()); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="btn btn-primary duffel-search-button"><?php echo e(__('Simulate payment and issue test booking')); ?></button>
        </form>
    </section>
</main>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Flight/Views/frontend/duffel/payment-simulation.blade.php ENDPATH**/ ?>