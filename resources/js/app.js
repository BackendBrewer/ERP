

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('dashboardShell', () => ({
    sidebarCollapsed: document.documentElement.hasAttribute('data-sidebar-collapsed'),

    get sidebarToggleLabel() {
        return this.sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar';
    },

    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        document.documentElement.toggleAttribute('data-sidebar-collapsed', this.sidebarCollapsed);

        try {
            localStorage.setItem('erp-sidebar-collapsed', String(this.sidebarCollapsed));
        } catch {
            // The toggle still works for the current page without browser storage.
        }
    },
}));

Alpine.start();
