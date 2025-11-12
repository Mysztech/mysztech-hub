
let sidebarScrollTop = 0;

function getSidebar() {
    return document.querySelector('.fi-sidebar-nav');
}

function saveSidebarScroll() {
    const sidebar = getSidebar();
    if (sidebar) {
        sidebarScrollTop = sidebar.scrollTop;
        sessionStorage.setItem('sidebarScrollTop', sidebarScrollTop);
        console.log('Saved scroll:', sidebarScrollTop);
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
        console.log('Restored scroll:', sidebarScrollTop);
    }
}

document.addEventListener('livewire:navigate', saveSidebarScroll);

document.addEventListener('livewire:navigated', () => {
    requestAnimationFrame(() => {
        requestAnimationFrame(restoreSidebarScroll);
    });
});