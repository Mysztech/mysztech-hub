@extends('landing.layout')

@section('title', 'Privacy Policy')

@section('description', 'Learn about how MTS POS protects your data and privacy.')

@section('content')
    <div class="bg-gradient-to-br from-slate-50 via-white to-slate-50 dark:from-slate-950 dark:via-black dark:to-slate-950 min-h-screen">
        <!-- Hero Section -->
        <div class="relative bg-white dark:bg-black border-b border-slate-200 dark:border-slate-800">
            <div class="absolute inset-0 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-950/20 dark:to-indigo-950/20"></div>
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24">
                <div class="text-center max-w-3xl mx-auto">
                    <div class="inline-flex items-center px-3 py-1 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 text-sm font-medium mb-6">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        Your Privacy Matters
                    </div>
                    <h1 class="text-4xl md:text-6xl font-bold text-slate-900 dark:text-white mb-6">
                        Privacy Policy
                    </h1>
                    <p class="text-xl text-slate-600 dark:text-slate-300 mb-8">
                        We're committed to protecting your privacy and ensuring transparent data practices
                    </p>
                    <div class="flex items-center justify-center gap-4 text-sm text-slate-500 dark:text-slate-400">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                            </svg>
                            Last updated: {{ now()->format('F j, Y') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-12">
                <!-- Table of Contents Sidebar -->
                <div class="lg:col-span-1">
                    <div class="sticky top-8">
                        <div class="bg-white dark:bg-slate-900/50 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-6 backdrop-blur-sm">
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-4">Quick Navigation</h3>
                            <nav class="space-y-2">
                                @php
                                    $sections = [
                                        'introduction' => 'Introduction',
                                        'information-collection' => 'Information We Collect',
                                        'data-usage' => 'How We Use Data',
                                        // 'data-sharing' => 'Data Sharing',
                                        'security' => 'Data Security',
                                        // 'retention' => 'Data Retention',
                                        'your-rights' => 'Your Rights',
                                        // 'cookies' => 'Cookies & Tracking',
                                        // 'contact' => 'Contact Us'
                                    ];
                                @endphp
                                @foreach($sections as $id => $title)
                                    <a href="#{{ $id }}" class="block px-3 py-2 text-sm text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-lg transition-colors">
                                        {{ $title }}
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    </div>
                </div>

                <!-- Content Area -->
                <div class="lg:col-span-3">
                    <div class="bg-white dark:bg-slate-900/50 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-8 md:p-12 backdrop-blur-sm">
                        <!-- Introduction -->
                        <section id="introduction" class="mb-12">
                            <div class="flex items-center mb-6">
                                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Introduction</h2>
                            </div>
                            <div class="prose prose-slate dark:prose-invert max-w-none">
                                <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                                    MTS POS ("we," "us," "our," or "Company") is committed to protecting your privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website and use our Point of Sale (POS) system.
                                </p>
                                <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                                    Please read this Privacy Policy carefully. If you do not agree with our policies and practices, please do not use our services.
                                </p>
                            </div>
                        </section>

                        <!-- Information Collection -->
                        <section id="information-collection" class="mb-12">
                            <div class="flex items-center mb-6">
                                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Information We Collect</h2>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                                <div class="bg-slate-50 dark:bg-slate-800/30 rounded-xl p-6">
                                    <h4 class="font-semibold text-slate-900 dark:text-white mb-3">Direct Information</h4>
                                    <ul class="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                                        <li>• Account details</li>
                                        <li>• Payment information</li>
                                        <li>• Transaction data</li>
                                        <li>• Communication records</li>
                                    </ul>
                                </div>
                                <div class="bg-slate-50 dark:bg-slate-800/30 rounded-xl p-6">
                                    <h4 class="font-semibold text-slate-900 dark:text-white mb-3">Automatic Collection</h4>
                                    <ul class="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                                        <li>• Device information</li>
                                        <li>• Usage data</li>
                                        <li>• Cookies & tracking</li>
                                        <li>• Location data</li>
                                    </ul>
                                </div>
                                <div class="bg-slate-50 dark:bg-slate-800/30 rounded-xl p-6">
                                    <h4 class="font-semibold text-slate-900 dark:text-white mb-3">Third-Party Data</h4>
                                    <ul class="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                                        <li>• Payment processors</li>
                                        <li>• Analytics providers</li>
                                        <li>• Marketing services</li>
                                        <li>• Integration partners</li>
                                    </ul>
                                </div>
                            </div>
                        </section>

                        <!-- Data Usage -->
                        <section id="data-usage" class="mb-12">
                            <div class="flex items-center mb-6">
                                <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-xl flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                    </svg>
                                </div>
                                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">How We Use Your Data</h2>
                            </div>
                            
                            <div class="prose prose-slate dark:prose-invert max-w-none">
                                <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-6">
                                    We use your information to provide, maintain, and improve our services:
                                </p>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @foreach([
                                        'Service Delivery' => 'Providing and maintaining our POS system',
                                        'Account Management' => 'Creating and managing your account',
                                        'Transaction Processing' => 'Processing payments securely',
                                        'Communication' => 'Sending updates and support',
                                        'Analytics' => 'Understanding usage patterns',
                                        'Security' => 'Protecting against threats'
                                    ] as $purpose => $description)
                                        <div class="flex items-start space-x-3 p-4 bg-slate-50 dark:bg-slate-800/30 rounded-lg">
                                            <div class="w-2 h-2 bg-blue-500 rounded-full mt-2 shrink-0"></div>
                                            <div>
                                                <h5 class="font-medium text-slate-900 dark:text-white">{{ $purpose }}</h5>
                                                <p class="text-sm text-slate-600 dark:text-slate-400">{{ $description }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        <!-- Security -->
                        <section id="security" class="mb-12">
                            <div class="flex items-center mb-6">
                                <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-xl flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </div>
                                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Data Security</h2>
                            </div>
                            
                            <div class="bg-gradient-to-r from-red-50 to-orange-50 dark:from-red-950/20 dark:to-orange-950/20 border border-red-200 dark:border-red-800/30 rounded-xl p-6 mb-6">
                                <div class="flex items-center mb-4">
                                    <svg class="w-6 h-6 text-red-600 dark:text-red-400 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    <h3 class="text-lg font-semibold text-red-900 dark:text-red-100">Enterprise-Grade Security</h3>
                                </div>
                                <p class="text-red-800 dark:text-red-200">
                                    We implement comprehensive security measures including SSL/TLS encryption, access controls, secure infrastructure, regular audits, and staff training to protect your data.
                                </p>
                            </div>
                        </section>

                        <!-- Your Rights -->
                        <section id="your-rights" class="mb-12">
                            <div class="flex items-center mb-6">
                                <div class="w-12 h-12 bg-indigo-100 dark:bg-indigo-900/30 rounded-xl flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                </div>
                                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">Your Rights & Choices</h2>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach([
                                    'Access' => ['icon' => 'eye', 'desc' => 'Request a copy of your data'],
                                    'Correction' => ['icon' => 'pencil', 'desc' => 'Update inaccurate information'],
                                    'Deletion' => ['icon' => 'trash', 'desc' => 'Request data deletion'],
                                    'Portability' => ['icon' => 'download', 'desc' => 'Export your data'],
                                    'Opt-Out' => ['icon' => 'x', 'desc' => 'Unsubscribe from marketing'],
                                    'Restriction' => ['icon' => 'lock', 'desc' => 'Limit data processing']
                                ] as $right => $details)
                                    <div class="bg-slate-50 dark:bg-slate-800/30 border border-slate-200 dark:border-slate-700 rounded-lg p-4">
                                        <h4 class="font-semibold text-slate-900 dark:text-white mb-2">{{ $right }}</h4>
                                        <p class="text-sm text-slate-600 dark:text-slate-400">{{ $details['desc'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    </div>

                    <!-- Contact Section
                    <div id="contact" class="bg-gradient-to-br from-blue-600 to-indigo-600 dark:from-blue-700 dark:to-indigo-700 rounded-2xl p-8 md:p-12 mt-8 text-white">
                        <div class="text-center max-w-2xl mx-auto">
                            <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center mx-auto mb-6">
                                <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                            </div> -->
                            <!-- <h2 class="text-3xl font-bold mb-4">Questions About Your Privacy?</h2>
                            <p class="text-blue-100 mb-8 text-lg">
                                We're here to help. Contact our privacy team for any questions about this policy or our data practices.
                            </p> -->
                            
                            <!-- <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                                <div class="bg-white/10 backdrop-blur-sm rounded-lg p-4">
                                    <div class="text-left">
                                        <h4 class="font-semibold mb-2">Email Us</h4>
                                        <p class="text-blue-100"></p>
                                    </div>
                                </div>
                                <div class="bg-white/10 backdrop-blur-sm rounded-lg p-4">
                                    <div class="text-left">
                                        <h4 class="font-semibold mb-2">Data Protection Officer</h4>
                                        <p class="text-blue-100"></p>
                                    </div>
                                </div>
                            </div> -->
                            
                            <!-- <a href="#" class="inline-flex items-center px-6 py-3 bg-white text-blue-600 font-semibold rounded-lg hover:bg-blue-50 transition-colors">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                                Contact Privacy Team
                            </a>
                        </div>
                    </div> -->
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll to Top Button -->
    <button onclick="window.scrollTo({top: 0, behavior: 'smooth'})" class="fixed bottom-8 right-8 w-12 h-12 bg-blue-600 hover:bg-blue-700 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 opacity-80 hover:opacity-100">
        <svg class="w-6 h-6 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
        </svg>
    </button>

    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Highlight active section in navigation
        window.addEventListener('scroll', () => {
            const sections = document.querySelectorAll('section[id], div[id="contact"]');
            const navLinks = document.querySelectorAll('nav a[href^="#"]');
            
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop - 150;
                if (scrollY >= sectionTop) {
                    current = section.getAttribute('id');
                }
            });
            
            navLinks.forEach(link => {
                link.classList.remove('text-blue-600', 'dark:text-blue-400', 'bg-slate-50', 'dark:bg-slate-800/50');
                link.classList.add('text-slate-600', 'dark:text-slate-400');
                if (link.getAttribute('href') === `#${current}`) {
                    link.classList.remove('text-slate-600', 'dark:text-slate-400');
                    link.classList.add('text-blue-600', 'dark:text-blue-400', 'bg-slate-50', 'dark:bg-slate-800/50');
                }
            });
        });
    </script>
@endsection
