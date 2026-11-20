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
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Dark Mode Styles -->
    <style>
        .dark-mode-toggle {
            cursor: pointer;
            padding: 8px 12px;
            background: white;
            border-radius: 6px;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .dark-mode-toggle:hover {
            background: #f3f4f6;
        }

        /* Dark mode toggle in dark mode */
        html.dark-mode .dark-mode-toggle {
            background: #374151 !important;
            color: #f3f4f6 !important;
        }
        html.dark-mode .dark-mode-toggle:hover {
            background: #4b5563 !important;
        }

        /* Dark Mode Variables */
        html.dark-mode {
            --bg-primary: #181a1b;
            --bg-secondary: #1e2021;
            --bg-tertiary: #232526;
            --text-primary: #e8e6e3;
            --text-secondary: #c9c5c0;
            --text-muted: #aba9a6;
            --border-color: #3e4446;
        }

        /* Base Dark Mode Styles */
        html.dark-mode {
            background: var(--bg-primary) !important;
        }

        html.dark-mode body {
            background-color: var(--bg-primary) !important;
            color: var(--text-primary) !important;
        }

        /* Images and Media */
        html.dark-mode img:not([src*=".svg"]),
        html.dark-mode video,
        html.dark-mode iframe,
        html.dark-mode canvas {
            filter: brightness(0.85) contrast(1.05);
        }

        /* Text Colors */
        html.dark-mode {
            color: var(--text-primary);
        }

        html.dark-mode p,
        html.dark-mode span:not([class*="bg-"]),
        html.dark-mode div:not([class*="bg-"]),
        html.dark-mode h1, html.dark-mode h2, html.dark-mode h3,
        html.dark-mode h4, html.dark-mode h5, html.dark-mode h6,
        html.dark-mode label {
            color: var(--text-primary);
            background: none !important;
        }

        html.dark-mode .text-gray-700,
        html.dark-mode .text-gray-800,
        html.dark-mode .text-gray-900,
        html.dark-mode .text-black {
            color: var(--text-primary) !important;
        }

        /* Text inside white backgrounds should be very visible */
        html.dark-mode .bg-white .text-gray-700,
        html.dark-mode .bg-white .text-gray-800,
        html.dark-mode .bg-white .text-gray-900,
        html.dark-mode .bg-white .text-black,
        html.dark-mode .bg-white p,
        html.dark-mode .bg-white div,
        html.dark-mode .bg-white span {
            color: #e8e6e3 !important;
        }

        html.dark-mode .text-gray-500 {
            color: var(--text-muted) !important;
        }

        html.dark-mode .text-gray-400 {
            color: #8e8b87 !important;
        }

        html.dark-mode .text-green-600 {
            color: #5dba5d !important;
        }

        html.dark-mode .text-red-600 {
            color: #f15554 !important;
        }

        /* Bootstrap Text Classes */
        html.dark-mode .text-dark {
            color: var(--text-primary) !important;
        }

        html.dark-mode .text-muted {
            color: var(--text-muted) !important;
        }

        html.dark-mode .text-white {
            color: #ffffff !important;
        }

        /* Bootstrap Buttons */
        html.dark-mode .btn {
            border-color: var(--border-color) !important;
        }

        html.dark-mode .btn-primary {
            background-color: #2563eb !important;
            color: #ffffff !important;
            border-color: #2563eb !important;
        }

        html.dark-mode .btn-info {
            background-color: #0891b2 !important;
            color: #ffffff !important;
            border-color: #0891b2 !important;
        }

        html.dark-mode .btn-success {
            background-color: #16a34a !important;
            color: #ffffff !important;
            border-color: #16a34a !important;
        }

        html.dark-mode .btn-danger {
            background-color: #dc2626 !important;
            color: #ffffff !important;
            border-color: #dc2626 !important;
        }

        html.dark-mode .btn-warning {
            background-color: #ca8a04 !important;
            color: #ffffff !important;
            border-color: #ca8a04 !important;
        }

        html.dark-mode .btn-secondary {
            background-color: #374151 !important;
            color: var(--text-primary) !important;
            border-color: var(--border-color) !important;
        }

        /* Bootstrap Table Striped */
        html.dark-mode .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(255, 255, 255, 0.03) !important;
        }

        html.dark-mode .table-striped tbody tr:nth-of-type(even) {
            background-color: rgba(255, 255, 255, 0.01) !important;
        }

        /* Background Colors */
        html.dark-mode .bg-white {
            background-color: var(--bg-secondary) !important;
        }

        html.dark-mode .bg-gray-50,
        html.dark-mode .bg-gray-100 {
            background-color: var(--bg-tertiary) !important;
        }

        html.dark-mode .bg-gray-800,
        html.dark-mode .bg-gray-900 {
            background-color: #2d3133 !important;
        }

        /* Tables */
        html.dark-mode table,
        html.dark-mode thead,
        html.dark-mode tbody,
        html.dark-mode tr {
            background-color: var(--bg-secondary) !important;
            border-color: var(--border-color) !important;
        }

        html.dark-mode td,
        html.dark-mode th {
            background-color: var(--bg-secondary) !important;
            border-color: var(--border-color) !important;
            color: var(--text-primary) !important;
        }

        /* Forms */
        html.dark-mode input,
        html.dark-mode textarea,
        html.dark-mode select {
            background-color: var(--bg-tertiary) !important;
            color: var(--text-primary) !important;
            border-color: var(--border-color) !important;
        }

        html.dark-mode input::placeholder,
        html.dark-mode textarea::placeholder {
            color: var(--text-muted) !important;
        }

        /* Buttons - General */
        html.dark-mode button:not(.dark-mode-toggle):not([class*="bg-"]):not([class*="border"]):not([class*="text-"]) {
            background-color: transparent !important;
            border: none !important;
        }

        /* Buttons with specific classes that need background */
        html.dark-mode button.border,
        html.dark-mode button[class*="border-"] {
            background-color: var(--bg-tertiary) !important;
            border-color: var(--border-color) !important;
        }

        /* Buttons - Primary/Blue */
        html.dark-mode .bg-blue-500,
        html.dark-mode .bg-blue-600,
        html.dark-mode [class*="bg-blue"] {
            background-color: #2563eb !important;
            color: #ffffff !important;
        }

        html.dark-mode .bg-blue-500:hover,
        html.dark-mode .bg-blue-600:hover {
            background-color: #1d4ed8 !important;
        }

        /* Buttons - Success/Green */
        html.dark-mode .bg-green-500,
        html.dark-mode .bg-green-600,
        html.dark-mode [class*="bg-green"]:not(.bg-green-50):not(.bg-green-100) {
            background-color: #16a34a !important;
            color: #ffffff !important;
        }

        html.dark-mode .bg-green-500:hover,
        html.dark-mode .bg-green-600:hover {
            background-color: #15803d !important;
        }

        /* Buttons - Danger/Red */
        html.dark-mode .bg-red-500,
        html.dark-mode .bg-red-600,
        html.dark-mode [class*="bg-red"]:not(.bg-red-50):not(.bg-red-100) {
            background-color: #dc2626 !important;
            color: #ffffff !important;
        }

        html.dark-mode .bg-red-500:hover,
        html.dark-mode .bg-red-600:hover {
            background-color: #b91c1c !important;
        }

        /* Buttons - Warning/Yellow */
        html.dark-mode .bg-yellow-500,
        html.dark-mode .bg-yellow-600,
        html.dark-mode [class*="bg-yellow"]:not(.bg-yellow-50):not(.bg-yellow-100) {
            background-color: #ca8a04 !important;
            color: #ffffff !important;
        }

        html.dark-mode .bg-yellow-500:hover,
        html.dark-mode .bg-yellow-600:hover {
            background-color: #a16207 !important;
        }

        /* Buttons - Secondary/Gray */
        html.dark-mode .bg-gray-200,
        html.dark-mode .bg-gray-300 {
            background-color: #374151 !important;
            color: var(--text-primary) !important;
        }

        html.dark-mode .bg-gray-200:hover,
        html.dark-mode .bg-gray-300:hover {
            background-color: #4b5563 !important;
        }

        /* Buttons - Indigo */
        html.dark-mode .bg-indigo-500,
        html.dark-mode .bg-indigo-600,
        html.dark-mode [class*="bg-indigo"] {
            background-color: #6366f1 !important;
            color: #ffffff !important;
        }

        html.dark-mode .bg-indigo-600:hover,
        html.dark-mode .bg-indigo-700:hover {
            background-color: #4f46e5 !important;
        }

        /* Buttons - Purple */
        html.dark-mode .bg-purple-500,
        html.dark-mode .bg-purple-600,
        html.dark-mode [class*="bg-purple"] {
            background-color: #a855f7 !important;
            color: #ffffff !important;
        }

        html.dark-mode .bg-purple-600:hover,
        html.dark-mode .bg-purple-700:hover {
            background-color: #9333ea !important;
        }

        /* Dropdowns */
        html.dark-mode .dropdown-menu,
        html.dark-mode [role="menu"] {
            background-color: var(--bg-secondary) !important;
        }

        /* Links */
        html.dark-mode a:not([class*="bg-"]):not([class*="border"]) {
            color: #6ba3e8 !important;
        }

        html.dark-mode a:not([class*="bg-"]):not([class*="border"]):hover {
            color: #88b7ec !important;
        }

        /* Links styled as buttons - keep their styles */
        html.dark-mode a[class*="bg-"] {
            /* Colors will be handled by button color rules below */
        }

        /* Borders */
        html.dark-mode .border,
        html.dark-mode .border-gray-200,
        html.dark-mode .border-gray-300 {
            border-color: var(--border-color) !important;
        }

        html.dark-mode .border-blue-500 {
            border-color: #4a7db8 !important;
        }

        html.dark-mode .border-green-500 {
            border-color: #48a868 !important;
        }

        /* Shadows */
        html.dark-mode .shadow,
        html.dark-mode .shadow-sm,
        html.dark-mode .shadow-md {
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.5) !important;
        }

        /* Colored Backgrounds - Blue */
        html.dark-mode .bg-blue-50,
        html.dark-mode [class*="from-blue-"],
        html.dark-mode [class*="to-blue-"] {
            background: #1a2332 !important;
        }

        html.dark-mode .bg-blue-100 {
            background-color: #1e2936 !important;
        }

        html.dark-mode .text-blue-600,
        html.dark-mode .text-blue-700,
        html.dark-mode .text-blue-800 {
            color: #6ba3e8 !important;
        }

        /* Colored Backgrounds - Green */
        html.dark-mode .bg-green-50,
        html.dark-mode [class*="from-green-"],
        html.dark-mode [class*="to-green-"] {
            background: #1a2e23 !important;
        }

        html.dark-mode .bg-green-100 {
            background-color: #1e3629 !important;
        }

        html.dark-mode .text-green-700,
        html.dark-mode .text-green-800 {
            color: #5dba5d !important;
        }

        /* Colored Backgrounds - Yellow */
        html.dark-mode .bg-yellow-50 {
            background: #2e2a1a !important;
        }

        html.dark-mode .bg-yellow-100 {
            background-color: #363020 !important;
        }

        html.dark-mode .text-yellow-700,
        html.dark-mode .text-yellow-800 {
            color: #d4b957 !important;
        }

        /* Colored Backgrounds - Red */
        html.dark-mode .bg-red-50 {
            background: #2e1a1a !important;
        }

        html.dark-mode .bg-red-100 {
            background-color: #361e1e !important;
        }

        html.dark-mode .text-red-700,
        html.dark-mode .text-red-800 {
            color: #f15554 !important;
        }

        /* Colored Backgrounds - Purple */
        html.dark-mode .bg-purple-50 {
            background: #251a2e !important;
        }

        html.dark-mode .bg-purple-100 {
            background-color: #2d1e36 !important;
        }

        html.dark-mode .text-purple-700,
        html.dark-mode .text-purple-800 {
            color: #b37ee8 !important;
        }

        /* Colored Backgrounds - Orange */
        html.dark-mode .bg-orange-50 {
            background: #2e241a !important;
        }

        html.dark-mode .bg-orange-100 {
            background-color: #362a1e !important;
        }

        html.dark-mode .text-orange-600,
        html.dark-mode .text-orange-700,
        html.dark-mode .text-orange-800 {
            color: #f59e42 !important;
        }

        /* Colored Backgrounds - Amber */
        html.dark-mode .bg-amber-50 {
            background: #2e2a1a !important;
        }

        html.dark-mode .bg-amber-100 {
            background-color: #363020 !important;
        }

        html.dark-mode .border-amber-200,
        html.dark-mode .border-amber-300 {
            border-color: #92711a !important;
        }

        html.dark-mode .text-amber-600,
        html.dark-mode .text-amber-700,
        html.dark-mode .text-amber-800 {
            color: #fbbf24 !important;
        }

        html.dark-mode .bg-amber-50 h4,
        html.dark-mode .bg-amber-50 p,
        html.dark-mode .bg-amber-50 li,
        html.dark-mode .bg-amber-50 span:not([class*="bg-"]):not([class*="text-white"]) {
            color: #fcd34d !important;
        }

        /* Gradients */
        html.dark-mode .bg-gradient-to-r,
        html.dark-mode .bg-gradient-to-l,
        html.dark-mode .bg-gradient-to-t,
        html.dark-mode .bg-gradient-to-b {
            background-image: linear-gradient(to right, var(--bg-secondary), var(--bg-tertiary)) !important;
        }

        /* Override specific gradient combinations */
        html.dark-mode [class*="bg-gradient"][class*="from-blue"][class*="to-green"] {
            background-image: linear-gradient(to right, #1a2332, #1a2e23) !important;
        }

        /* Sidebar Enhancements */
        html.dark-mode #sidebar {
            background: linear-gradient(180deg, #1a1d1e 0%, #242628 100%) !important;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.3);
        }

        html.dark-mode #sidebar a {
            color: #b8bcc4 !important;
            transition: all 0.2s ease;
        }

        html.dark-mode #sidebar a:hover {
            background: rgba(255, 255, 255, 0.05) !important;
            color: #ffffff !important;
            padding-right: 8px;
        }

        html.dark-mode #sidebar a.active,
        html.dark-mode #sidebar a[aria-current="page"] {
            background: linear-gradient(90deg, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0.05) 100%) !important;
            border-right: 3px solid #6366f1;
            color: #a5b4fc !important;
        }

        html.dark-mode #sidebar .sidebar-header {
            background: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        html.dark-mode #sidebar ul li {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        html.dark-mode #sidebar i,
        html.dark-mode #sidebar svg {
            color: #9ca3af !important;
            transition: color 0.2s ease;
        }

        html.dark-mode #sidebar a:hover i,
        html.dark-mode #sidebar a:hover svg {
            color: #6366f1 !important;
        }

        /* Header Bar Enhancements */
        html.dark-mode .bg-gray-800 {
            background: linear-gradient(180deg, #1a1d1e 0%, #242628 100%) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        /* Dropdown Content in Header */
        html.dark-mode .dropdown-menu ul li,
        html.dark-mode [role="menu"] ul li {
            border-color: rgba(255, 255, 255, 0.05) !important;
        }

        /* Fix hover background in dropdowns */
        html.dark-mode .hover\:bg-gray-100:hover,
        html.dark-mode [class*="hover:bg-gray"]:hover {
            background-color: rgba(99, 102, 241, 0.15) !important;
        }

        html.dark-mode .dropdown-menu a:hover,
        html.dark-mode [role="menu"] a:hover {
            background-color: rgba(99, 102, 241, 0.15) !important;
            color: var(--text-primary) !important;
        }

        /* Notification Badge */
        html.dark-mode .bg-red-600 {
            background-color: #dc2626 !important;
            box-shadow: 0 0 10px rgba(220, 38, 38, 0.5);
        }

        /* Header Buttons */
        html.dark-mode .bg-gray-800 button.bg-white {
            background: rgba(255, 255, 255, 0.1) !important;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        html.dark-mode .bg-gray-800 button.bg-white:hover {
            background: rgba(255, 255, 255, 0.15) !important;
            border-color: rgba(99, 102, 241, 0.3);
        }

        /* Header Icons */
        html.dark-mode .bg-gray-800 svg:not(#sunIcon):not(#moonIcon) {
            filter: drop-shadow(0 0 2px rgba(255, 255, 255, 0.1));
        }

        /* تعطيل الانتقالات أثناء التحميل الأولي */
        html.preload * {
            transition: none !important;
        }

        /* تبديل الوضع: crossfade واحد للصفحة كاملة عبر View Transitions (رخيص على المعالج)
           بدل transition على كل عنصر. أثناء التبديل نطفي انتقالات العناصر حتى ما تتأخر. */
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: 0.3s;
            animation-timing-function: ease-in-out;
        }

        html.theme-switching *,
        html.theme-switching *::before,
        html.theme-switching *::after {
            transition: none !important;
        }

        /* Select2 في الوضع المظلم — قاعدة background:none على span/div كانت تخلي القائمة شفافة */
        html.dark-mode .select2-container .select2-selection,
        html.dark-mode .select2-container .select2-dropdown,
        html.dark-mode .select2-container .select2-search__field {
            background-color: var(--bg-tertiary) !important;
            border-color: var(--border-color) !important;
            color: var(--text-primary) !important;
        }

        html.dark-mode .select2-container .select2-selection__rendered {
            color: var(--text-primary) !important;
        }

        html.dark-mode .select2-container .select2-selection__placeholder {
            color: var(--text-muted) !important;
        }

        html.dark-mode .select2-container .select2-selection--multiple .select2-selection__choice {
            background-color: var(--bg-secondary) !important;
            border-color: var(--border-color) !important;
            color: var(--text-primary) !important;
        }

        html.dark-mode .select2-container .select2-results__option {
            color: var(--text-primary);
        }

        html.dark-mode .select2-container .select2-results__option--selected,
        html.dark-mode .select2-container .select2-results__option[aria-selected="true"] {
            background-color: #2d3133 !important;
        }

        html.dark-mode .select2-container .select2-results__option--highlighted,
        html.dark-mode .select2-container .select2-results__option--highlighted[aria-selected] {
            background-color: #4f46e5 !important;
            color: #ffffff !important;
        }

        html.dark-mode .select2-container .select2-selection__arrow b {
            border-color: var(--text-muted) transparent transparent transparent !important;
        }

        /* نفس المشكلة لقوائم وموديلات Bootstrap */
        html.dark-mode .dropdown-menu,
        html.dark-mode .modal-content {
            background-color: var(--bg-secondary) !important;
            border-color: var(--border-color) !important;
        }

        /* Timeline & Acceleration Specific Fixes */
        /* Fix text colors inside timeline cards */
        html.dark-mode .bg-blue-50 h4,
        html.dark-mode .bg-blue-50 p,
        html.dark-mode .bg-blue-50 span:not([class*="bg-"]):not([class*="text-white"]) {
            color: #e8e6e3 !important;
        }

        html.dark-mode .bg-green-50 h4,
        html.dark-mode .bg-green-50 p,
        html.dark-mode .bg-green-50 span:not([class*="bg-"]):not([class*="text-white"]) {
            color: #e8e6e3 !important;
        }

        html.dark-mode .bg-purple-50 h4,
        html.dark-mode .bg-purple-50 p,
        html.dark-mode .bg-purple-50 span:not([class*="bg-"]):not([class*="text-white"]) {
            color: #e8e6e3 !important;
        }

        html.dark-mode .bg-orange-50 h4,
        html.dark-mode .bg-orange-50 p,
        html.dark-mode .bg-orange-50 span:not([class*="bg-"]):not([class*="text-white"]) {
            color: #e8e6e3 !important;
        }

        html.dark-mode .bg-gray-50 h4,
        html.dark-mode .bg-gray-50 p,
        html.dark-mode .bg-gray-50 span:not([class*="bg-"]):not([class*="text-white"]) {
            color: #e8e6e3 !important;
        }

        /* Fix specific text color classes that should remain visible */
        html.dark-mode .text-blue-700 {
            color: #6ba3e8 !important;
        }

        html.dark-mode .text-purple-700 {
            color: #b37ee8 !important;
        }

        html.dark-mode .text-orange-700 {
            color: #f59e42 !important;
        }

        /* Fix border colors for timeline cards */
        html.dark-mode .border-blue-500 {
            border-color: #4a7db8 !important;
        }

        html.dark-mode .border-purple-400,
        html.dark-mode .border-purple-500 {
            border-color: #8b5dbf !important;
        }

        html.dark-mode .border-orange-400,
        html.dark-mode .border-orange-500 {
            border-color: #d87d2d !important;
        }

        /* Ensure small badges remain visible */
        html.dark-mode .bg-purple-600,
        html.dark-mode .bg-orange-600 {
            color: #ffffff !important;
        }
    </style>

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

            // Check for saved dark mode preference or default to light mode
            const isDarkMode = localStorage.getItem('darkMode') === 'enabled';

            // Apply dark mode immediately to prevent flash
            if (isDarkMode) {
                html.classList.add('dark-mode');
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
                    localStorage.setItem('darkMode', 'disabled');
                    sunIcon.style.display = 'block';
                    moonIcon.style.display = 'none';
                } else {
                    html.classList.add('dark-mode');
                    localStorage.setItem('darkMode', 'enabled');
                    sunIcon.style.display = 'none';
                    moonIcon.style.display = 'block';
                }
            }
        })();
    </script>

</body>

</html>
