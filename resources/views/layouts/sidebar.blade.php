<style>
    /* Custom Scrollbar */
    #sidebarmenu::-webkit-scrollbar {
        width: 6px;
    }

    #sidebarmenu::-webkit-scrollbar-track {
        background: rgba(0, 0, 0, 0.1);
        border-radius: 10px;
    }

    #sidebarmenu::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.3);
        border-radius: 10px;
        transition: background 0.3s ease;
    }

    #sidebarmenu::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.5);
    }

    /* Logo Container */
    .sidebar-logo {
        padding: 1.5rem 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        margin-bottom: 1rem;
    }

    /* Menu Items */
    .sidebar-item {
        margin-bottom: 0.5rem;
        padding: 0 0.75rem;
    }

    .sidebar-item .menu-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        padding: 0.875rem 1rem;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 500;
        font-size: 0.938rem;
        border-radius: 0.75rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        background: transparent;
        position: relative;
        overflow: hidden;
    }

    .sidebar-item .menu-btn::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 3px;
        background: linear-gradient(to bottom, #3b82f6, #8b5cf6);
        transform: scaleY(0);
        transition: transform 0.3s ease;
    }

    .sidebar-item .menu-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        transform: translateX(4px);
    }

    .sidebar-item .menu-btn:hover::before {
        transform: scaleY(1);
    }

    .sidebar-item .menu-btn.active {
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(139, 92, 246, 0.2));
        color: #fff;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }

    .sidebar-item .menu-btn.active::before {
        transform: scaleY(1);
    }

    /* Menu Icons */
    .menu-icon-wrapper {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .menu-icon {
        font-size: 1.25rem;
        transition: transform 0.3s ease;
    }

    .sidebar-item .menu-btn:hover .menu-icon {
        transform: scale(1.1);
    }

    /* Dropdown Icon */
    .dropdown-icon {
        font-size: 1.125rem;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .dropdown-icon.rotate {
        transform: rotate(180deg);
    }

    /* Submenu */
    .sub-menu {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        margin-top: 0.5rem;
        padding-left: 0rem;
    }

    .sub-menu.open {
        max-height: 1000px;
    }

    .sub-menu a {
        display: block;
        padding: 0.5rem 0.75rem;
        color: rgba(255, 255, 255, 0.75);
        font-size: 0.85rem;
        border-radius: 0.5rem;
        transition: all 0.2s ease;
        margin-bottom: 0.25rem;
        position: relative;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sub-menu a:hover {
        background: rgba(255, 255, 255, 0.08);
        color: #fff;
    }

    /* Direct Link Item (like Tables) */
    .sidebar-item .direct-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        width: 100%;
        padding: 0.875rem 1rem;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 500;
        font-size: 0.938rem;
        border-radius: 0.75rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background: transparent;
        position: relative;
        overflow: hidden;
    }

    .sidebar-item .direct-link::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 3px;
        background: linear-gradient(to bottom, #3b82f6, #8b5cf6);
        transform: scaleY(0);
        transition: transform 0.3s ease;
    }

    .sidebar-item .direct-link:hover {
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        transform: translateX(4px);
    }

    .sidebar-item .direct-link:hover::before {
        transform: scaleY(1);
    }

    .sidebar-item .direct-link:hover .menu-icon {
        transform: scale(1.1);
    }

    .sub-menu a {
        font-size: 0.75rem;
        line-height: 1.3;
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
