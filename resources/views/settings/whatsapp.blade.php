<section id="whatsapp" class="portal-panel mb-6 scroll-mt-4 space-y-4 p-6">
    <h2 class="text-lg font-bold">Academy WhatsApp</h2>
    <p class="text-sm">Link the WhatsApp number that staff will use to send messages from Communication.</p>
    @if(session('whatsapp_notice'))
        <p role="status">{{ session('whatsapp_notice') }}</p>
    @endif
    @if(! $whatsAppConfigured)
        <p>Configure the WhatsApp bridge to link the academy’s number.</p>
    @else
        <div class="space-y-4" x-data="whatsappWeb" data-status-url="{{ route('settings.academy.whatsapp.status', [], false) }}">
            <p role="status" x-text="statusText">Checking WhatsApp connection…</p>

            <form x-cloak x-show="['idle', 'failed'].includes(state)" method="POST" action="{{ route('settings.academy.whatsapp.connect') }}" @submit="submit($event)">
                @csrf
                <button class="portal-action portal-action-primary px-4 py-2" :disabled="submitting" type="submit">Link WhatsApp</button>
            </form>

            <template x-if="state === 'scan' && qr">
                <div class="space-y-3">
                    <p>On the phone you want to link, open <strong>WhatsApp → Linked devices → Link a device</strong>, then scan this QR code.</p>
                    <img :src="qr" width="320" height="320" class="max-w-full rounded-lg bg-white" alt="WhatsApp linked-device QR code">
                </div>
            </template>

            <form x-cloak x-show="['scan', 'ready'].includes(state)" method="POST" action="{{ route('settings.academy.whatsapp.disconnect') }}" @submit="submit($event)">
                @csrf
                <button class="portal-action portal-action-secondary px-4 py-2" :disabled="submitting" type="submit" x-text="state === 'ready' ? 'Unlink WhatsApp' : 'Cancel pairing'">Unlink WhatsApp</button>
            </form>
        </div>
    @endif
</section>
