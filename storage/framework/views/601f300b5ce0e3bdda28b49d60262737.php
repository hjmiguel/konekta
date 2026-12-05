
<?php $__env->startPush('css'); ?>
    <link href="<?php echo e(asset('themes/bc/dist/frontend/module/event/css/event.css?_ver=' . config('app.asset_version'))); ?>" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('libs/ion_rangeslider/css/ion.rangeSlider.min.css')); ?>" />
    <style type="text/css">
        .bc_topbar,
        .bc_footer {
            display: none
        }
    </style>
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
    <div class="bc_search_tour bc_search_event">
        <h1 class="d-none">
            <?php echo e(setting_item_with_lang('event_page_search_title')); ?>

        </h1>
        <div class="bc_form_search_map">
            <?php echo $__env->make('Event::frontend.layouts.search-map.form-search-map', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
        <div class="bc_search_map <?php echo e(setting_item_with_lang('event_layout_map_option', false, 'map_left')); ?>"">
            <div class="results_map">
                <div class="map-loading d-none">
                    <div class="st-loader"></div>
                </div>
                <div id="bc_results_map" class="results_map_inner"></div>
            </div>
            <div class="results_item">
                <?php echo $__env->make('Event::frontend.layouts.search-map.advance-filter', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <div class="listing_items ajax-search-result">
                    <?php echo $__env->make('Event::frontend.ajax.search-result-map', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('js'); ?>
    <?php echo App\Helpers\MapEngine::scripts(); ?>

    <script>
        var bc_map_data = {
            markers: <?php echo json_encode($markers); ?>,
            map_lat_default: <?php echo e(setting_item('event_map_lat_default', '0')); ?>,
            map_lng_default: <?php echo e(setting_item('event_map_lng_default', '0')); ?>,
            map_zoom_default: <?php echo e(setting_item('event_map_zoom_default', '06')); ?>,
        };
    </script>
    <script type="text/javascript" src="<?php echo e(asset('libs/ion_rangeslider/js/ion.rangeSlider.min.js')); ?>"></script>
    <script type="text/javascript" src="<?php echo e(asset('js/filter-map.js?_ver=' . config('app.asset_version'))); ?>"></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', ['container_class' => 'container-fluid', 'header_right_menu' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Event/Views/frontend/search-map.blade.php ENDPATH**/ ?>