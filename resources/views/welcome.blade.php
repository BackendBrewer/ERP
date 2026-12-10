<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'MSZ ERP') }} - Excellence in Education</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts & Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Inline script to prevent flash of white/dark theme -->
        <script>
            if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark')
            } else {
                document.documentElement.classList.remove('dark')
            }
        </script>
    </head>
    <body class="font-sans antialiased bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100 selection:bg-blue-600 selection:text-white transition-colors duration-300">

        <!-- ================= HEADER / NAVBAR ================= -->
        <header class="fixed top-0 left-0 right-0 z-50 bg-white/90 dark:bg-gray-900/90 backdrop-blur-md border-b border-gray-100 dark:border-gray-800 shadow-sm transition-colors">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                
                <!-- Logo & Academy Name -->
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center text-white font-extrabold text-xl shadow-md">
                        M
                    </div>
                    <div>
                        <span class="text-xl font-black tracking-tight text-gray-900 dark:text-white uppercase">MSZ ERP</span>
                        <span class="block text-[10px] text-gray-500 dark:text-gray-400 font-semibold tracking-wider uppercase">Smart Academy System</span>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="hidden md:flex items-center space-x-8 text-sm font-semibold text-gray-600 dark:text-gray-300">
                    <a href="#features" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Features</a>
                    <a href="#about" class="hover:text-blue-600 dark:hover:text-blue-400 transition">About Us</a>
                    <a href="#gallery" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Campus Gallery</a>
                    <a href="#contact" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Contact</a>
                </nav>

                <!-- Actions: Theme Toggle & Login -->
                <div class="flex items-center space-x-4">
                    
                    <!-- Dark Mode Toggle Button -->
                    <button id="theme-toggle" type="button" class="p-2.5 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition focus:outline-none">
                        <!-- Sun Icon (Shown in Dark Mode) -->
                        <svg id="theme-toggle-sun-icon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11H3a1 1 0 100-2h1a1 1 0 100 2z"></path>
                        </svg>
                        <!-- Moon Icon (Shown in Light Mode) -->
                        <svg id="theme-toggle-moon-icon" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                        </svg>
                    </button>

                    @auth
                        <a href="{{ url('/dashboard') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg shadow-sm text-sm transition">
                            Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="bg-gray-900 dark:bg-blue-600 hover:bg-gray-800 dark:hover:bg-blue-700 text-white font-medium px-6 py-2.5 rounded-lg shadow-sm text-sm transition flex items-center space-x-2">
                            <span>Portal Login</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    @endauth
                </div>

            </div>
        </header>

        <!-- ================= HERO SECTION ================= -->
        <section class="pt-32 pb-20 md:pt-44 md:pb-32 bg-gradient-to-b from-blue-50/50 via-white to-white dark:from-gray-900 dark:via-gray-950 dark:to-gray-950 overflow-hidden transition-colors">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    
                    <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                        <span class="inline-block bg-blue-100 dark:bg-blue-900/50 text-blue-800 dark:text-blue-300 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                            Next-Gen Education Management
                        </span>
                        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-gray-900 dark:text-white tracking-tight leading-none">
                            Empowering Academies with <span class="text-blue-600 dark:text-blue-400 underline decoration-blue-200 dark:decoration-blue-800">Smart Automation</span>
                        </h1>
                        <p class="text-lg text-gray-600 dark:text-gray-400 font-medium max-w-2xl mx-auto lg:mx-0">
                            A complete enterprise solution handling student admissions, biometric attendance, advanced fee structures, and customized academic reports seamlessly.
                        </p>
                        <div class="flex flex-col sm:flex-row justify-center lg:justify-start space-y-3 sm:space-y-0 sm:space-x-4 pt-4">
                            <a href="{{ route('login') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-8 py-3.5 rounded-xl shadow-lg shadow-blue-600/20 text-center transition">
                                Access Portal Now
                            </a>
                            <a href="#features" class="bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-800 dark:text-gray-200 border border-gray-200 dark:border-gray-700 font-bold px-8 py-3.5 rounded-xl text-center transition">
                                Explore Features
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-5 relative">
                        <div class="w-full h-80 sm:h-96 bg-gradient-to-tr from-blue-600 to-indigo-700 dark:from-blue-800 dark:to-indigo-900 rounded-3xl shadow-2xl flex items-center justify-center p-8 text-white relative">
                            <div class="absolute inset-0 bg-black/10 rounded-3xl"></div>
                            <div class="relative z-10 text-center space-y-3">
                                <div class="text-6xl font-black tracking-tighter">MSZ ERP</div>
                                <p class="text-blue-100 text-sm font-medium">Streamlining Evening Coaching & Prep Academies in Lahore.</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ================= FEATURES CARDS SECTION ================= -->
        <section id="features" class="py-20 bg-gray-50 dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800 transition-colors">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <div class="text-center max-w-3xl mx-auto mb-16 space-y-3">
                    <h2 class="text-xs font-extrabold text-blue-600 dark:text-blue-400 uppercase tracking-widest">Core Capabilities</h2>
                    <h3 class="text-3xl font-black text-gray-900 dark:text-white tracking-tight">Everything Your Academy Needs to Scale</h3>
                    <p class="text-gray-600 dark:text-gray-400 text-sm">Designed specifically for multi-role workflows, ensuring secure and lightning-fast management.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    
                    <!-- Card 1 -->
                    <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 hover:shadow-md transition">
                        <div class="w-12 h-12 bg-blue-50 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 rounded-xl flex items-center justify-center font-bold text-xl mb-6">
                            📊
                        </div>
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Smart Admissions & Inquiries</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                            Convert walk-in inquiries directly into student admissions with auto-generated biometric roll numbers and custom fee tracking.
                        </p>
                    </div>

                    <!-- Card 2 -->
                    <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 hover:shadow-md transition">
                        <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 rounded-xl flex items-center justify-center font-bold text-xl mb-6">
                            🔒
                        </div>
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Granular Role & Rights Control</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                            Strict role-based permissions for Principals, Vice Principals, Class Coordinators, Receptionists, and Teachers.
                        </p>
                    </div>

                    <!-- Card 3 -->
                    <div class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 hover:shadow-md transition">
                        <div class="w-12 h-12 bg-green-50 dark:bg-green-900/40 text-green-600 dark:text-green-400 rounded-xl flex items-center justify-center font-bold text-xl mb-6">
                            🖨️
                        </div>
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Dynamic Letterhead Reports</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                            Print landscape student lists, fee summaries, and inquiry reports instantly with customized database-driven academy headers.
                        </p>
                    </div>

                </div>

            </div>
        </section>

        <!-- ================= CAMPUS GALLERY SECTION ================= -->
        <section id="gallery" class="py-20 bg-white dark:bg-gray-950 transition-colors">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <div class="text-center max-w-3xl mx-auto mb-16 space-y-3">
                    <h2 class="text-xs font-extrabold text-blue-600 dark:text-blue-400 uppercase tracking-widest">Visual Tour</h2>
                    <h3 class="text-3xl font-black text-gray-900 dark:text-white tracking-tight">Inside Our Learning Environment</h3>
                    <p class="text-gray-600 dark:text-gray-400 text-sm">State-of-the-art facilities equipped to deliver top-tier preparation and coaching.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    
                    <!-- Card 1: Classroom -->
                    <div class="group relative overflow-hidden rounded-2xl bg-gray-100 dark:bg-gray-800 h-64 shadow-sm border border-gray-100 dark:border-gray-800">
                        <img src="{{ asset('images/classroom.jpg') }}" alt="Modern Classrooms" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition duration-300 flex items-end p-6">
                            <span class="text-white font-bold text-sm">Modern Classrooms</span>
                        </div>
                    </div>

                    <!-- Card 2: Lab Setup -->
                    <div class="group relative overflow-hidden rounded-2xl bg-gray-100 dark:bg-gray-800 h-64 shadow-sm border border-gray-100 dark:border-gray-800">
                        <img src="{{ asset('images/lab.jpg') }}" alt="Laboratory" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition duration-300 flex items-end p-6">
                            <span class="text-white font-bold text-sm">Laboratory</span>
                        </div>
                    </div>

                    <!-- Card 3: Reception Area -->
                    <div class="group relative overflow-hidden rounded-2xl bg-gray-100 dark:bg-gray-800 h-64 shadow-sm border border-gray-100 dark:border-gray-800">
                        <img src="{{ asset('images/computer_lab.jpg') }}" alt="Computer Lab" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition duration-300 flex items-end p-6">
                            <span class="text-white font-bold text-sm">Computer Lab</span>
                        </div>
                    </div>

                </div>

            </div>
        </section>

        <!-- ================= FOOTER ================= -->
        <footer id="contact" class="bg-gray-900 dark:bg-black text-white pt-16 pb-12 border-t border-gray-800 dark:border-gray-900 transition-colors">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-10 mb-12">
                    
                    <div class="space-y-4 md:col-span-2">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center text-white font-extrabold text-lg">
                                M
                            </div>
                            <span class="text-xl font-black tracking-tight uppercase">MSZ ERP</span>
                        </div>
                        <p class="text-gray-400 text-sm max-w-sm leading-relaxed">
                            Dedicated to transforming educational academy operations through automated attendance, robust permission roles, and structured management tools.
                        </p>
                    </div>

                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-gray-300 mb-4">Quick Links</h4>
                        <ul class="space-y-2 text-sm text-gray-400">
                            <li><a href="#features" class="hover:text-white transition">Features</a></li>
                            <li><a href="#about" class="hover:text-white transition">About Us</a></li>
                            <li><a href="#gallery" class="hover:text-white transition">Gallery</a></li>
                            <li><a href="{{ route('login') }}" class="hover:text-white transition">Staff & Portal Login</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-gray-300 mb-4">Location & Contact</h4>
                        <p class="text-sm text-gray-400 mb-2">📍 29-1-C2 Township, Ghazi Chowk College Road, Lahore</p>
                        <p class="text-sm text-gray-400">📞 0300-1331445</p>
                    </div>

                </div>

                <div class="border-t border-gray-800 pt-8 flex flex-col sm:flex-row justify-between items-center text-xs text-gray-500">
                    <p>&copy; 2026 MSZ ERP. All rights reserved.</p>
                    <p class="mt-2 sm:mt-0">Powered by Custom Laravel Architecture</p>
                </div>
            </div>
        </footer>

        <!-- Theme Toggle JavaScript Script -->
        <script>
            const sunIcon = document.getElementById('theme-toggle-sun-icon');
            const moonIcon = document.getElementById('theme-toggle-moon-icon');

            // Set initial state of icons based on current class
            function updateIcons() {
                if (document.documentElement.classList.contains('dark')) {
                    sunIcon.classList.remove('hidden');
                    moonIcon.classList.add('hidden');
                } else {
                    sunIcon.classList.add('hidden');
                    moonIcon.classList.remove('hidden');
                }
            }

            updateIcons();

            document.getElementById('theme-toggle').addEventListener('click', () => {
                if (document.documentElement.classList.contains('dark')) {
                    document.documentElement.classList.remove('dark');
                    localStorage.theme = 'light';
                } else {
                    document.documentElement.classList.add('dark');
                    localStorage.theme = 'dark';
                }
                updateIcons();
            });
        </script>
    </body>
</html>