<div class="bc-more-book-mobile">
    <div class="container">
        <div class="left">
            <div class="g-price">
                <div class="prefix">
                    <span class="fr_text"><?php echo e(__("from")); ?></span>
                </div>
                <div class="price ml-1">
                    <?php if($row->isQuoteOnly()): ?>
                        <strong><?php echo e(__('On request')); ?></strong>
                    <?php else: ?>
                        <?php if($row->price_per_hour > 0): ?><div><strong><?php echo e(format_money($row->price_per_hour)); ?></strong><small><?php echo e(__("/per hour")); ?></small></div><?php endif; ?>
                        <?php if($row->price_per_day > 0): ?><div><strong><?php echo e(format_money($row->price_per_day)); ?></strong><small><?php echo e(__("/per day")); ?></small></div><?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="right">
            <?php if(!$row->isQuoteOnly() && $row->getBookingEnquiryType() === "book"): ?>
                <a class="btn btn-primary bc-button-book-mobile"><?php echo e(__("Book Now")); ?></a>
            <?php else: ?>
                <a class="btn btn-primary" data-toggle="modal" data-target="#enquiry_form_modal"><?php echo e($row->isQuoteOnly() ? __('Request a quote') : __('Contact Now')); ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Boat/Views/frontend/layouts/details/form-book-mobile.blade.php ENDPATH**/ ?>