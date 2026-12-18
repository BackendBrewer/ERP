

import Alpine from 'alpinejs';
import { smsComposer } from './sms-composer';
import { whatsappWeb } from './whatsapp-web';

Alpine.data('smsComposer', smsComposer);
Alpine.data('whatsappWeb', whatsappWeb);
import { initAttendanceQrScanner } from './attendance-qr';

const attendanceQr = document.querySelector('[data-attendance-qr]');
if (attendanceQr) initAttendanceQrScanner(attendanceQr);

const faceAttendance = document.querySelector('[data-face-attendance]');
if (faceAttendance) {
    import('./face-attendance').then(({ initFaceAttendance }) => initFaceAttendance(faceAttendance)).catch(() => {
        faceAttendance.querySelector('[data-face-status]').textContent = 'Face check-in could not load. Use the manual attendance sheet.';
    });
}

window.Alpine = Alpine;

Alpine.data('dashboardShell', () => ({
    sidebarCollapsed: document.documentElement.hasAttribute('data-sidebar-collapsed'),

    isDark: document.documentElement.classList.contains('dark'),

    toggleTheme() {
        this.isDark = !this.isDark;
        document.documentElement.classList.toggle('dark', this.isDark);
        try {
            localStorage.setItem('erp-theme', this.isDark ? 'dark' : 'light');
        } catch {
            // Keep the choice for this page when storage is unavailable.
        }
    },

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

Alpine.data('awardMarks', () => ({
    pack(event) {
        const fields = event.formData;
        const rows = { marks: {}, excluded: {} };

        for (const [field, value] of [...fields]) {
            const match = field.match(/^(marks|excluded)\[(\d+)\]$/);
            if (!match) continue;

            const [, kind, student] = match;
            rows[kind][student] = value === '' ? null : value;
            fields.delete(field);
        }

        fields.set('award_rows', JSON.stringify(rows));
    },
}));

Alpine.start();
