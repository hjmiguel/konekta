<div class="row">
    <div class="col-lg-3 col-md-12">
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('visa::filter',['lazy' => true]);

$__html = app('livewire')->mount($__name, $__params, 'lw-525251986-0', $__slots ?? [], get_defined_vars());

echo $__html;

unset($__html);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
    </div>
    <div class="col-lg-9 col-md-12">
        <div class="bc-list-item">
            <div class="topbar-search">
                <h2 class="text result-count">
                    <!--[if BLOCK]><![endif]--><?php if($rows->total() > 1): ?>
                        <?php echo e(__(":count visas found",['count'=>$rows->total()])); ?>

                    <?php else: ?>
                        <?php echo e(__(":count visa found",['count'=>$rows->total()])); ?>

                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </h2>
                <div class="control bc-form-order">
                    <?php echo $__env->make('Layout::global.search.orderby',['routeName'=>'visa.search','hideMap'=>true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>
            <div class="ajax-search-result">
                <div class="list-item">
                    <div class="row">
                        <?php if($rows->total() > 0): ?>
                            <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="col-lg-4 col-md-6">
                                    <?php echo $__env->make('Visa::frontend.layouts.search.loop-grid', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                        <?php else: ?>
                            <div class="col-lg-12">
                                <?php echo e(__("Visa not found")); ?>

                            </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>
                <div class="bc-pagination">
                    <?php echo e($rows->appends(request()->except(['_ajax']))->links()); ?>

                    <?php if($rows->total() > 0): ?>
                        <span class="count-string"><?php echo e(__("Showing :from - :to of :total visas",["from"=>$rows->firstItem(),"to"=>$rows->lastItem(),"total"=>$rows->total()])); ?></span>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Visa/Views/frontend/layouts/search/list-item.blade.php ENDPATH**/ ?>