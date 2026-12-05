<div class="bc_search_tour bc_search_boat">
    <h1 class="d-none">
        <?php echo e(setting_item_with_lang('boat_page_search_title')); ?>

    </h1>
    <div class="bc_form_search_map b-relative">
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('boat::filter-for-map');

$__html = app('livewire')->mount($__name, $__params, 'lw-168654302-0', $__slots ?? [], get_defined_vars());

echo $__html;

unset($__html);
unset($__name);
unset($__params);
unset($__split);
if (isset($__slots)) unset($__slots);
?>
    </div>
    <div class="bc_search_map <?php echo e(setting_item_with_lang('boat_layout_map_option', false, 'map_left')); ?>">
        <div class="results_map">
            <div class="map-loading d-none">
                <div class="st-loader"></div>
            </div>
            <div x-data="BCSearchMap" id="bc_results_map" wire:ignore class="results_map_inner"></div>
        </div>
        <div class="results_item">
            <div class="listing_items ajax-search-result">
                <?php echo $__env->make('Boat::frontend.ajax.search-result-map', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>
    </div>
</div>

    <?php
        $__assetKey = '168654302-0';

        ob_start();
    ?>
    <link href="<?php echo e(asset('themes/bc/dist/frontend/module/boat/css/boat.css?_ver=' . config('app.asset_version'))); ?>" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('libs/ion_rangeslider/css/ion.rangeSlider.min.css')); ?>" />
    
    <style type="text/css">
        .bc_topbar,
        .bc_footer {
            display: none
        }
    </style>
    <?php
        $__output = ob_get_clean();

        // If the asset has already been loaded anywhere during this request, skip it...
        if (in_array($__assetKey, \Livewire\Features\SupportScriptsAndAssets\SupportScriptsAndAssets::$alreadyRunAssetKeys)) {
            // Skip it...
        } else {
            \Livewire\Features\SupportScriptsAndAssets\SupportScriptsAndAssets::$alreadyRunAssetKeys[] = $__assetKey;

            // Check if we're in a Livewire component or not and store the asset accordingly...
            if (isset($this)) {
                \Livewire\store($this)->push('assets', $__output, $__assetKey);
            } else {
                \Livewire\Features\SupportScriptsAndAssets\SupportScriptsAndAssets::$nonLivewireAssets[$__assetKey] = $__output;
            }
        }
    ?>

<?php $__env->startPush('js'); ?>
    <?php echo App\Helpers\MapEngine::scripts(); ?>

    <script type="text/javascript" src="<?php echo e(asset('libs/ion_rangeslider/js/ion.rangeSlider.min.js')); ?>"></script>
<?php $__env->stopPush(); ?>

    <?php
        $__scriptKey = '168654302-1';
        ob_start();
    ?>
    <script>
        const bc_map_data = {
            map_lat_default: <?php echo e(setting_item('boat_map_lat_default', '0')); ?>,
            map_lng_default: <?php echo e(setting_item('boat_map_lng_default', '0')); ?>,
            map_zoom_default: <?php echo e(setting_item('boat_map_zoom_default', '6')); ?>,
        };
        
        Alpine.data('BCSearchMap', () => ({
            markers: <?php echo json_encode($markers); ?>,
            listeners: [],
            init(){
                window.BCMapInstance = new BCMapEngine('bc_results_map',{
                    fitBounds:bookingCore.map_options.map_fit_bounds,
                    center:[bc_map_data.map_lat_default, bc_map_data.map_lng_default ],
                    zoom:bc_map_data.map_zoom_default,
                    disableScripts:true,
                    markerClustering:bookingCore.map_options.map_clustering,
                    ready: (engineMap) => {
                        if(this.markers){
                            engineMap.addMarkers2(this.markers);
                        }
                    }
                });
                
                this.listeners.push(
                    Livewire.on('update-markers', ({markers}) => {
                        this.updateMarkers(markers);
                    })
                );
            },
            updateMarkers(markers){
                window.BCMapInstance.clearMarkers();
                if(markers && markers.length > 0){
                    window.BCMapInstance.addMarkers2(markers);
                }
            },
            destroy() {
                this.listeners.forEach((listener) => {
                    listener();
                });
            }
        }))
    </script>
    <?php
        $__output = ob_get_clean();

        \Livewire\store($this)->push('scripts', $__output, $__scriptKey)
    ?><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Boat/Views/frontend/search-map.blade.php ENDPATH**/ ?>