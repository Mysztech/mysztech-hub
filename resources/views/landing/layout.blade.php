<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="app-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - MTS POS System</title>
    <meta name="description" content="@yield('description', 'Modern Point of Sale system with inventory management, multi-outlet support, and comprehensive reporting.')">
    
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    
    <!-- Initialize theme before rendering to prevent flash -->
    <script>
        const savedTheme = localStorage.getItem('theme');
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            @import url('https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700');
            * { margin: 0; padding: 0; box-sizing: border-box; }
            html { scroll-behavior: smooth; }
            body { font-family: 'Instrument Sans', sans-serif; line-height: 1.6; color: #1b1b18; }
        </style>
    @endif
    
    @livewireStyles
</head>
<body class="bg-white dark:bg-[#0a0a0a] text-gray-900 dark:text-gray-50">
    @include('landing.sections.header')
    
    <main>
        @yield('content')
    </main>
    
    @include('landing.sections.footer')

<script>
    function toggleTheme() {
        const html = document.documentElement;
        
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const navLinks = document.querySelectorAll('a[href*="#"]');
        
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                
                if (href === '#') return;
                
                // Extract the hash part from both formats (#section or /#section)
                const hashPart = href.includes('/#') ? href.split('/#')[1] : href.replace('#', '');
                const target = document.getElementById(hashPart);
                
                if (target) {
                    e.preventDefault();
                    
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    
                    window.history.pushState(null, null, `#${hashPart}`);
                }
            });
        });

        function updateActiveLink() {
            const sections = document.querySelectorAll('[id]');
            const navLinks = document.querySelectorAll('a[href*="#"]');
            
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                if (scrollY >= sectionTop - 200) {
                    current = section.getAttribute('id');
                }
            });
            
            navLinks.forEach(link => {
                link.classList.remove('text-gray-900', 'dark:text-white', 'font-semibold');
                link.classList.add('text-gray-600', 'dark:text-gray-400');
                
                const href = link.getAttribute('href');
                if (href === `#${current}` || href === `/#${current}`) {
                    link.classList.remove('text-gray-600', 'dark:text-gray-400');
                    link.classList.add('text-gray-900', 'dark:text-white', 'font-semibold');
                }
            });
        }
        
        window.addEventListener('scroll', updateActiveLink);
        updateActiveLink();
    });
</script>

    @livewireScripts
</body>
</html>
