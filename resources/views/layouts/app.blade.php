<!DOCTYPE html>
@if (LaravelLocalization::getCurrentLocale() == 'ar')
    <html dir="rtl" lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="preload">
    @else
        <html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="preload">
@endif

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'edu') }}</title>

    <!-- Bootstrap css-->
    <link rel="stylesheet" type="text/css" href="{{ url('/css/bootstrap.min.css') }}" />

    <!-- Boxicons CSS -->
    <link rel="stylesheet" type="text/css" href="{{ url('/css/boxicons.min.css') }}" />

    <!-- datatable css -->
    <link rel="stylesheet" href="{{ url('/css/dataTables.bootstrap5.min.css') }} ">
    <link rel="stylesheet" href="{{ url('/css/buttons.bootstrap5.min.css') }} ">

    <!-- app css and js-->
    @vite(['resources/css/app.css', 'resources/css/dark-mode.css', 'resources/js/app.js'])

    <!-- تطبيق الوضع المظلم قبل الرسم حتى ما تظهر الصفحة بيضاء ثم تتحول -->
    <script>
        try {
            if (localStorage.getItem('darkMode') === 'enabled') {
                document.documentElement.classList.add('dark-mode');
                document.documentElement.setAttribute('data-bs-theme', 'dark');
            }
        } catch (e) {}
    </script>


    <!-- Bootstrap script -->

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>

    <!-- Boxicons js -->
    <script src="{{ asset('js/boxicons.js') }}"></script>

    <!--  jquery cdn datatable -->
    <script src="{{ asset('js/jquery-3.7.1.min.js') }}"></script>

    <!--datatable js-->
    <script src="{{ asset('js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('js/dataTables.bootstrap5.min.js') }}"></script>

    <!-- buttons datatable js -->
    <script src="{{ asset('js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('js/buttons.bootstrap5.min.js') }}"></script>
    <script src="{{ url('/') }}/vendor/datatables/buttons.server-side.js"></script>

</head>

<body class="font-sans antialiased">

    <script>
        // Apply sidebar state immediately before render to prevent flash
        (function() {
            const isOpen = localStorage.getItem('sidebarOpen') === 'true';
            const style = document.createElement('style');
            style.id = 'sidebar-preload';
            style.textContent = `
                #sidebar { width: ${isOpen ? '18rem' : '0'} !important; }
                #sidebar * { transition: none !important; }
            `;
            document.head.appendChild(style);

            // Remove preload styles after Alpine initializes
            setTimeout(() => {
                const preloadStyle = document.getElementById('sidebar-preload');
                if (preloadStyle) preloadStyle.remove();
            }, 100);
        })();
    </script>

    <div class="flex" id="wrapper" x-data="{
        isOpen: localStorage.getItem('sidebarOpen') === 'true'
    }" x-init="$watch('isOpen', val => localStorage.setItem('sidebarOpen', val))">
        <div id="sidebar" class="h-screen overflow-y-auto bg-gray-800 transition-all duration-200"
            x-bind:class="isOpen ? 'w-72' : 'w-0'" style="height:100dvh;position: sticky;top:0px;">

            @include('layouts.sidebar')
        </div>

        <!--style="position: fixed; top:0%;width:100%;z-index:9999%-->

        <div id="body"
        class="  w-full h-screen overflow-y-auto  transition-all duration-200 ">
        <div style="position: sticky;top:0px;z-index:9999;">

            <div class="w-full px-4 py-3 flex justify-between items-center shadow-lg" style="background: rgba(31, 41, 55, 0.7); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                <!-- Menu Button -->
                <button x-on:click.prevent="isOpen=!isOpen"
                    class="flex items-center gap-2 px-4 py-2 rounded-lg text-white transition-all duration-200 shadow-sm"
                    style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.1);"
                    onmouseover="this.style.background='rgba(255, 255, 255, 0.15)'"
                    onmouseout="this.style.background='rgba(255, 255, 255, 0.1)'">
                    <i class='bx bx-menu text-xl'></i>

                </button>

                <!-- Right Side Icons -->
                <div class="flex items-center gap-2">
                    <!-- Dark Mode Toggle -->
                    <div class="hidden sm:flex sm:items-center">
                        <button id="darkModeToggle"
                            class="p-2.5 rounded-lg transition-all duration-200 shadow-sm"
                            style="background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.15);"
                            onmouseover="this.style.background='rgba(255, 255, 255, 0.15)'"
                            onmouseout="this.style.background='rgba(255, 255, 255, 0.1)'">
                            <svg id="sunIcon" class="w-5 h-5 text-yellow-300" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"></path>
                            </svg>
                            <svg id="moonIcon" class="w-5 h-5 text-indigo-300" fill="currentColor" viewBox="0 0 20 20" style="display: none;">
                                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Divider -->
                    <div class="hidden sm:block h-8 w-px bg-gray-600"></div>

                    <!-- Languages Dropdown -->
                    <div class="hidden sm:flex sm:items-center">
                        <x-dropdown alignment="right" width="48">
                            <x-slot name="trigger">
                                <button
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-200 bg-white/10 hover:bg-white/20 transition-all duration-200 shadow-sm backdrop-blur-sm border border-white/10">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"></path>
                                    </svg>
                                    <span>{{ LaravelLocalization::getCurrentLocaleNative() }}</span>
                                    <svg class="w-4 h-4 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                <ul class="py-1">
                                    @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                                        <li>
                                            <a rel="alternate" hreflang="{{ $localeCode }}"
                                                href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}"
                                                class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700 transition duration-150 ease-in-out rounded-md mx-1">
                                                {{ $properties['native'] }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </x-slot>
                        </x-dropdown>
                    </div>

                    <!-- Notification Dropdown -->
                    <div class="hidden sm:flex sm:items-center">
                        <x-dropdown alignment="right" width="48">
                            <x-slot name="trigger">
                                <button
                                    class="relative inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-200 bg-white/10 hover:bg-white/20 transition-all duration-200 shadow-sm backdrop-blur-sm border border-white/10">
                                    @php
                                        $unreadCount = auth()->user()->unreadNotifications->count();
                                    @endphp
                                    @if ($unreadCount > 0)
                                        <span class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1.5 text-xs font-bold bg-red-500 text-white rounded-full flex items-center justify-center shadow-lg animate-pulse">
                                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                        </span>
                                    @endif

                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2zM8 1.918l-.797.161A4.002 4.002 0 0 0 4 6c0 .628-.134 2.197-.459 3.742-.16.767-.376 1.566-.663 2.258h10.244c-.287-.692-.502-1.49-.663-2.258C12.134 8.197 12 6.628 12 6a4.002 4.002 0 0 0-3.203-3.92L8 1.917zM14.22 12c.223.447.481.801.78 1H1c.299-.199.557-.553.78-1C2.68 10.2 3 6.88 3 6c0-2.42 1.72-4.44 4.005-4.901a1 1 0 1 1 1.99 0A5.002 5.002 0 0 1 13 6c0 .88.32 4.2 1.22 6z" clip-rule="evenodd" fill-rule="evenodd" />
                                    </svg>
                                    <svg class="w-4 h-4 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <ul class="py-1 max-h-96 overflow-y-auto">
                                    @if ($unreadCount > 0)
                                        <li class="border-b border-gray-100">
                                            <a href="{{ route('notification.markallasread') }}"
                                                class="block px-4 py-2.5 text-sm text-center text-green-600 hover:bg-green-50 transition duration-150 ease-in-out font-medium">
                                                {{ __('word.markallasread') }}
                                            </a>
                                        </li>
                                    @endif

                                    @forelse(auth()->user()->unreadNotifications->take(5) as $notification)
                                        <li class="border-b border-gray-100 bg-blue-50/50">
                                            <a href="{{ route('notification.markasread', $notification) }}"
                                                class="block px-4 py-3 text-sm text-gray-800 hover:bg-indigo-50 transition duration-150 ease-in-out">
                                                <div class="flex items-start gap-2">
                                                    <div class="flex-shrink-0 w-2 h-2 mt-1.5 bg-blue-500 rounded-full"></div>
                                                    <div class="flex-1">
                                                        <p class="font-medium">{{ $notification->data['name'] ?? 'مستخدم' }}</p>
                                                        <p class="text-gray-600">{{ $notification->data['action'] ?? '' }}</p>
                                                        <p class="text-xs text-gray-500 mt-1">
                                                            {{ $notification->created_at->diffForHumans(now(), ['parts' => 2, 'short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW]) }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                    @empty
                                        <li class="px-4 py-8 text-center">
                                            <svg class="mx-auto w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                            </svg>
                                            <p class="mt-2 text-gray-500">{{ __('word.nonotification') }}</p>
                                        </li>
                                    @endforelse

                                    @foreach (auth()->user()->readNotifications->take(5) as $notification)
                                        <li class="border-b border-gray-100">
                                            <a href="{{ route('notification.markasread', $notification) }}"
                                                class="block px-4 py-3 text-sm text-gray-500 hover:bg-gray-50 transition duration-150 ease-in-out">
                                                <div class="flex items-start gap-2">
                                                    <div class="flex-shrink-0 w-2 h-2 mt-1.5 bg-gray-300 rounded-full"></div>
                                                    <div class="flex-1">
                                                        <p>{{ $notification->data['name'] ?? 'مستخدم' }}</p>
                                                        <p class="text-gray-400">{{ $notification->data['action'] ?? '' }}</p>
                                                        <p class="text-xs text-gray-400 mt-1">
                                                            {{ $notification->created_at->diffForHumans(now(), ['parts' => 2, 'short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW]) }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                    @endforeach

                                    <li class="border-t border-gray-200 bg-gray-50">
                                        <a href="{{ route('notification.index') }}"
                                            class="block px-4 py-2.5 text-sm text-center text-indigo-600 hover:bg-indigo-50 transition duration-150 ease-in-out font-medium">
                                            {{ __('word.show_all') }}
                                        </a>
                                    </li>
                                </ul>
                            </x-slot>
                        </x-dropdown>
                    </div>

                    <!-- Divider -->
                    <div class="hidden sm:block h-8 w-px bg-gray-600"></div>

                    <!-- User Settings Dropdown -->
                    <div class="hidden sm:flex sm:items-center">
                        <x-dropdown align='left' width="46">
                            <x-slot name="trigger">
                                <button
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-medium text-gray-200 bg-white/10 hover:bg-white/20 transition-all duration-200 shadow-sm backdrop-blur-sm border border-white/10">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-400 to-purple-500 flex items-center justify-center text-white font-bold text-sm shadow-md">
                                            {{ substr(Auth::user()->name, 0, 1) }}
                                        </div>
                                        <span class="max-w-[100px] truncate">{{ Auth::user()->name }}</span>
                                    </div>
                                    <svg class="w-4 h-4 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="py-1">
                                    <x-dropdown-link :href="route('profile.edit')" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-indigo-50 hover:text-indigo-700 transition rounded-md mx-1">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        {{ __('word.Account settings') }}
                                    </x-dropdown-link>

                                    <div class="border-t border-gray-100 my-1"></div>

                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <x-dropdown-link :href="route('logout')"
                                            onclick="event.preventDefault(); this.closest('form').submit();"
                                            class="flex items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition rounded-md mx-1">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                            </svg>
                                            {{ __('word.Log Out') }}
                                        </x-dropdown-link>
                                    </form>
                                </div>
                            </x-slot>
                        </x-dropdown>
                    </div>

                    <!-- Hamburger Menu for Mobile -->
                    <div class="flex items-center sm:hidden">
                        <button @click="open = ! open"
                            class="inline-flex items-center justify-center p-2 rounded-lg text-gray-300 hover:text-white hover:bg-gray-700 transition-all duration-200">
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex"
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16" />
                                <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden"
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            <!-- Responsive Navigation Menu -->
            <div :class="{ 'block': open, 'hidden': !open }" class="hidden sm:hidden">
                <div class="pt-2 pb-3 space-y-1">
                    <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('word.dashboard') }}
                    </x-responsive-nav-link>
                </div>
                <div class="pt-2 pb-3 space-y-1">
                    <x-responsive-nav-link :href="route('employee.index')" :active="request()->routeIs('employee.index')">
                        {{ __('word.employees_profile') }}
                    </x-responsive-nav-link>
                </div>

                <!-- Responsive Settings Options -->
                <div class="pt-4 pb-1 border-t border-gray-200">
                    <div class="px-4">
                        <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                        <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                    </div>

                    <div class="mt-3 space-y-1">
                        <x-responsive-nav-link :href="route('profile.edit')">
                            {{ __('الحساب') }}
                        </x-responsive-nav-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault();
                                                        this.closest('form').submit();">
                                {{ __(' تسجيل الخروج') }}
                            </x-responsive-nav-link>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex-col;align-items: start;height:100px;">
            @if (isset($header))
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </div>

    </div>

    <!-- Dark Mode Script -->
    <script>
        (function() {
            const darkModeToggle = document.getElementById('darkModeToggle');
            const html = document.documentElement;
            const sunIcon = document.getElementById('sunIcon');
            const moonIcon = document.getElementById('moonIcon');

            // الكلاس انضاف مسبقاً بالـ head؛ هنا بس نضبط الأيقونة
            if (html.classList.contains('dark-mode')) {
                sunIcon.style.display = 'none';
                moonIcon.style.display = 'block';
            }

            // إزالة class preload بعد تحميل الصفحة لتفعيل الانتقالات
            window.addEventListener('load', () => {
                setTimeout(() => {
                    html.classList.remove('preload');
                }, 100);
            });

            // Toggle dark mode
            darkModeToggle.addEventListener('click', () => {
                // crossfade واحد للصفحة إذا المتصفح يدعمه، وإلا تبديل فوري بدون تقطيع
                if (document.startViewTransition) {
                    html.classList.add('theme-switching');
                    const t = document.startViewTransition(applyToggle);
                    t.finished.finally(() => html.classList.remove('theme-switching'));
                } else {
                    applyToggle();
                }
            });

            function applyToggle() {
                const isDark = html.classList.contains('dark-mode');

                if (isDark) {
                    html.classList.remove('dark-mode');
                    html.removeAttribute('data-bs-theme');
                    localStorage.setItem('darkMode', 'disabled');
                    sunIcon.style.display = 'block';
                    moonIcon.style.display = 'none';
                } else {
                    html.classList.add('dark-mode');
                    html.setAttribute('data-bs-theme', 'dark');
                    localStorage.setItem('darkMode', 'enabled');
                    sunIcon.style.display = 'none';
                    moonIcon.style.display = 'block';
                }
            }
        })();
    </script>

</body>

</html>
