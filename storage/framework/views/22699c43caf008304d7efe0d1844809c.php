<?php
    $translation = $row->translate();
?>
<div class="item-tour item-loop-wrap <?php echo e($wrap_class ?? ''); ?>" wire:loading.class="skeleton-loading">
    <div class="thumb-image">
        <!--[if BLOCK]><![endif]--><?php if($row->discount_percent): ?>
            <div class="sale_info"><?php echo e($row->discount_percent); ?> %</div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <a <?php if(!empty($blank)): ?> target="_blank" <?php endif; ?> href="<?php echo e($row->getDetailUrl($include_param ?? true)); ?>">
            <!--[if BLOCK]><![endif]--><?php if($row->image_url): ?>
                <!--[if BLOCK]><![endif]--><?php if(!empty($disable_lazyload)): ?>
                    <img src="<?php echo e($row->image_url); ?>" class="img-responsive" alt="<?php echo e($translation->title ?? ''); ?>">
                <?php else: ?>
                    <?php echo get_image_tag($row->image_id,'medium',['class'=>'img-responsive','alt'=>$translation->title]); ?>

                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </a>
        <div class="service-wishlist <?php echo e($row->isWishList()); ?>" data-id="<?php echo e($row->id); ?>" data-type="<?php echo e($row->type); ?>">
            <i class="fa fa-heart"></i>
        </div>
    </div>
    <div class="location">
        <!--[if BLOCK]><![endif]--><?php if(!empty($row->country)): ?>
            <i class="icofont-globe"></i>
            <?php echo e($row->country); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
    <div class="item-title">
        <a href="<?php echo e($row->getDetailUrl($include_param ?? true)); ?>">
            <?php echo e($translation->title); ?>

        </a>
    </div>
    <!--[if BLOCK]><![endif]--><?php if(setting_item('visa_enable_review')): ?>
    <?php
    $reviewData = $row->getScoreReview();
    $score_total = $reviewData['score_total'];
    ?>
    <div class="service-review visa-review-<?php echo e($score_total); ?>">
        <div class="list-star">
            <ul class="booking-item-rating-stars">
                <li><i class="fa fa-star-o"></i></li>
                <li><i class="fa fa-star-o"></i></li>
                <li><i class="fa fa-star-o"></i></li>
                <li><i class="fa fa-star-o"></i></li>
                <li><i class="fa fa-star-o"></i></li>
            </ul>
            <div class="booking-item-rating-stars-active" style="width: <?php echo e($score_total * 2 * 10 ?? 0); ?>%">
                <ul class="booking-item-rating-stars">
                    <li><i class="fa fa-star"></i></li>
                    <li><i class="fa fa-star"></i></li>
                    <li><i class="fa fa-star"></i></li>
                    <li><i class="fa fa-star"></i></li>
                    <li><i class="fa fa-star"></i></li>
                </ul>
            </div>
        </div>
        <span class="review">
            <!--[if BLOCK]><![endif]--><?php if($reviewData['total_review'] > 1): ?>
                <?php echo e(__(":number Reviews",["number"=>$reviewData['total_review'] ])); ?>

            <?php else: ?>
                <?php echo e(__(":number Review",["number"=>$reviewData['total_review'] ])); ?>

            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </span>
    </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    <div class="info">
        <div class="duration">
            <i class="icofont-wall-clock"></i>
            <?php echo e(__(":amount day(s)",["amount"=>$row->processing_days])); ?>

        </div>
        <div class="g-price">
            <div class="prefix">
                <i class="icofont-flash"></i>
                <span class="fr_text"><?php echo e(__("from")); ?></span>
            </div>
            <div class="price">
                <!--[if BLOCK]><![endif]--><?php if($row->original_price): ?>
                <span class="onsale"><?php echo e(format_money($row->original_price)); ?></span>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <span class="text-price"><?php echo e(format_money($row->price)); ?></span>
            </div>
        </div>
    </div>
</div>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Visa/Views/frontend/layouts/search/loop-grid.blade.php ENDPATH**/ ?>