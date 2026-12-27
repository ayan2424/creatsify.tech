(function() {
    const base = document.currentScript.dataset.adminBase;
    // Sidebar Controls (Collapsible Desktop Rail + Mobile Off-Canvas Drawer)
    const sidebar = document.getElementById('adminSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const mobileToggleBtn = document.getElementById('sidebarMobileToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');
    const backdrop = document.getElementById('adminSidebarBackdrop');

    function isDesktop() {
        return window.innerWidth > 1024;
    }

    function toggleDesktopSidebar() {
        const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
        localStorage.setItem('creatsify-admin-sidebar-collapsed', isCollapsed ? 'true' : 'false');
        if (tooltipEl) tooltipEl.classList.remove('visible');
    }

    const workspace = document.querySelector('.admin-main');
    const mobile = window.matchMedia('(max-width: 1024px)');
    function syncNavigation() {
        const open = mobile.matches && sidebar.classList.contains('open');
        sidebar.inert = mobile.matches && !open;
        workspace.inert = open;
        mobileToggleBtn.setAttribute('aria-expanded', String(open));
    }
    mobile.addEventListener('change', closeMobileSidebar);
    syncNavigation();

    function openMobileSidebar() {
        if (sidebar) sidebar.classList.add('open');
        if (backdrop) backdrop.classList.add('active');
        document.body.classList.add('sidebar-locked');
        syncNavigation();
        closeBtn.focus();
    }

    function closeMobileSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('active');
        document.body.classList.remove('sidebar-locked');
        const restore = sidebar.contains(document.activeElement);
        syncNavigation();
        if (restore && mobile.matches) mobileToggleBtn.focus();
    }

    // Desktop toggle button inside Sidebar Brand
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (isDesktop()) {
                toggleDesktopSidebar();
            } else {
                closeMobileSidebar();
            }
        });
    }

    // Mobile-only toggle button inside Topbar
    if (mobileToggleBtn) {
        mobileToggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            openMobileSidebar();
        });
    }

    if (closeBtn) closeBtn.addEventListener('click', closeMobileSidebar);
    if (backdrop) backdrop.addEventListener('click', closeMobileSidebar);

    // Auto-close drawer on mobile when clicking a navigation link
    if (sidebar) {
        sidebar.querySelectorAll('.nav-link, .btn-quick-action').forEach(link => {
            link.addEventListener('click', function() {
                if (!isDesktop()) {
                    closeMobileSidebar();
                }
            });
        });
    }

    // Floating Tooltip for Collapsed Sidebar
    const tooltipEl = document.createElement('div');
    tooltipEl.className = 'sidebar-floating-tooltip';
    document.body.appendChild(tooltipEl);

    if (sidebar) {
        sidebar.querySelectorAll('.sidebar-menu .nav-link').forEach(link => {
            link.addEventListener('mouseenter', function() {
                if (!document.documentElement.classList.contains('sidebar-collapsed') || !isDesktop()) return;
                const title = this.getAttribute('data-title') || this.getAttribute('title');
                if (!title) return;
                tooltipEl.textContent = title;
                const rect = this.getBoundingClientRect();
                tooltipEl.style.top = (rect.top + rect.height / 2) + 'px';
                tooltipEl.style.left = (rect.right + 12) + 'px';
                tooltipEl.classList.add('visible');
            });
            link.addEventListener('mouseleave', function() {
                tooltipEl.classList.remove('visible');
            });
        });
    }

    // Mobile Search Controls
    const mobileSearchToggle = document.getElementById('mobileSearchToggle');
    const mobileSearchBar = document.getElementById('mobileSearchBar');
    const mobileSearchClose = document.getElementById('mobileSearchClose');
    const mobileSearchInput = document.getElementById('adminMobileSearchInput');

    if (mobileSearchToggle && mobileSearchBar) {
        mobileSearchToggle.addEventListener('click', function() {
            mobileSearchBar.classList.toggle('active');
            if (mobileSearchBar.classList.contains('active') && mobileSearchInput) {
                setTimeout(() => mobileSearchInput.focus(), 100);
            }
        });
    }

    if (mobileSearchClose && mobileSearchBar) {
        mobileSearchClose.addEventListener('click', function() {
            mobileSearchBar.classList.remove('active');
        });
    }

    // Global Keyboard Shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl+K / Cmd+K for search
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (window.innerWidth <= 900) {
                if (mobileSearchBar) {
                    mobileSearchBar.classList.add('active');
                    if (mobileSearchInput) mobileSearchInput.focus();
                }
            } else {
                const s = document.getElementById('adminGlobalSearch');
                if (s) s.focus();
            }
        }
        // Ctrl+B / Cmd+B for sidebar toggle
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
            e.preventDefault();
            if (isDesktop()) {
                toggleDesktopSidebar();
            } else {
                if (sidebar && sidebar.classList.contains('open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
            }
        }
        // ESC to close drawer & search
        if (e.key === 'Escape') {
            closeMobileSidebar();
            if (mobileSearchBar) mobileSearchBar.classList.remove('active');
        }
    });

    // Fast Executive Quick-Jump Search Handler
    function executeDeskSearch(query) {
        const q = (query || '').trim().toLowerCase();
        if (!q) return;
        const routes = {
            'chat': base + '/chat',
            'client': base + '/crm/clients',
            'ticket': base + '/crm/tickets',
            'note': base + '/crm/notes',
            'delivery': base + '/agency-projects',
            'inquir': base + '/inquiries',
            'lead': base + '/inquiries',
            'project': base + '/projects',
            'product': base + '/projects',
            'post': base + '/posts',
            'blog': base + '/posts',
            'service': base + '/services',
            'package': base + '/packages',
            'pric': base + '/packages',
            'review': base + '/reviews',
            'feedback': base + '/reviews',
            'media': base + '/media',
            'asset': base + '/media',
            'user': base + '/users',
            'role': base + '/users',
            'setting': base + '/settings',
            'smtp': base + '/settings?tab=mail',
            'mail': base + '/settings?tab=mail',
            'theme': base + '/settings?tab=appearance',
            'color': base + '/settings?tab=appearance',
            'whatsapp': base + '/whatsapp',
            'sms': base + '/sms',
            'section': base + '/sections',
            'home': base + '/sections',
            'log': base + '/audit-logs',
            'audit': base + '/audit-logs'
        };
        for (const [key, dest] of Object.entries(routes)) {
            if (q.includes(key)) {
                window.location.href = dest;
                return;
            }
        }
        window.location.href = base + '/audit-logs?search=' + encodeURIComponent(q);
    }

    const deskGlobalSearch = document.getElementById('adminGlobalSearch');
    if (deskGlobalSearch) {
        deskGlobalSearch.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                executeDeskSearch(this.value);
            }
        });
    }
    if (mobileSearchInput) {
        mobileSearchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                executeDeskSearch(this.value);
            }
        });
    }

    // Theme Toggle Controller (Light / Dark Mode)
    const admThemeToggleBtn = document.getElementById('admThemeToggleBtn');
    if (admThemeToggleBtn) {
        admThemeToggleBtn.addEventListener('click', function() {
            const cur = document.documentElement.dataset.theme === 'light' ? 'light' : 'dark';
            const next = cur === 'light' ? 'dark' : 'light';
            document.documentElement.dataset.theme = next;
            try {
                localStorage.setItem('creatsify-admin-theme', next);
            } catch(e) {}
        });
    }

    // Interactive Notification Center Dropdown
    const admNotifBtn = document.getElementById('admNotifBtn');
    const admNotifWrap = document.getElementById('admNotifWrap');
    if (admNotifBtn && admNotifWrap) {
        admNotifBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = admNotifWrap.classList.toggle('is-open');
            this.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function(e) {
            if (!admNotifWrap.contains(e.target)) {
                admNotifWrap.classList.remove('is-open');
                admNotifBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && admNotifWrap.classList.contains('is-open')) {
                admNotifBtn.focus();
                admNotifWrap.classList.remove('is-open');
                admNotifBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Live Desk Polling
    function pollSystem() {
        fetch(base + '/poll')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById('sideLiveChatBadge');
                    if (badge) {
                        if (data.unread_chat_messages > 0) {
                            badge.style.display = 'inline-block';
                            badge.textContent = data.unread_chat_messages + ' New';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                    const bellBadge = document.getElementById('topbarBellBadge');
                    if (bellBadge) {
                        const total = (data.new_inquiries || 0) + (data.unread_notifications || 0);
                        if (total > 0) {
                            bellBadge.textContent = total;
                            bellBadge.style.display = 'inline-flex';
                        } else {
                            bellBadge.style.display = 'none';
                        }
                    }
                }
            })
            .catch(() => {});
    }
    setInterval(function () { if (!document.hidden) pollSystem(); }, 20000);
})();
