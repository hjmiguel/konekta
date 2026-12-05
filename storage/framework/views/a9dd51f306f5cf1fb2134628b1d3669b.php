<?php if($row->banner_image_id): ?>
    <div class="bc_banner"
        style="background-image: linear-gradient(0deg,rgba(0, 0, 0, 0),rgba(0, 0, 0, 0.2)),url('<?php echo e($row->getBannerImageUrlAttribute('full')); ?>') !important">
    </div>
<?php endif; ?>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Location/Views/frontend/layouts/details/location-banner.blade.php ENDPATH**/ ?>