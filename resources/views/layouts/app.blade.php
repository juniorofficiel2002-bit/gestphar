<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'GESTPHAR') }} - @yield('title', __('messages.title'))</title>
    
    <script>
        if ('{{ auth()->check() ? auth()->user()->theme : "light" }}' === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: { primary: '#10b981', secondary: '#059669', dark: '#0f172a' },
                    fontFamily: { sans: ['Inter', 'sans-serif'] }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body class="text-gray-800 dark:text-gray-200 font-sans antialiased flex flex-col min-h-screen bg-slate-50 dark:bg-gray-900 transition-colors duration-300">

    <div class="fixed inset-0 z-[-1]">
        <div class="absolute inset-0 bg-[url('/images/background.jpg')] bg-cover bg-center bg-fixed blur-[3px] scale-105 dark:opacity-10"></div>
        <div class="absolute inset-0 bg-slate-50/90 dark:bg-gray-900/95 transition-colors duration-300"></div>
    </div>

    <nav class="bg-white/90 dark:bg-gray-800/90 backdrop-blur-md border-b border-gray-200 dark:border-gray-700 sticky top-0 z-50 shadow-sm dark:shadow-none transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-4 flex justify-between items-center">
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="GESTPHAR" class="h-8 sm:h-10 w-auto">
                <span class="text-lg sm:text-2xl font-bold text-dark dark:text-white tracking-tight">GESTPHAR</span>
            </a>
            
            <!-- Menu Desktop -->
            <div class="hidden md:flex items-center space-x-4 lg:space-x-6 text-sm font-semibold text-gray-600 dark:text-gray-300">
                @auth
                    <a href="{{ route('dashboard') }}" class="hover:text-primary transition">{{ __('messages.dashboard') }}</a>
                    <a href="{{ route('reset.index') }}" class="hover:text-primary transition">{{ __('messages.reset') }}</a>
                    <a href="{{ route('settings') }}" class="hover:text-primary transition">{{ __('messages.settings') }}</a>
                    
                    <div class="flex items-center gap-3 pl-4 border-l border-gray-200 dark:border-gray-700">
                        <!-- ✅ Photo de profil -->
                        <div class="w-8 h-8 rounded-full overflow-hidden border border-gray-200 dark:border-gray-600 bg-gray-100 dark:bg-gray-700">
                            @if(Auth::user()->profile_photo_path)
                                <img src="{{ Storage::url(Auth::user()->profile_photo_path) }}" alt="Profil" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-primary font-bold text-xs">{{ substr(Auth::user()->name, 0, 1) }}</div>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="text-red-500 hover:text-red-700 transition text-sm">{{ __('messages.logout') }}</button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('reset.index') }}" class="hover:text-primary transition">{{ __('messages.reset') }}</a>
                    <a href="{{ route('login') }}" class="hover:text-primary transition">{{ __('messages.login') }}</a>
                    <a href="{{ route('register') }}" class="bg-primary text-white px-4 sm:px-5 py-2 sm:py-2.5 rounded-full hover:bg-secondary transition shadow-md shadow-primary/30 text-xs sm:text-sm">{{ __('messages.register') }}</a>
                @endauth
            </div>

            <button id="mobile-menu-btn" class="md:hidden text-gray-600 dark:text-gray-300 p-2">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>
        </div>

        <!-- Menu Mobile -->
        <div id="mobile-menu" class="hidden md:hidden bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700 px-4 pt-2 pb-4 space-y-2 shadow-lg transition-colors duration-300">
            @auth
                <div class="flex items-center gap-3 py-3 border-b border-gray-100 dark:border-gray-700 mb-2">
                    <!-- ✅ Photo de profil mobile -->
                    <div class="w-10 h-10 rounded-full overflow-hidden border border-gray-200 dark:border-gray-600 bg-gray-100 dark:bg-gray-700">
                        @if(Auth::user()->profile_photo_path)
                            <img src="{{ Storage::url(Auth::user()->profile_photo_path) }}" alt="Profil" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-primary font-bold text-sm">{{ substr(Auth::user()->name, 0, 1) }}</div>
                        @endif
                    </div>
                    <span class="font-bold text-dark dark:text-white">{{ Auth::user()->name }}</span>
                </div>
                <a href="{{ route('dashboard') }}" class="block py-2 text-gray-600 dark:text-gray-300 font-medium">{{ __('messages.dashboard') }}</a>
                <a href="{{ route('reset.index') }}" class="block py-2 text-gray-600 dark:text-gray-300 font-medium">{{ __('messages.reset') }}</a>
                <a href="{{ route('settings') }}" class="block py-2 text-gray-600 dark:text-gray-300 font-medium">{{ __('messages.settings') }}</a>
                <form method="POST" action="{{ route('logout') }}" class="block">
                    @csrf
                    <button type="submit" class="w-full text-left py-2 text-red-500 font-medium">{{ __('messages.logout') }}</button>
                </form>
            @else
                <a href="{{ route('reset.index') }}" class="block py-2 text-gray-600 dark:text-gray-300 font-medium">{{ __('messages.reset') }}</a>
                <a href="{{ route('login') }}" class="block py-2 text-gray-600 dark:text-gray-300 font-medium">{{ __('messages.login') }}</a>
                <a href="{{ route('register') }}" class="block py-2 text-center bg-primary text-white font-bold rounded-lg">{{ __('messages.register') }}</a>
            @endauth
        </div>
    </nav>

    <main class="flex-grow">
        @yield('content')
    </main>

    <footer class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-md border-t border-gray-200 dark:border-gray-700 py-6 sm:py-10 text-center text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-auto transition-colors duration-300">
        <p class="font-medium">© {{ date('Y') }} GESTPHAR — Kinshasa, RDC.</p>
        <div class="mt-2 sm:mt-4 flex flex-col sm:flex-row justify-center items-center gap-2 sm:gap-6">
            <a href="{{ route('reset.index') }}" class="hover:text-primary transition">{{ __('messages.reset_license') }}</a>
            <a href="#" class="hover:text-primary transition">{{ __('messages.legal') }}</a>
            
            @guest
                <div class="flex items-center gap-2 sm:ml-4">
                    <a href="{{ route('locale.switch', 'fr') }}" class="hover:text-primary transition font-bold {{ app()->getLocale() === 'fr' ? 'text-primary' : '' }}">FR</a>
                    <span class="text-gray-300 dark:text-gray-600">|</span>
                    <a href="{{ route('locale.switch', 'en') }}" class="hover:text-primary transition font-bold {{ app()->getLocale() === 'en' ? 'text-primary' : '' }}">EN</a>
                </div>
            @endguest
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('mobile-menu-btn');
            const menu = document.getElementById('mobile-menu');
            if (btn && menu) {
                btn.addEventListener('click', () => menu.classList.toggle('hidden'));
            }
        });
    </script>
</body>
</html>