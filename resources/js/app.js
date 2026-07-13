import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.data('appLayout', () => ({
        sidebarOpen: false,
        sidebarCollapsed: false,
        isDesktop: window.innerWidth >= 1024,

        init() {
            this.sidebarCollapsed = window.localStorage.getItem('layout:sidebar-collapsed') === '1';
            this.syncSidebarMode();

            window.addEventListener('resize', () => {
                this.syncSidebarMode();
            });
        },

        syncSidebarMode() {
            this.isDesktop = window.innerWidth >= 1024;

            if (this.isDesktop) {
                this.sidebarOpen = true;
                return;
            }

            this.sidebarOpen = false;
        },

        toggleSidebar() {
            if (this.isDesktop) {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                window.localStorage.setItem('layout:sidebar-collapsed', this.sidebarCollapsed ? '1' : '0');
                return;
            }

            this.sidebarOpen = !this.sidebarOpen;
        },

        closeSidebar() {
            if (!this.isDesktop) {
                this.sidebarOpen = false;
            }
        },

        get showSidebarLabels() {
            return !this.isDesktop || !this.sidebarCollapsed;
        },
    }));
});

Alpine.start();
