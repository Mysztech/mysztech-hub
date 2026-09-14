<section class="bg-white dark:bg-gradient-to-r dark:from-blue-600 dark:to-blue-700 py-20 lg:py-32">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-gray-900 dark:text-white">
        <h2 class="text-4xl lg:text-5xl font-bold mb-6">Ready to Transform Your Business?</h2>
        <p class="text-xl text-gray-600 dark:text-blue-100 mb-10">Join thousands of businesses using MTS POS to streamline operations and increase sales.</p>
        
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->check()): ?>
                <a href="<?php echo e(url('/dashboard')); ?>" class="px-10 py-4 bg-blue-600 dark:bg-white text-white dark:text-blue-600 rounded-lg font-semibold hover:bg-blue-700 dark:hover:bg-blue-50 transition">
                    Go to Dashboard
                </a>
            <?php else: ?>
                <a href="#contact" class="px-10 py-4 bg-blue-600 dark:bg-white text-white dark:text-blue-600 rounded-lg font-semibold hover:bg-blue-700 dark:hover:bg-blue-50 transition">
                    Contact Us
                </a>
                <a href="<?php echo e(route('filament.customer.auth.login')); ?>" class="px-10 py-4 border-2 border-gray-400 dark:border-white text-gray-900 dark:text-white rounded-lg font-semibold hover:bg-gray-100 dark:hover:bg-blue-700 transition">
                    Already have an account?
                </a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
        
        <p class="text-gray-600 dark:text-blue-100 text-sm mt-6">No credit card required. Setup takes less than 5 minutes.</p>
    </div>
</section>
<?php /**PATH D:\Projects\MHub\mts-pos-system-v2\resources\views/landing/sections/cta.blade.php ENDPATH**/ ?>