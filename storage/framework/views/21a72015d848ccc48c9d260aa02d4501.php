<section id="home" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-32">
    <div class="grid lg:grid-cols-2 gap-12 items-center">
        <div class="space-y-8">
            <div class="space-y-4">
                <h1 class="text-5xl lg:text-6xl font-bold leading-tight">
                    Powerful POS System for
                    <span class="bg-gradient-to-r from-blue-600 to-blue-700 bg-clip-text text-transparent">Your Business</span>
                </h1>
                <p class="text-xl text-gray-600 dark:text-gray-400">
                    Streamline your sales, manage inventory, and grow your business with our comprehensive Point of Sale solution designed for modern retailers.
                </p>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-4">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->guard()->check()): ?>
                    <a href="<?php echo e(url('/dashboard')); ?>" class="px-8 py-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold text-center transition transform hover:scale-105">
                        Go to Dashboard
                    </a>
                <?php else: ?>
                    <a href="#contact" class="px-8 py-4 bg-blue-600 hover:bg-blue-700 !text-white rounded-lg font-semibold text-center transition transform hover:scale-105">
                        Contact Us
                    </a>
                    <a href="<?php echo e(route('filament.customer.auth.login')); ?>" class="px-8 py-4 border-2 border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900 rounded-lg font-semibold text-center transition">
                        Sign In
                    </a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
            
            <div class="flex gap-6 text-sm text-gray-600 dark:text-gray-400">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span>No credit card required</span>
                </div>
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Setup in minutes</span>
                </div>
            </div>
        </div>
        
        <div class="relative">
            <div class="absolute inset-0 bg-gradient-to-r from-blue-600 to-blue-700 rounded-2xl opacity-10 blur-2xl"></div>
            <div class="relative bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl p-8 text-white shadow-2xl">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold">Today's Sales</h3>
                        <span class="text-2xl font-bold text-green-400">+12.5%</span>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-gray-700 rounded-lg p-4">
                            <p class="text-sm text-gray-400">Total Revenue</p>
                            <p class="text-2xl font-bold">RM 12,450</p>
                        </div>
                        <div class="bg-gray-700 rounded-lg p-4">
                            <p class="text-sm text-gray-400">Transactions</p>
                            <p class="text-2xl font-bold">324</p>
                        </div>
                        <div class="bg-gray-700 rounded-lg p-4">
                            <p class="text-sm text-gray-400">Customers</p>
                            <p class="text-2xl font-bold">156</p>
                        </div>
                        <div class="bg-gray-700 rounded-lg p-4">
                            <p class="text-sm text-gray-400">Items Sold</p>
                            <p class="text-2xl font-bold">892</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php /**PATH D:\Projects\MHub\mts-pos-system-v2\resources\views/landing/sections/hero.blade.php ENDPATH**/ ?>