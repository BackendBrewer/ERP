import { findFaceCandidate, openFaceStore } from './face-reference-store';

export async function initFaceAttendance(panel) {
    const get = name => panel.querySelector('[data-face-' + name + ']');
    const form = get('form');
    if (!form) return;
    const say = message => { get('status').textContent = message; };
    const video = get('video'), select = get('student'), authorized = get('authorized');
    const names = new Map([...select.options].filter(option => option.value).map(option => [option.value, option.textContent]));
    const buttons = Object.fromEntries(['start', 'stop', 'match', 'confirm', 'reject', 'enroll', 'delete', 'clear'].map(name => [name, get(name)]));
    const stored = await openFaceStore(panel.dataset.faceScope).catch(error => { say(error.message); return null; });
    if (!stored) return;

    let profiles = [], stream, models, activeFrame, candidate;
    let generation = 0;
    let busy = false, ready = false, opening = false;
    const cameraAvailable = Boolean(window.isSecureContext && navigator.mediaDevices?.getUserMedia);

    const update = () => {
        buttons.start.disabled = busy || opening || Boolean(stream) || !cameraAvailable;
        buttons.stop.disabled = !stream && !opening;
        buttons.match.disabled = busy || !ready || profiles.length === 0;
        buttons.enroll.disabled = busy || !ready || !names.has(select.value) || !authorized.checked;
        buttons.delete.disabled = busy || !profiles.some(profile => profile.id === select.value);
        buttons.clear.disabled = busy || profiles.length === 0;
        buttons.confirm.disabled = busy || !ready || !candidate;
        buttons.reject.disabled = busy || !candidate;
        get('candidate').hidden = !candidate;
        get('name').textContent = candidate ? names.get(candidate) : '';
    };

    async function reload() {
        profiles = await stored.list(names);
        update();
    }

    function stop() {
        generation++;
        ready = false;
        opening = false;
        candidate = null;
        activeFrame = null;
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
        update();
    }

    async function getModels() {
        if (!models) {
            models = import('@vladmandic/face-api').then(async api => {
                if (!api.tf.getBackend()) await api.tf.ready();
                const base = panel.dataset.faceModels;
                await Promise.all([
                    api.nets.tinyFaceDetector.loadFromUri(base),
                    api.nets.faceLandmark68TinyNet.loadFromUri(base),
                    api.nets.faceRecognitionNet.loadFromUri(base),
                ]);
                return api;
            }).catch(error => { models = null; throw error; });
        }
        return models;
    }

    async function capture() {
        if (!ready || video.readyState < 2 || !video.videoWidth) throw new Error('Wait for the live camera preview, then try again.');
        const token = generation;
        const api = await getModels();
        const faces = await api.detectAllFaces(video, new api.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.6 }))
            .withFaceLandmarks(true).withFaceDescriptors();
        if (token !== generation) throw new Error('Camera stopped. Start it again to continue.');
        if (faces.length !== 1) throw new Error('Show one person at a time, facing the camera in good light.');
        if (faces[0].detection.box.width < Math.min(video.videoWidth, video.videoHeight) * 0.2) {
            throw new Error('Move the person closer to the camera before scanning.');
        }
        const descriptor = faces[0].descriptor;
        if (descriptor.length !== 128 || ![...descriptor].every(Number.isFinite)) throw new Error('Could not read a reliable face reference.');
        return descriptor;
    }

    function run(task) {
        if (busy) return;
        busy = true;
        update();
        Promise.resolve().then(task).catch(error => say(error.message)).finally(() => { busy = false; update(); });
    }

    buttons.start.addEventListener('click', async () => {
        const token = ++generation;
        opening = true;
        update();
        say('Allow camera access if asked. The first scan loads the face models from this ERP.');
        try {
            const camera = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: 'user' } } });
            if (token !== generation || document.hidden) {
                camera.getTracks().forEach(track => track.stop());
                if (token === generation) stop();
                return;
            }
            stream = camera;
            video.srcObject = stream;
            await video.play();
            if (token !== generation) return;
            await getModels();
            if (token !== generation) return;
            stream.getVideoTracks().forEach(track => track.addEventListener('ended', () => {
                if (token === generation) { stop(); say('Camera disconnected. Restart it or use manual attendance.'); }
            }, { once: true }));
            ready = true;
            opening = false;
            update();
            say('Camera ready. Choose a student to enroll, or find a match.');
        } catch (error) {
            if (token !== generation) return;
            stop();
            say(error.name === 'NotAllowedError'
                ? 'Camera was blocked. Allow it in the browser or use manual attendance.'
                : 'Could not start face check-in. Check the camera and reinstall the local model package if needed.');
        }
    });

    buttons.stop.addEventListener('click', () => { stop(); say('Camera stopped.'); });
    window.addEventListener('pagehide', () => { stop(); stored.close(); });
    document.addEventListener('visibilitychange', () => { if (document.hidden && stream) { stop(); say('Camera stopped.'); } });
    select.addEventListener('change', update);
    authorized.addEventListener('change', update);

    buttons.enroll.addEventListener('click', () => {
        const id = select.value;
        if (!authorized.checked || !names.has(id)) return;
        run(async () => {
            candidate = null;
            update();
            say('Reading a face reference…');
            const vector = await capture();
            await stored.save(id, vector);
            await reload();
            authorized.checked = false;
            say('Face reference saved on this device for ' + names.get(id) + ' (30 days).');
        });
    });

    buttons.match.addEventListener('click', () => run(async () => {
        candidate = null;
        activeFrame = null;
        update();
        say('Checking for a face match…');
        await reload();
        const vector = await capture();
        candidate = findFaceCandidate(vector, profiles);
        activeFrame = candidate ? Date.now() : null;
        say(candidate ? 'Suggested match. Confirm the person before saving attendance.' : 'No clear match. Try again or mark attendance manually.');
    }));

    buttons.reject.addEventListener('click', () => { candidate = null; activeFrame = null; update(); say('No attendance was marked.'); });

    buttons.confirm.addEventListener('click', () => {
        const id = candidate;
        const fresh = activeFrame && Date.now() - activeFrame < 15000;
        candidate = null;
        activeFrame = null;
        if (!id || !fresh || !ready) {
            update();
            say('Scan again before confirming.');
            return;
        }

        run(async () => {
            const body = new FormData(form);
            body.set('student_id', id);
            body.set('confirmed', '1');
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body,
            });
            if (!response.ok) throw new Error('Attendance was not saved. Check your section access and sign-in, or use the manual sheet.');
            say((await response.json()).message);
        });
    });

    buttons.delete.addEventListener('click', () => {
        const id = select.value;
        run(async () => { candidate = null; await stored.remove(id); await reload(); say('Selected reference removed from this device.'); });
    });
    buttons.clear.addEventListener('click', () => {
        if (!window.confirm('Remove every face reference for this section from this browser?')) return;
        run(async () => { candidate = null; await stored.clear(); await reload(); say('Section face references removed from this device.'); });
    });

    try {
        await reload();
        say(cameraAvailable
            ? 'Ready. ' + profiles.length + ' face references on this device.'
            : 'Live camera needs HTTPS or localhost and browser permission. Use manual attendance if it is unavailable.');
    } catch {
        say('Could not read the local face references. Clear this site’s browser data before retrying, or use manual attendance.');
    }
}
