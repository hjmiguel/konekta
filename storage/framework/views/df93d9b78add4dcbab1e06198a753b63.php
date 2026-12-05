
<?php $__env->startSection('title',__('Page not found')); ?>
<?php $__env->startSection('message',$exception->getMessage()??__("Sorry, we couldn't find the page you're looking for.")); ?>
<?php $__env->startSection('code',404); ?>

<?php echo $__env->make('errors.illustrated-layout',['title'=>__('Page not found')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u589337713/domains/konekta.ao/bc-cms/resources/views/errors/404.blade.php ENDPATH**/ ?>