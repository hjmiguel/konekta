<?php
    $event_map_search_fields = setting_item_array('event_map_search_fields');
    $usedAttrs = [];
    foreach ($event_map_search_fields as $field){
        if($field['field'] == 'attr' and !empty($field['attr']))
        {
            $usedAttrs[] = $field['attr'];
        }
    }
    $selected = (array) request()->query('terms');
?>
<div id="advance_filters" class="d-none">
    <div class="ad-filter-b">
        <?php echo $__env->make('Layout::global.search.filters-map.attrs', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
    <div class="ad-filter-f text-right">
        <a href="#" onclick="return false" class="btn btn-primary btn-apply-advances"><?php echo e(__("Apply Filters")); ?></a>
    </div>
</div>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Event/Views/frontend/layouts/search-map/advance-filter.blade.php ENDPATH**/ ?>