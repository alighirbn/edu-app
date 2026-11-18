<style>
    /* Glassmorphism Sidebar - Apple Style */
    #sidebarmenu {
        background: rgba(255, 255, 255, 0.05);
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);
        border-right: 1px solid rgba(255, 255, 255, 0.15);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    }

    /* Custom Scrollbar with Glass Effect */
    #sidebarmenu::-webkit-scrollbar {
        width: 6px;
    }

    #sidebarmenu::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 10px;
    }

    #sidebarmenu::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 10px;
        transition: background 0.3s ease;
        backdrop-filter: blur(10px);
    }

    #sidebarmenu::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.35);
    }

    /* Logo Container with Glass Effect */
    .sidebar-logo {
        padding: 1.5rem 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        margin-bottom: 1rem;
        background: rgba(255, 255, 255, 0.03);
        backdrop-filter: blur(10px);
    }

    /* Menu Items */
    .sidebar-item {
        margin-bottom: 0.5rem;
        padding: 0 0.75rem;
    }

    /* Glass Menu Buttons */
    .sidebar-item .menu-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding: 0.875rem 1rem;
        color: rgba(255, 255, 255, 0.95);
        font-weight: 500;
        font-size: 0.938rem;
        border-radius: 1rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        background: transparent;
        position: relative;
        overflow: visible;
        border: 1px solid transparent;
    }

    .sidebar-item .menu-btn::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 100%;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 1rem;
        opacity: 0;
        transition: opacity 0.3s ease;
        backdrop-filter: blur(10px);
    }

    .sidebar-item .menu-btn::after {
        content: '';
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
        height: 0%;
        width: 3px;
        background: linear-gradient(to bottom, #60a5fa, #a78bfa);
        border-radius: 2px;
        transition: height 0.3s ease;
        box-shadow: 0 0 10px rgba(96, 165, 250, 0.5);
    }

    .sidebar-item .menu-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(15px);
        border-color: rgba(255, 255, 255, 0.2);
        color: #fff;
        transform: translateX(2px);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }

    .sidebar-item .menu-btn:hover::before {
        opacity: 1;
    }

    .sidebar-item .menu-btn:hover::after {
        height: 60%;
    }

    .sidebar-item .menu-btn.active {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(20px);
        border-color: rgba(255, 255, 255, 0.25);
        color: #fff;
        box-shadow:
            0 8px 24px rgba(59, 130, 246, 0.2),
            0 4px 12px rgba(139, 92, 246, 0.15),
            inset 0 1px 2px rgba(255, 255, 255, 0.2);
    }

    .sidebar-item .menu-btn.active::before {
        opacity: 1;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.15));
    }

    .sidebar-item .menu-btn.active::after {
        height: 70%;
    }

    /* Menu Icons */
    .menu-icon-wrapper {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        position: relative;
        z-index: 1;
    }

    .menu-icon {
        font-size: 1.25rem;
        transition: transform 0.3s ease, filter 0.3s ease;
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
    }

    .sidebar-item .menu-btn:hover .menu-icon {
        transform: scale(1.1) rotate(-5deg);
        filter: drop-shadow(0 4px 8px rgba(96, 165, 250, 0.3));
    }

    .sidebar-item .menu-btn.active .menu-icon {
        filter: drop-shadow(0 4px 8px rgba(96, 165, 250, 0.4));
    }

    /* Dropdown Icon */
    .dropdown-icon {
        font-size: 1.125rem;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        z-index: 1;
    }

    .dropdown-icon.rotate {
        transform: rotate(180deg);
    }

    /* Submenu with Glass Effect */
    .sub-menu {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        margin-top: 0.5rem;
        padding-left: 0rem;
        background: rgba(0, 0, 0, 0.15);
        backdrop-filter: blur(10px);
        border-radius: 0.75rem;
        padding: 0.5rem;
    }

    .sub-menu.open {
        max-height: 1000px;
    }

    .sub-menu a {
        display: block;
        padding: 0.65rem 1rem;
        padding-left: 2.75rem;
        color: rgba(255, 255, 255, 0.85);
        font-size: 0.85rem;
        border-radius: 0.75rem;
        transition: all 0.25s ease;
        margin-bottom: 0.35rem;
        position: relative;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        border: 1px solid transparent;
        background: rgba(255, 255, 255, 0.03);
        backdrop-filter: blur(5px);
    }

    .sub-menu a::before {
        content: '';
        position: absolute;
        left: 1.25rem;
        top: 50%;
        transform: translateY(-50%);
        width: 4px;
        height: 4px;
        background: rgba(255, 255, 255, 0.4);
        border-radius: 50%;
        transition: all 0.25s ease;
    }

    .sub-menu a:hover {
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(15px);
        border-color: rgba(255, 255, 255, 0.15);
        color: #fff;
        padding-left: 3rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .sub-menu a:hover::before {
        width: 6px;
        height: 6px;
        background: linear-gradient(135deg, #60a5fa, #a78bfa);
        box-shadow: 0 0 8px rgba(96, 165, 250, 0.5);
    }

    /* Direct Link Item (like Tables) with Glass Effect */
    .sidebar-item .direct-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        width: 100%;
        padding: 0.875rem 1rem;
        color: rgba(255, 255, 255, 0.95);
        font-weight: 500;
        font-size: 0.938rem;
        border-radius: 1rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background: transparent;
        position: relative;
        overflow: visible;
        border: 1px solid transparent;
    }

    .sidebar-item .direct-link::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 100%;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 1rem;
        opacity: 0;
        transition: opacity 0.3s ease;
        backdrop-filter: blur(10px);
    }

    .sidebar-item .direct-link::after {
        content: '';
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
        height: 0%;
        width: 3px;
        background: linear-gradient(to bottom, #60a5fa, #a78bfa);
        border-radius: 2px;
        transition: height 0.3s ease;
        box-shadow: 0 0 10px rgba(96, 165, 250, 0.5);
    }

    .sidebar-item .direct-link:hover {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(15px);
        border-color: rgba(255, 255, 255, 0.2);
        color: #fff;
        transform: translateX(2px);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }

    .sidebar-item .direct-link:hover::before {
        opacity: 1;
    }

    .sidebar-item .direct-link:hover::after {
        height: 60%;
    }

    .sidebar-item .direct-link:hover .menu-icon {
        transform: scale(1.1) rotate(-5deg);
        filter: drop-shadow(0 4px 8px rgba(96, 165, 250, 0.3));
    }

    /* Responsive font size for submenu */
    .sub-menu a {
        font-size: 0.8rem;
        line-height: 1.3;
    }

    /* Glass shine effect on hover */
    @keyframes glassShine {
        0% {
            background-position: -200% center;
        }
        100% {
            background-position: 200% center;
        }
    }
</style>

<!-- Boxicons CSS -->
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

<script>
    // Apply submenu states immediately before render to prevent flash
    (function() {
        const savedMenus = localStorage.getItem('sidebarOpenMenus');
        if (savedMenus) {
            try {
                const openMenus = JSON.parse(savedMenus);
                if (openMenus.length > 0) {
                    const style = document.createElement('style');
                    style.id = 'submenu-preload';
                    // Disable transitions temporarily
                    style.textContent = '.sub-menu { transition: none !important; }';
                    document.head.appendChild(style);
                }
            } catch (e) {}
        }
    })();
</script>

<div id="sidebarmenu" class="h-full">
    <!-- Logo Section -->
    <div class="sidebar-logo">
        <img src="{{ URL('images/logo.png') }}" class="h-10 w-auto" alt="Logo">
    </div>

    <!-- Menu Items -->
    <div class="sidebar-item">
        <button type="button" class="menu-btn" onclick="toggleSubmenu(this)">
            <span class="menu-icon-wrapper">
                <i class='bx bx-info-circle menu-icon'></i>
                <span>{{ __('word.info') }}</span>
            </span>
            <i class='bx bx-chevron-down dropdown-icon'></i>
        </button>
        <div class="sub-menu">
            @include('basic.nav.navigation')
        </div>
    </div>

    <div class="sidebar-item">
        <button type="button" class="menu-btn" onclick="toggleSubmenu(this)">
            <span class="menu-icon-wrapper">
                <i class='bx bx-dollar-circle menu-icon'></i>
                <span>{{ __('word.financial') }}</span>
            </span>
            <i class='bx bx-chevron-down dropdown-icon'></i>
        </button>
        <div class="sub-menu">
            @include('financial.nav.navigation')
        </div>
    </div>

    <div class="sidebar-item">
        <button type="button" class="menu-btn" onclick="toggleSubmenu(this)">
            <span class="menu-icon-wrapper">
                <i class='bx bx-group menu-icon'></i>
                <span>{{ __('word.hr') }}</span>
            </span>
            <i class='bx bx-chevron-down dropdown-icon'></i>
        </button>
        <div class="sub-menu">
            @include('hr.nav.navigation')
        </div>
    </div>

    @can('dashboard-ges')
        <div class="sidebar-item">
            <button type="button" class="menu-btn" onclick="toggleSubmenu(this)">
                <span class="menu-icon-wrapper">
                    <i class='bx bx-buildings menu-icon'></i>
                    <span>{{ __('word.ges') }}</span>
                </span>
                <i class='bx bx-chevron-down dropdown-icon'></i>
            </button>
            <div class="sub-menu">
                @include('ges.nav.navigation')
            </div>
        </div>
    @endcan

    <div class="sidebar-item">
        <button type="button" class="menu-btn" onclick="toggleSubmenu(this)">
            <span class="menu-icon-wrapper">
                <i class='bx bx-user menu-icon'></i>
                <span>{{ __('word.users') }}</span>
            </span>
            <i class='bx bx-chevron-down dropdown-icon'></i>
        </button>
        <div class="sub-menu">
            @include('user.nav.navigation')
        </div>
    </div>

    <div class="sidebar-item">
        <button type="button" class="menu-btn" onclick="toggleSubmenu(this)">
            <span class="menu-icon-wrapper">
                <i class='bx bx-shield menu-icon'></i>
                <span>{{ __('word.roles') }}</span>
            </span>
            <i class='bx bx-chevron-down dropdown-icon'></i>
        </button>
        <div class="sub-menu">
            @include('role.nav.navigation')
        </div>
    </div>

    @can('tables-edit')
        <div class="sidebar-item">
            <a href="{{ route('tables.all', 'show') }}" class="direct-link">
                <i class='bx bx-table menu-icon'></i>
                <span>{{ __('word.tables') }}</span>
            </a>
        </div>
    @endcan
</div>

<script>
    // Get menu identifier from button text
    function getMenuId(button) {
        return button.querySelector('.menu-icon-wrapper span').textContent.trim();
    }

    // Save open menus to localStorage
    function saveMenuState() {
        const openMenus = [];
        document.querySelectorAll('.sub-menu.open').forEach(menu => {
            const button = menu.previousElementSibling;
            openMenus.push(getMenuId(button));
        });
        localStorage.setItem('sidebarOpenMenus', JSON.stringify(openMenus));
    }

    // Restore menu state from localStorage
    function restoreMenuState() {
        const savedMenus = localStorage.getItem('sidebarOpenMenus');
        if (savedMenus) {
            const openMenus = JSON.parse(savedMenus);
            document.querySelectorAll('.menu-btn').forEach(button => {
                const menuId = getMenuId(button);
                if (openMenus.includes(menuId)) {
                    const submenu = button.nextElementSibling;
                    const dropdownIcon = button.querySelector('.dropdown-icon');
                    submenu.classList.add('open');
                    dropdownIcon.classList.add('rotate');
                    button.classList.add('active');
                }
            });
        }
    }

    function toggleSubmenu(button) {
        // Get the submenu
        const submenu = button.nextElementSibling;
        const dropdownIcon = button.querySelector('.dropdown-icon');

        // Toggle current submenu
        submenu.classList.toggle('open');
        dropdownIcon.classList.toggle('rotate');
        button.classList.toggle('active');

        // Save state to localStorage
        saveMenuState();
    }

    // Restore menu state immediately (script is at end of sidebar, so elements exist)
    restoreMenuState();

    // Re-enable transitions after restoration
    setTimeout(() => {
        const preloadStyle = document.getElementById('submenu-preload');
        if (preloadStyle) preloadStyle.remove();
    }, 50);

    // Optional: Close submenu when clicking outside
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebarmenu');
        if (sidebar && !sidebar.contains(event.target)) {
            document.querySelectorAll('.sub-menu.open').forEach(menu => {
                menu.classList.remove('open');
                menu.previousElementSibling.querySelector('.dropdown-icon').classList.remove('rotate');
                menu.previousElementSibling.classList.remove('active');
            });
            saveMenuState();
        }
    });
</script>
