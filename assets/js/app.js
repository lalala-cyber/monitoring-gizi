(() => {
    const storageKey = 'sg_sidebar_collapsed';
    const body = document.body;
    const sidebar = document.querySelector('.sidebar');
    if (!body || !sidebar) return;

    const isMobile = window.matchMedia('(max-width: 991.98px)');
    const toggleButtons = document.querySelectorAll('[data-action="toggle-sidebar"]');

    const setCollapsed = (collapsed, { persist } = {}) => {
        body.classList.toggle('sidebar-collapsed', collapsed);
        const shouldPersist = persist ?? !isMobile.matches;
        if (!shouldPersist) return;
        try {
            localStorage.setItem(storageKey, collapsed ? '1' : '0');
        } catch (_) {}
    };

    const getInitialCollapsed = () => {
        if (isMobile.matches) return true;
        try {
            const stored = localStorage.getItem(storageKey);
            if (stored === '1') return true;
            if (stored === '0') return false;
        } catch (_) {}
        return false;
    };

    setCollapsed(getInitialCollapsed(), { persist: !isMobile.matches });

    const toggle = () => {
        const collapsed = body.classList.contains('sidebar-collapsed');
        setCollapsed(!collapsed);
    };

    toggleButtons.forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            toggle();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (!isMobile.matches) return;
        if (body.classList.contains('sidebar-collapsed')) return;
        setCollapsed(true, { persist: false });
    });

    const onViewportChange = () => {
        if (isMobile.matches) {
            setCollapsed(true, { persist: false });
            return;
        }
        try {
            const stored = localStorage.getItem(storageKey);
            setCollapsed(stored === '1', { persist: true });
        } catch (_) {
            setCollapsed(false, { persist: true });
        }
    };

    if (typeof isMobile.addEventListener === 'function') {
        isMobile.addEventListener('change', onViewportChange);
    } else if (typeof isMobile.addListener === 'function') {
        isMobile.addListener(onViewportChange);
    }
})();

