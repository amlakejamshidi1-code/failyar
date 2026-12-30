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

    /* ==========================================================================
     * زنگ اعلان‌های سرصفحه
     *
     * فهرست تازه از `/notifications/latest` خوانده می‌شود؛ نشان ناخوانده
     * از همان پاسخ به‌روز می‌شود. اگر درخواست شکست بخورد، همان شمارش
     * سرور در HTML می‌ماند و چیزی خراب نمی‌شود.
     * ========================================================================== */
    var bell = document.querySelector('[data-notification-bell]');
    var bellToggle = document.querySelector('[data-notification-toggle]');
    var bellPanel = document.querySelector('[data-notification-panel]');
    var bellBadge = document.querySelector('[data-notification-badge]');
    var bellList = document.querySelector('[data-notification-list]');
    var bellReadAll = document.querySelector('[data-notification-read-all]');
    var latestUrl = bell ? bell.getAttribute('data-notifications-url') : null;
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    function setBadge(count) {
        if (!bellBadge) {
            return;
        }

        if (count > 0) {
            bellBadge.textContent = count > 99 ? '99+' : String(count);
            bellBadge.hidden = false;
        } else {
            bellBadge.textContent = '';
            bellBadge.hidden = true;
        }

        if (bellToggle) {
            bellToggle.setAttribute('aria-label', count > 0 ? 'اعلان‌ها، ' + count + ' ناخوانده' : 'اعلان‌ها');
        }
    }

    function renderNotificationItem(item) {
        var row = document.createElement('div');
        row.className = 'notification-entry' + (item.unread ? ' notification-entry--unread' : '');

        var title = document.createElement('p');
        title.className = 'notification-entry__title';
        title.textContent = item.title;
        row.appendChild(title);

        var body = document.createElement('p');
        body.className = 'notification-entry__text';
        body.textContent = item.body;
        row.appendChild(body);

        var meta = document.createElement('div');
        meta.className = 'notification-entry__meta';

        var type = document.createElement('span');
        type.className = 'notification-entry__type';
        type.textContent = item.type_label;
        meta.appendChild(type);

        if (item.link) {
            var link = document.createElement('a');
            link.className = 'notification-entry__link';
            link.href = item.link;
            link.textContent = 'مشاهده';
            meta.appendChild(link);
        }

        var readButton = document.createElement('button');
        readButton.type = 'button';
        readButton.className = 'notification-entry__action';
        readButton.textContent = item.unread ? 'خوانده شد' : 'خوانده‌شده';
        readButton.disabled = !item.unread;
        readButton.addEventListener('click', function () {
            markRead(item.id, function () {
                row.classList.remove('notification-entry--unread');
                readButton.textContent = 'خوانده‌شده';
                readButton.disabled = true;
                refreshBell();
            });
        });
        meta.appendChild(readButton);

        row.appendChild(meta);
        return row;
    }

    function renderList(items) {
        if (!bellList) {
            return;
        }

        bellList.textContent = '';

        if (!items || items.length === 0) {
            var empty = document.createElement('p');
            empty.className = 'notification-panel__empty';
            empty.textContent = 'اعلانی ندارید.';
            bellList.appendChild(empty);
            return;
        }

        items.forEach(function (item) {
            bellList.appendChild(renderNotificationItem(item));
        });
    }

    function refreshBell() {
        if (!latestUrl) {
            return;
        }

        window.fetch(latestUrl, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('notification fetch failed');
                }
                return response.json();
            })
            .then(function (payload) {
                setBadge(payload.unread_count || 0);
                renderList(payload.items || []);
            })
            .catch(function () {
                /* شمارش سرور در HTML باقی می‌ماند؛ خطا به کاربر نشان داده نمی‌شود. */
            });
    }

    function markRead(id, done) {
        if (!bell || !csrfToken) {
            return;
        }

        window.fetch(bell.getAttribute('data-notification-read-url').replace('__ID__', String(id)), {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({}),
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('notification read failed');
                }
                if (done) {
                    done();
                }
            })
            .catch(function () {
                /* شکست شبکه وضعیت خوانده‌نشده را تغییر نمی‌دهد. */
            });
    }

    function openBell() {
        if (!bellPanel || !bellToggle) {
            return;
        }

        bellPanel.hidden = false;
        bellToggle.setAttribute('aria-expanded', 'true');
        refreshBell();
    }

    function closeBell() {
        if (!bellPanel || !bellToggle) {
            return;
        }

        bellPanel.hidden = true;
        bellToggle.setAttribute('aria-expanded', 'false');
    }

    if (bell && bellToggle && bellPanel) {
        bellToggle.addEventListener('click', function (event) {
            event.preventDefault();
            if (bellPanel.hidden) {
                openBell();
            } else {
                closeBell();
            }
        });

        document.addEventListener('click', function (event) {
            if (bellPanel.hidden) {
                return;
            }
            if (!bell.contains(event.target)) {
                closeBell();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !bellPanel.hidden) {
                closeBell();
                bellToggle.focus();
            }
        });

        if (bellReadAll) {
            bellReadAll.addEventListener('click', function () {
                var readAllUrl = bell.getAttribute('data-notification-read-all-url');
                if (!readAllUrl || !csrfToken) {
                    return;
                }

                window.fetch(readAllUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('notification read-all failed');
                        }
                        setBadge(0);
                        refreshBell();
                    })
                    .catch(function () {
                        /* وضعیت ناخوانده دست‌نخورده می‌ماند. */
                    });
            });
        }
    }
})();
