<header class="sticky top-0 z-50 bg-white dark:bg-[#0a0a0a] border-b border-gray-200 dark:border-gray-800">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between">
        <a href="/" class="flex items-center">
            <img src="{{ asset('images/logo_horizontal.png') }}" alt="MTS POS" class="h-10">
        </a>
        
        <div class="hidden md:flex items-center gap-8">
            <a href="#home" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition">Home</a>
            <a href="#features" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition">Features</a>
            <a href="#how-it-works" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition">How It Works</a>
            <a href="#faq" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition">FAQ</a>
            <a href="#contact" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition">Contact Us</a>
        </div>
        
        <div class="flex items-center gap-4">
            {{-- <!-- Theme Toggle -->
            <button onclick="toggleTheme()" class="p-2 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition" aria-label="Toggle theme">
                <svg id="sun-icon" class="w-5 h-5 hidden dark:block" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.536l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.707.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.464 5.05l-.707-.707a1 1 0 00-1.414 1.414l.707.707zm5.657-9.193a1 1 0 00-1.414 0l-.707.707A1 1 0 005.05 6.464l.707-.707a1 1 0 011.414 0zM5 12a1 1 0 100-2H4a1 1 0 100 2h1z" clip-rule="evenodd"></path>
                </svg>
                <svg id="moon-icon" class="w-5 h-5 block dark:hidden" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                </svg>
            </button> --}}
            
            @auth
                <a href="{{ url('/dashboard') }}" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition">
                    Dashboard
                </a>
            @else
                <a href="{{ route('filament.customer.auth.login') }}" class="px-6 py-2 border border-gray-300 dark:border-gray-700 text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-900 rounded-lg font-medium transition">
                    Sign In
                </a>
                @if (Route::has('filament.customer.auth.register'))
                    <a href="{{ route('filament.customer.auth.register') }}" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition hidden sm:inline-block">
                        Get Started
                    </a>
                @endif
            @endauth
        </div>
    </nav>
</header>
