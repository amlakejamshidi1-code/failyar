(function () {
    'use strict';

    var root = document.documentElement;
    var shell = document.getElementById('app-shell');
    var sidebar = document.getElementById('app-sidebar');
    var main = document.querySelector('.app-main');
    var scrim = document.querySelector('[data-drawer-close]');
    var openButton = document.querySelector('[data-drawer-open]');
    var toggleButton = document.querySelector('[data-sidebar-toggle]');
    var toggleLabel = document.querySelector('[data-sidebar-toggle-label]');
    var mobileQuery = window.matchMedia('(max-width: 767px)');
    var lastFocused = null;

    if (!shell || !sidebar) {
        return;
    }

    function isMobile() {
        return mobileQuery.matches;
    }

    function isCollapsed() {
        return root.classList.contains('sidebar-collapsed');
    }

    function storeCollapsed(collapsed) {
        try {
            window.localStorage.setItem('crm.sidebar.collapsed', collapsed ? '1' : '0');
        } catch (error) {
            /* ذخیره‌سازی ممکن نیست؛ فقط وضعیت همین صفحه تغییر می‌کند. */
        }
    }

    function refreshToggleState() {
        var mobile = isMobile();
        var drawerOpen = shell.classList.contains('drawer-open');

        if (toggleButton) {
            if (mobile) {
                toggleButton.setAttribute('aria-expanded', String(drawerOpen));
                toggleButton.setAttribute('aria-label', drawerOpen ? 'بستن منو' : 'باز کردن منو');
            } else {
                toggleButton.setAttribute('aria-expanded', String(!isCollapsed()));
                toggleButton.setAttribute('aria-label', isCollapsed() ? 'باز کردن منو' : 'جمع کردن منو');
            }
        }

        if (openButton) {
            openButton.setAttribute('aria-expanded', String(mobile ? drawerOpen : false));
            openButton.setAttribute('aria-label', drawerOpen ? 'بستن منو' : 'باز کردن منو');
        }

        if (toggleButton && toggleLabel) {
            toggleLabel.textContent = toggleButton.getAttribute('aria-label');
        }
    }

    function syncDrawerAccessibility() {
        if (isMobile() && !shell.classList.contains('drawer-open')) {
            sidebar.inert = true;
            sidebar.setAttribute('aria-hidden', 'true');
            return;
        }

        sidebar.inert = false;
        sidebar.removeAttribute('aria-hidden');
    }

    function setCollapsed(collapsed) {
        root.classList.toggle('sidebar-collapsed', collapsed);
        storeCollapsed(collapsed);
        refreshToggleState();
    }

    function focusableInSidebar() {
        return Array.prototype.filter.call(
            sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])'),
            function (element) {
                return element.offsetParent !== null;
            }
        );
    }

    function openDrawer() {
        if (!isMobile() || shell.classList.contains('drawer-open')) {
            return;
        }

        lastFocused = document.activeElement;
        shell.classList.add('drawer-open');
        document.body.classList.add('has-drawer-open');
        scrim.hidden = false;
        sidebar.setAttribute('role', 'dialog');
        sidebar.setAttribute('aria-modal', 'true');

        if (main) {
            main.inert = true;
        }

        syncDrawerAccessibility();
        refreshToggleState();

        var first = focusableInSidebar()[0];
        if (first) {
            first.focus();
        }
    }

    function closeDrawer() {
        if (!shell.classList.contains('drawer-open')) {
            return;
        }

        shell.classList.remove('drawer-open');
        document.body.classList.remove('has-drawer-open');
        scrim.hidden = true;
        sidebar.removeAttribute('role');
        sidebar.removeAttribute('aria-modal');

        if (main) {
            main.inert = false;
        }

        syncDrawerAccessibility();
        refreshToggleState();

        if (
            lastFocused
            && lastFocused !== document.body
            && lastFocused !== document.documentElement
            && typeof lastFocused.focus === 'function'
        ) {
            lastFocused.focus();
        } else if (openButton) {
            openButton.focus();
        }
    }

    if (openButton) {
        openButton.addEventListener('click', openDrawer);
    }

    if (scrim) {
        scrim.addEventListener('click', closeDrawer);
    }

    if (toggleButton) {
        toggleButton.addEventListener('click', function () {
            if (isMobile()) {
                closeDrawer();
            } else {
                setCollapsed(!isCollapsed());
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (!shell.classList.contains('drawer-open')) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeDrawer();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        var focusable = focusableInSidebar();
        if (focusable.length === 0) {
            return;
        }

        var first = focusable[0];
        var last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    function handleBreakpointChange(event) {
        if (!event.matches) {
            closeDrawer();
        }

        syncDrawerAccessibility();
        refreshToggleState();
    }

    if (typeof mobileQuery.addEventListener === 'function') {
        mobileQuery.addEventListener('change', handleBreakpointChange);
    } else if (typeof mobileQuery.addListener === 'function') {
        mobileQuery.addListener(handleBreakpointChange);
    }

    syncDrawerAccessibility();
    refreshToggleState();
})();
