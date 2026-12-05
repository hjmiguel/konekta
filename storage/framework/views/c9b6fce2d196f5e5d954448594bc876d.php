
    <div class="bc-featured-item <?php echo e($style ?? ''); ?>">
        <!--[if BLOCK]><![endif]--><?php if($list_item): ?>
        <div class="container">
            <div class="row">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $list_item; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $image_url = get_file_url($item['icon_image'], 'full') ?>
                    <div class="col-md-4">
                        <div class="featured-item">
                            <div class="image">
                                <!--[if BLOCK]><![endif]--><?php if(!empty($style) and $style == 'style2'): ?>
                                    <span class="number-circle"><?php echo e($k+1); ?></span>
                                <?php else: ?>
                                    <img src="<?php echo e($image_url); ?>" class="img-fluid" alt="<?php echo e($item['title'] ?? ''); ?>">
                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                            </div>
                            <div class="content">
                                <h3 class="title">
                                    <?php echo e($item['title'] ?? ''); ?>

                                </h3>
                                <div class="desc"><?php echo clean($item['sub_title']); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
            </div>
        </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>

<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/Base/Template/Views/frontend/blocks/list-featured-item/index.blade.php ENDPATH**/ ?>