<div class="g-header">
    <div class="left">
        <h1><?php echo e($translation->title); ?></h1>
    </div>
    <div class="right">
        <!--[if BLOCK]><![endif]--><?php if(setting_item('visa_enable_review') and $review_score): ?>
            <div class="review-score">
                <div class="head">
                    <div class="left">
                        <span class="head-rating"><?php echo e($review_score['score_text']); ?></span>
                        <span class="text-rating"><?php echo e(__("from :number reviews",['number'=>$review_score['total_review']])); ?></span>
                    </div>
                    <div class="score">
                        <?php echo e($review_score['score_total']); ?><span>/5</span>
                    </div>
                </div>
                <div class="foot">
                    <?php echo e(__(":number% of guests recommend",['number'=>$row->recommend_percent])); ?>

                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
</div>
<!--[if BLOCK]><![endif]--><?php if(!empty($row->visaType) or !empty($row->to_country) or !empty($row->processing_days)): ?>
    <div class="g-tour-feature">
    <div class="row">
        <!--[if BLOCK]><![endif]--><?php if($row->to_country): ?>
            <div class="col-xs-6 col-lg-3 col-md-6">
                <div class="item">
                    <div class="icon">
                        <i class="icofont-globe"></i>
                    </div>
                    <div class="info">
                        <h4 class="name"><?php echo e(__("Country")); ?></h4>
                        <p class="value">
                            <?php echo e($row->country ?? ''); ?>

                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <?php if(!empty($row->visaType)): ?>
            <div class="col-xs-6 col-lg-3 col-md-6">
                <div class="item">
                    <div class="icon">
                        <i class="icofont-beach"></i>
                    </div>
                    <div class="info">
                        <h4 class="name"><?php echo e(__("Visa Type")); ?></h4>
                        <p class="value">
                            <?php echo e($row->visaType->name ?? ''); ?>

                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if(!empty($row->code)): ?>
            <div class="col-xs-6 col-lg-3 col-md-6">
                <div class="item">
                    <div class="icon">
                        <i class="icofont-code"></i>
                    </div>
                    <div class="info">
                        <h4 class="name"><?php echo e(__("Code")); ?></h4>
                        <p class="value">
                            <?php echo e($row->code ?? ''); ?>

                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($row->processing_days): ?>
            <div class="col-xs-6 col-lg-3 col-md-6">
                <div class="item">
                    <div class="icon">
                        <i class="icofont-wall-clock"></i>
                    </div>
                    <div class="info">
                        <h4 class="name"><?php echo e(__("Processing Time")); ?></h4>
                        <p class="value">
                            <?php echo e(__(":amount day(s)",["amount"=>$row->processing_days])); ?>

                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($row->max_stay_days): ?>
            <div class="col-xs-6 col-lg-3 col-md-6">
                <div class="item">
                    <div class="icon">
                        <i class="icofont-wall-clock"></i>
                    </div>
                    <div class="info">
                        <h4 class="name"><?php echo e(__("Max Stay Days")); ?></h4>
                        <p class="value">
                            <?php echo e(__(':amount day(s)', ['amount' => $row->max_stay_days])); ?>

                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($row->multiple_entry): ?>
            <div class="col-xs-6 col-lg-3 col-md-6">
                <div class="item">
                    <div class="icon">
                        <i class="icofont-wall-clock"></i>
                    </div>
                    <div class="info">
                        <h4 class="name"><?php echo e(__("Multiple Entry")); ?></h4>
                        <p class="value">
                            <?php echo e($row->multiple_entry); ?>

                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
</div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<!--[if BLOCK]><![endif]--><?php if($translation->content): ?>
    <div class="g-overview">
        <h3><?php echo e(__("Overview")); ?></h3>
        <div class="description">
            <?php echo $translation->content ?>
        </div>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/themes/BC/Visa/Views/frontend/layouts/details/visa-detail.blade.php ENDPATH**/ ?>