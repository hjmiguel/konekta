<div class="bc-list-item <?php if(!$rows->count()): ?> not-found <?php endif; ?>">
    <!--[if BLOCK]><![endif]--><?php if($rows->count()): ?>
        <div class="text-paginate">
            <h2 class="text">
                <!--[if BLOCK]><![endif]--><?php if($rows->total() > 1): ?>
                    <?php echo e(__(":count cars found",['count'=>$rows->total()])); ?>

                <?php else: ?>
                    <?php echo e(__(":count car found",['count'=>$rows->total()])); ?>

                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            </h2>
            <span class="count-string"><?php echo e(__("Showing :from - :to of :total Cars",["from"=>$rows->firstItem(),"to"=>$rows->lastItem(),"total"=>$rows->total()])); ?></span>
        </div>
        <div class="list-item">
            <div class="row">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="col-lg-4 col-md-6">
                        <?php echo $__env->make('Car::frontend.layouts.search.loop-grid', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
            </div>
        </div>
        <div class="bc-pagination">
            <?php echo e($rows->appends(request()->except(['_ajax']))->links()); ?>

        </div>
    <?php else: ?>
        <div class="not-found-box">
            <h3 class="n-title"><?php echo e(__("We couldn't find any cars.")); ?></h3>
            <p class="p-desc"><?php echo e(__("Try changing your filter criteria")); ?></p>
            
        </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
</div>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Car/Views/frontend/ajax/search-result-map.blade.php ENDPATH**/ ?>