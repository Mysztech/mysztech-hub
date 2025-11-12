(function() {
    let sidebarScrollTop = 0;
    let isNavigating = false;

    function getSidebar() {
        return document.querySelector('.fi-sidebar-nav');
    }

    function saveSidebarScroll() {
        const sidebar = getSidebar();
        if (sidebar) {
            sidebarScrollTop = sidebar.scrollTop;
            sessionStorage.setItem('sidebarScrollTop', sidebarScrollTop);
            isNavigating = true;
        }
    }

    function restoreSidebarScroll() {
        if (!isNavigating) return;

        const saved = sessionStorage.getItem('sidebarScrollTop');
        if (saved) {
            sidebarScrollTop = parseInt(saved);
        }

        const sidebar = getSidebar();
        if (sidebar && sidebarScrollTop > 0) {
            sidebar.style.scrollBehavior = 'auto';
            sidebar.scrollTop = sidebarScrollTop;
            
            requestAnimationFrame(() => {
                sidebar.style.scrollBehavior = '';
            });
        }
        
        isNavigating = false;
    }

    document.addEventListener('livewire:navigate', saveSidebarScroll);

    document.addEventListener('livewire:navigated', () => {
        restoreSidebarScroll();
    });

    restoreSidebarScroll();
})();