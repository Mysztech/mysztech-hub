<?php $__env->startSection('title', __('Forbidden')); ?>
<?php $__env->startSection('code', '403'); ?>
<?php $__env->startSection('message', __($exception->getMessage() ?: 'Forbidden')); ?>

<?php $__env->startSection('actions'); ?>
    <a href="/">
        <button
            class="mt-6 border border-2 border-[#024a59] rounded-sm px-6 py-2 font-bold text-[#024a59] text-lg hover:bg-[#024a59] hover:text-white">Home</button>
    </a>
    <form method="POST" action="<?php echo e(route('filament.customer.auth.logout')); ?>" class="inline">
        <?php echo csrf_field(); ?>
        <button type="submit"
            class="mt-6 ml-2 border border-2 border-red-600 rounded-sm px-6 py-2 font-bold text-red-600 text-lg hover:bg-red-600 hover:text-white">Logout</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('errors::minimal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projects\MHub\mts-pos-system-v2\resources\views/errors/403.blade.php ENDPATH**/ ?>