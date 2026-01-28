let sidebarScrollTop = 0;

function getSidebar() {
    return document.querySelector('.fi-sidebar-nav');
}

function saveSidebarScroll() {
    const sidebar = getSidebar();
    if (sidebar) {
        sidebarScrollTop = sidebar.scrollTop;
        sessionStorage.setItem('sidebarScrollTop', sidebarScrollTop);
    }
}

function restoreSidebarScroll() {
    const saved = sessionStorage.getItem('sidebarScrollTop');
    if (saved) {
        sidebarScrollTop = parseInt(saved);
    }

    const sidebar = getSidebar();
    if (sidebar && sidebarScrollTop > 0) {
        sidebar.scrollTop = sidebarScrollTop;
    }
}

// Save earlier in the navigation cycle
document.addEventListener('livewire:navigating', saveSidebarScroll);

// Restore with single requestAnimationFrame instead of double
document.addEventListener('livewire:navigated', () => {
    requestAnimationFrame(restoreSidebarScroll);
});
