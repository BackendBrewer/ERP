const basic = '@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
const extended = '^{}\\[~]|€\f';

export function smsComposer(audience, channel, initial = []) {
    let request;
    return {
        audience, channel, q: '', classId: '', sectionId: '', groupId: '',
        statusMonth: '', selectingAll: false, matched: 0, rows: [], page: 1, hasMore: false, loading: false, error: '', selectionError: '',
        selected: initial.map(String), message: '', templateText: '', urdu: false,
        init() {
            this.$nextTick(() => { this.message = this.$refs.message.value; });
            if (this.isRoster) this.loadRoster();
        },
        get isRoster() {
            return this.channel === 'sms' && ['active_roster', 'pass_out', 'struck_off'].includes(this.audience);
        },
        get pageSelected() {
            return this.rows.length > 0 && this.rows.every(row => this.selected.includes(String(row.id)));
        },
        switchAudience() {
            request?.abort();
            this.selected = [];
            this.rows = [];
            this.statusMonth = this.error = this.selectionError = this.q = this.classId = this.sectionId = this.groupId = '';
            if (this.isRoster) this.loadRoster();
        },
        get needsAttendanceDate() {
            const template = this.$root.elements.template_id?.selectedOptions[0]?.dataset.body ?? '';
            return this.channel === 'sms' && /\{\{\s*(time|date)\s*\}\}/.test(this.message.trim() ? this.message : template);
        },
        useTemplate(option) {
            if (this.message.trim() && this.message !== this.templateText) return;
            this.templateText = option?.dataset.body ?? '';
            this.$refs.message.value = this.message = this.templateText;
        },
        choose(id, event) {
            id = String(id);
            this.selectionError = '';
            if (!event.target.checked) {
                this.selected = this.selected.filter(value => value !== id);
            } else if (this.selected.length < 250) {
                this.selected = [...this.selected, id];
            } else {
                this.selectionError = 'The 250-recipient limit has been reached.';
                event.target.checked = false;
            }
        },
        togglePage() {
            const ids = this.rows.map(row => String(row.id));
            this.selectionError = '';
            if (this.pageSelected) {
                this.selected = this.selected.filter(id => !ids.includes(id));
            } else {
                const wanted = [...new Set([...this.selected, ...ids])];
                if (wanted.length > 250) {
                    this.selectionError = 'Selecting this page would exceed 250. Deselect students or select individual rows.';
                    return;
                }
                this.selected = wanted;
            }
        },
        rosterQuery(extra = {}) {
            return new URLSearchParams({ audience: this.audience, q: this.q, class_id: this.classId, section_id: this.sectionId, group_id: this.groupId, status_month: this.statusMonth, ...extra });
        },
        async selectMatching() {
            if (this.selectingAll || !this.matched || this.matched > 250) return;
            const filters = this.rosterQuery().toString();
            this.selectingAll = true;
            this.selectionError = '';
            try {
                const response = await fetch(this.$root.dataset.rosterUrl + '?' + this.rosterQuery({ all: 1 }), { headers: { Accept: 'application/json' } });
                if (!this.isRoster || filters !== this.rosterQuery().toString()) return;
                if (response.status === 422) {
                    this.selectionError = 'More than 250 students match. Narrow the filters and try again.';
                    return;
                }
                if (!response.ok) throw new Error('Roster unavailable');
                const wanted = [...new Set([...this.selected, ...(await response.json()).ids.map(String)])];
                if (!this.isRoster || filters !== this.rosterQuery().toString()) return;
                if (wanted.length > 250) {
                    this.selectionError = 'These matches plus your current selection exceed 250. Clear the selection or narrow the filters.';
                    return;
                }
                this.selected = wanted;
            } catch {
                this.selectionError = 'Could not select all matches. Please try again.';
            } finally {
                this.selectingAll = false;
            }
        },
        async loadRoster(page = 1) {
            if (!this.isRoster) return;
            request?.abort();
            const pending = new AbortController();
            request = pending;
            this.loading = true;
            this.error = '';
            this.rows = [];
            this.matched = 0;
            const query = this.rosterQuery({ page });
            try {
                const response = await fetch(this.$root.dataset.rosterUrl + '?' + query, { signal: pending.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Roster unavailable');
                const result = await response.json();
                if (request !== pending) return;
                this.rows = result.data;
                this.matched = result.total;
                this.page = result.current_page;
                this.hasMore = Boolean(result.next_page_url);
            } catch (error) {
                if (request === pending && error.name !== 'AbortError') this.error = 'Could not load the student list. Refresh the page and try again.';
            } finally {
                if (request === pending) this.loading = false;
            }
        },
        get lengthLabel() {
            const chars = [...this.message];
            const gsm = chars.every(char => basic.includes(char) || extended.includes(char));
            const units = chars.map(char => gsm ? (extended.includes(char) ? 2 : 1) : char.length);
            const size = units.reduce((total, value) => total + value, 0);
            const single = gsm ? 160 : 70;
            const limit = size <= single ? single : (gsm ? 153 : 67);
            let count = size ? 1 : 0;
            let used = 0;
            for (const width of units) {
                if (used + width > limit) { count++; used = 0; }
                used += width;
            }
            return count + (count === 1 ? ' SMS part' : ' SMS parts') + ' (estimated)';
        },
    };
}
