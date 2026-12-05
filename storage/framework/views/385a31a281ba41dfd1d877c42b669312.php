<div class="b-footer" style="margin-top:0px">
    <div class="b-container">
        <?php $email_footer = setting_item_with_lang('email_footer'); ?>
        <?php if($email_footer): ?>
            <?php echo $email_footer; ?>

        <?php else: ?>
            <p style="text-align:center"><?php echo e(__('Konekta · BTouch, Luanda')); ?></p>
        <?php endif; ?>
    </div>
</div><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/modules/Email/Views/parts/footer.blade.php ENDPATH**/ ?>