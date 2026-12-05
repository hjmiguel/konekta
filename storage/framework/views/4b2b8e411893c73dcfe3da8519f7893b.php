<?php if(count($tour_related) > 0): ?>
    <div class="bc-list-tour-related">
        <h2><?php echo e(__("You might also like")); ?></h2>
        <div class="row">
            <?php $__currentLoopData = $tour_related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-md-3">
                    <?php echo $__env->make('Tour::frontend.layouts.search.loop-grid',['row'=>$item,'include_param'=>0], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
<?php endif; ?><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Tour/Views/frontend/layouts/details/tour-related.blade.php ENDPATH**/ ?>