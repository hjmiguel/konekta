<div class="" style="">
    <div class="b-container">
        <div class="b-header">
            <?php
                $email_header = setting_item_with_lang('email_header');
                $email_logo = get_file_url(setting_item('logo_id'));
                if ($email_logo && !preg_match('#^https?://#i', $email_logo)) $email_logo = url($email_logo);
            ?>
            <?php if($email_header): ?>
                <?php echo $email_header; ?>

            <?php elseif($email_logo): ?>
                <a href="<?php echo e(url('/')); ?>" style="display:inline-block;background:#fff;border-radius:8px;padding:7px 12px;line-height:0">
                    <img src="<?php echo e($email_logo); ?>" alt="Konekta" style="max-height:48px;width:auto;max-width:220px">
                </a>
            <?php else: ?>
                <h1 class="site-title">Konekta</h1>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/modules/Email/Views/parts/header.blade.php ENDPATH**/ ?>