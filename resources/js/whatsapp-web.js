const statuses = {
    checking: 'Checking WhatsApp connection…',
    idle: 'Link the academy’s WhatsApp number to start sending.',
    unlinked: 'Ask an academy administrator to link WhatsApp in Academy Settings.',
    starting: 'Opening WhatsApp Web…',
    scan: 'Ready to scan.',
    closing: 'Disconnecting WhatsApp…',
    failed: 'Could not connect. Check the bridge and try linking again.',
    offline: 'The WhatsApp bridge is unavailable.',
    disabled: 'The WhatsApp bridge is disabled.',
};

const failures = {
    browser: 'The bridge could not start Chrome. Check the Chrome installation and restart the bridge.',
    web: 'WhatsApp Web did not load the pairing screen. Check the bridge computer’s internet connection and try again.',
    sender: 'The bridge could not read the linked phone number. Remove the device on your phone and link it again.',
    authorization: 'WhatsApp could not restore the link. Try linking the device again.',
};

export function whatsappWeb() {
    return {
        state: 'checking',
        link: '',
        number: '',
        qr: '',
        reason: '',
        submitting: false,
        stopped: false,
        timer: null,

        get statusText() {
            if (this.state === 'failed') return failures[this.reason] ?? statuses.failed;
            return this.state === 'ready'
                ? `Linked as ${this.number}`
                : statuses[this.state] ?? statuses.offline;
        },

        init() {
            this.refresh();
        },

        destroy() {
            this.stopped = true;
            clearTimeout(this.timer);
        },

        submit(event) {
            if (this.submitting) event.preventDefault();
            this.submitting = true;
        },

        async refresh() {
            try {
                const response = await fetch(this.$el.dataset.statusUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    signal: AbortSignal.timeout(5000),
                });
                if (!response.ok) throw new Error('Status unavailable');
                const status = await response.json();
                this.link = status.state === 'ready' ? status.link : '';
                this.number = status.state === 'ready' ? status.number : '';
                this.reason = status.state === 'failed' ? status.reason : '';
                this.qr = status.state === 'scan' && /^data:image\/png;base64,[A-Za-z0-9+/=]+$/.test(status.qr)
                    ? status.qr : '';
                this.state = status.state;
            } catch {
                this.state = 'offline';
                this.link = '';
                this.qr = '';
            } finally {
                const pairing = this.state === 'starting' || this.state === 'scan';
                if (!this.stopped) this.timer = setTimeout(() => this.refresh(), pairing ? 2000 : 4000);
            }
        },
    };
}
