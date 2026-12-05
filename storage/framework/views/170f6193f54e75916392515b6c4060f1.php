<!--[if BLOCK]><![endif]--><?php $__currentLoopData = $attrsList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <!--[if BLOCK]><![endif]--><?php if(empty($item['hide_in_filter_search'])): ?>
        <?php
            if(!empty($usedAttrs) and !in_array($item->id,$usedAttrs)) continue;
            $translate = $item->translate();
        ?>
        <div class="b-mb-[15px] b-pb-[15px] b-border-b-[#dbdbdb] b-border-0 b-border-b b-border-solid last:b-border-b-0">
            <div class="b-text-[15px] b-mb-2.5"><strong><?php echo e($translate->name); ?></strong></div>
            <ul class="b-p-0 row b-list-none">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $item->terms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $translate = $term->translate(); ?>
                    <li class="filter-term-item col-xs-6 col-md-4">
                        <label class="b-mb-2">
                            <input
                                type="checkbox"
                                x-on:change="toggleAttr(<?php echo e($item->id); ?>,'<?php echo e($term->slug); ?>', $event.target.checked)"
                                x-bind:checked="attrs[<?php echo e($item->id); ?>]?.includes('<?php echo e($term->slug); ?>') ?? false"
                            > <?php echo e($translate->name); ?>

                        </label>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
            </ul>
        </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Layout/livewire/search-map/fields/attrs.blade.php ENDPATH**/ ?>