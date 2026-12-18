export function initAttendanceQrScanner(panel) {
    const form = panel.querySelector('[data-qr-form]');
    const input = form.elements.card_qr;
    const video = panel.querySelector('[data-qr-video]');
    const start = panel.querySelector('[data-qr-start]');
    const stop = panel.querySelector('[data-qr-stop]');
    const photos = panel.querySelectorAll('[data-qr-photo], [data-qr-capture]');
    const cameraChoice = panel.querySelector('[data-qr-camera-choice]');
    const cameraOptions = panel.querySelector('[data-qr-camera-options]');
    const cameraTip = panel.querySelector('[data-qr-camera-tip]');
    const status = panel.querySelector('[data-qr-status]');
    const error = panel.querySelector('[data-qr-error]');
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    const media = navigator.mediaDevices;
    const hasCamera = Boolean(window.isSecureContext && media?.getUserMedia);
    const unavailable = window.isSecureContext
        ? 'Live camera is unavailable in this browser. Open the ERP directly in your browser, or use a card photo below.'
        : 'Live camera requires HTTPS or localhost. Open the HTTPS ERP link or use a card photo below.';
    let stream, frame, decoder;
    let generation = 0;
    let lastCard = '';
    let lastSeen = 0;
    let lastFrame = 0;
    let busy = false;

    const show = (message, failed = false) => {
        status.textContent = failed ? '' : message;
        error.textContent = failed ? message : '';
    };

    const getDecoder = async () => {
        decoder ??= (await import('jsqr')).default;
        return decoder;
    };

    const decode = (source, width, height, readQr) => {
        const scale = Math.min(1, 1100 / Math.max(width, height));
        canvas.width = Math.max(1, Math.round(width * scale));
        canvas.height = Math.max(1, Math.round(height * scale));
        context.drawImage(source, 0, 0, canvas.width, canvas.height);
        const { data } = context.getImageData(0, 0, canvas.width, canvas.height);
        return readQr(data, canvas.width, canvas.height)?.data;
    };

    const cameraError = error => {
        switch (error?.name) {
            case 'NotAllowedError':
            case 'PermissionDeniedError':
            case 'SecurityError':
                return 'Camera access was blocked. Allow Camera in this site’s browser settings and in your device settings, then try again. You can also use a card photo below.';
            case 'NotFoundError':
            case 'DevicesNotFoundError':
            case 'OverconstrainedError':
                return 'No usable camera was found. Connect a webcam or use a card photo.';
            case 'NotReadableError':
            case 'TrackStartError':
            case 'AbortError':
                return 'The camera could not open. Close other apps or tabs using it, then try again or use a card photo.';
            default:
                return 'Could not start the camera. Try a card photo or the six-digit Std. ID.';
        }
    };

    const openMedia = async () => {
        try {
            return await media.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: cameraChoice.value }, width: { ideal: 1280 } },
            });
        } catch (error) {
            if (!['OverconstrainedError', 'TypeError', 'NotFoundError'].includes(error?.name)) throw error;
            return media.getUserMedia({ audio: false, video: true });
        }
    };

    const readPhotoImage = async file => {
        if (typeof window.createImageBitmap === 'function') {
            try {
                const bitmap = await window.createImageBitmap(file);
                return { source: bitmap, width: bitmap.width, height: bitmap.height, release: () => bitmap.close() };
            } catch {
                // Fall through to the browser's ordinary image decoder.
            }
        }

        const url = URL.createObjectURL(file);
        try {
            const image = new Image();
            await new Promise((resolve, reject) => {
                image.onload = resolve;
                image.onerror = reject;
                image.src = url;
            });
            return { source: image, width: image.naturalWidth, height: image.naturalHeight, release: () => URL.revokeObjectURL(url) };
        } catch (error) {
            URL.revokeObjectURL(url);
            throw error;
        }
    };

    const endCamera = () => {
        generation++;
        cancelAnimationFrame(frame);
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
        video.hidden = true;
        start.hidden = false;
        stop.hidden = true;
    };

    const checkIn = async raw => {
        if (busy) return;
        const card = raw.trim();
        if (!/^https?:\/\//i.test(card) || card.length > 512) {
            show('This is not an ERP student card QR code.', true);
            return;
        }

        busy = true;
        show('Checking student card…');
        try {
            const body = new FormData(form);
            body.set('card_qr', card);
            const response = await fetch(form.action, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                redirect: 'error',
            });
            if ([401, 419].includes(response.status)) {
                show('Your session expired. Reload this page and sign in again.', true);
                return;
            }
            if (response.status === 403) {
                show('You do not have permission to check students in.', true);
                return;
            }
            if (response.status === 429) {
                show('Too many scans. Wait a minute before trying again.', true);
                return;
            }

            const result = await response.json();
            if (!response.ok) {
                show(result.errors?.card_qr?.[0] ?? 'Attendance was not confirmed. Please try again.', true);
                return;
            }

            input.value = '';
            show(result.message);
        } catch {
            show('Could not confirm attendance. Check your connection, then remove the card briefly and try again; repeat scans will not create duplicate records.', true);
        } finally {
            busy = false;
        }
    };

    form.addEventListener('submit', event => {
        event.preventDefault();
        void checkIn(input.value);
    });

    if (!context) return;
    panel.querySelector('[data-qr-tools]').hidden = false;
    cameraOptions.hidden = !hasCamera;
    cameraTip.textContent = hasCamera
        ? 'Select Allow if your browser asks. If you opened this link inside an app and the camera is blocked, open it directly in your browser.'
        : unavailable;

    const startCamera = async () => {
        if (!hasCamera) return;

        const opening = ++generation;
        start.hidden = true;
        stop.hidden = false;
        show('Opening camera. Select Allow if your browser asks.');
        try {
            const camera = await openMedia();
            if (opening !== generation || document.hidden) {
                camera.getTracks().forEach(track => track.stop());
                if (opening === generation) {
                    endCamera();
                    show('Camera stopped. Select Start camera to resume.');
                }
                return;
            }
            stream = camera;
            stream.getVideoTracks().forEach(track => track.addEventListener('ended', () => {
                if (opening !== generation) return;
                endCamera();
                show('Camera access ended. Select Start camera to reconnect or use a card photo.', true);
            }, { once: true }));
            const readQr = await getDecoder();
            if (opening !== generation) return;

            video.srcObject = stream;
            video.hidden = false;
            await video.play();
            if (opening !== generation) return;
            lastCard = '';
            show('Hold one student ID card in view. Wait for confirmation before moving to the next card.');

            const tick = time => {
                if (opening !== generation) return;
                try {
                    if (!busy && video.readyState >= 2 && time - lastFrame >= 160) {
                        lastFrame = time;
                        const card = decode(video, video.videoWidth, video.videoHeight, readQr);
                        if (card) {
                            lastSeen = time;
                            if (card !== lastCard) {
                                lastCard = card;
                                void checkIn(card);
                            }
                        } else if (time - lastSeen > 1500) {
                            lastCard = '';
                        }
                    }
                    frame = requestAnimationFrame(tick);
                } catch {
                    endCamera();
                    show('Could not read the live preview. Try a card photo or use the Std. ID.', true);
                }
            };
            frame = requestAnimationFrame(tick);
        } catch (error) {
            if (opening !== generation) return;
            endCamera();
            show(cameraError(error), true);
        }
    };

    start.addEventListener('click', startCamera);
    cameraChoice.addEventListener('change', () => {
        if (!stop.hidden) {
            endCamera();
            void startCamera();
        }
    });

    stop.addEventListener('click', () => {
        endCamera();
        if (!busy) show('Camera stopped.');
    });
    window.addEventListener('pagehide', endCamera);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && stream) {
            endCamera();
            if (!busy) show('Camera stopped. Select Start camera to resume.');
        }
    });

    const handlePhoto = async event => {
        const picker = event.currentTarget;
        const file = picker.files[0];
        picker.value = '';
        if (!file || busy) return;
        endCamera();
        if (file.size > 15 * 1024 * 1024) {
            show('Choose a card photo smaller than 15 MB.', true);
            return;
        }

        busy = true;
        let image, card;
        show('Reading card photo…');
        try {
            const readQr = await getDecoder();
            image = await readPhotoImage(file);
            card = decode(image.source, image.width, image.height, readQr);
            if (!card) show('No readable QR code found. Try a closer, well-lit photo.', true);
        } catch {
            show('Could not read this image. Try a JPG or PNG card photo.', true);
        } finally {
            image?.release();
            busy = false;
        }
        if (card) await checkIn(card);
    };
    photos.forEach(picker => picker.addEventListener('change', handlePhoto));
}
