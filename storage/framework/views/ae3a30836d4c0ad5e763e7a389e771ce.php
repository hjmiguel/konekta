<!--[if BLOCK]><![endif]--><?php if(!empty($field['attr']) and !empty($attr = \Modules\Core\Models\Attributes::find($field['attr']))): ?>
    <?php
        $attr_translate = $attr->translate();
        $query_attrs = request()->query('attrs',[]);
        if(!empty($query_attrs[$attr->id][0]))
            $selected = \Modules\Core\Models\Terms::where('slug',$query_attrs[$attr->id][0])->first();
        else $selected = false;
        $list_cat_json = [];
    ?>
    <!--[if BLOCK]><![endif]--><?php if($attr): ?>
        <div class="filter-item">
            <div class="form-group">
                <i class="field-icon <?php echo e($attr_icon ?? 'icofont-yacht'); ?>"></i>
                <div class="form-content" wire:ignore>
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $attr->terms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $translate = $term->translate();
                        $list_cat_json[] = [
                            'id' => $term->slug,
                            'title' => $translate->name,
                            'slug'=>$term->slug
                        ];
                        ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                    <div class="smart-search">
                        <input type="text" class="smart-select parent_text form-control" readonly placeholder="<?php echo e(__("All :name",['name'=>$attr_translate->name])); ?>" value="<?php echo e($selected ? $selected->name ?? '' :''); ?>" data-default="<?php echo e(json_encode($list_cat_json)); ?>">
                        <input type="hidden" class="child_id attr_id_hidden_input" data-attr-id="<?php echo e($attr->id); ?>" name="attrs[<?php echo e($attr->id); ?>][]" value="<?php echo e($query_attrs[$attr->id][0] ?? ''); ?>">
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Layout/livewire/search-map/fields/attr.blade.php ENDPATH**/ ?>