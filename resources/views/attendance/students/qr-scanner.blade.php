<section class="portal-panel mb-6 p-6" data-attendance-qr aria-labelledby="attendance-qr-title">
    <h2 id="attendance-qr-title" class="text-lg font-semibold">Student ID card QR check-in</h2>
    <p class="mb-4 text-sm">Scan an ID card to check a student in for today. Use the six-digit Std. ID above if the card is unavailable.</p>

    <div data-qr-tools hidden>
        <div data-qr-camera-options class="mb-3 flex flex-wrap items-end gap-2">
            <label class="block w-full min-w-0 text-sm sm:w-64">Camera choice
                <select data-qr-camera-choice class="mt-1 block w-full text-sm">
                    <option value="environment">Default / rear camera</option>
                    <option value="user">Front camera</option>
                </select>
            </label>
            <button type="button" data-qr-start class="portal-action portal-action-primary px-4 py-2">Start camera</button>
            <button type="button" data-qr-stop class="portal-action portal-action-secondary px-4 py-2" hidden>Stop camera</button>
        </div>
        <p data-qr-camera-tip class="mb-3 text-sm text-gray-600"></p>
        <video data-qr-video aria-label="Student card camera preview" class="mb-3 w-full max-w-md rounded-lg bg-black" autoplay muted playsinline hidden></video>
        <div class="mb-3 grid gap-3 sm:grid-cols-2">
            <label class="block min-w-0 text-sm font-medium">
                Take a card photo
                <input type="file" data-qr-capture accept="image/*" capture="environment" class="mt-1 block w-full max-w-md text-sm">
            </label>
            <label class="block min-w-0 text-sm font-medium">
                Choose a saved card photo
                <input type="file" data-qr-photo accept="image/*" class="mt-1 block w-full max-w-md text-sm">
            </label>
        </div>
        <p class="mb-4 text-xs">Only the QR result is sent to the ERP, not the photo or camera video. This scanner does not identify faces.</p>
    </div>

    <p data-qr-status role="status" aria-atomic="true" class="mb-3 text-sm">{{ session('qr_success') }}</p>
    <p data-qr-error role="alert" class="mb-3 text-sm text-red-500">{{ $errors->first('card_qr') }}</p>

    <details>
        <summary class="cursor-pointer text-sm font-medium">Paste a card QR link instead</summary>
        <form data-qr-form action="{{ route('attendance.scan-card') }}" method="POST" class="mt-3 flex flex-wrap items-end gap-3">
            @csrf
            <label class="block min-w-0 text-sm">Card QR link
                <input name="card_qr" type="url" maxlength="512" autocomplete="off" required class="mt-1 block w-full" placeholder="https://...">
            </label>
            <button type="submit" class="portal-action portal-action-secondary px-4 py-2">Check in from link</button>
        </form>
    </details>
</section>
