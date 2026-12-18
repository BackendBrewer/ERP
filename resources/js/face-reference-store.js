const expiry = 30 * 24 * 60 * 60 * 1000;
const encode = new TextEncoder();
const decode = new TextDecoder();

function openDatabase() {
    return new Promise((resolve, reject) => {
        const open = indexedDB.open('msz-erp-local-face-pilot', 1);
        open.onupgradeneeded = () => open.result.createObjectStore('device');
        open.onsuccess = () => resolve(open.result);
        open.onerror = () => reject(open.error);
        open.onblocked = () => reject(new Error('Close other tabs using the face pilot and retry.'));
    });
}

function operate(db, mode, action) {
    return new Promise((resolve, reject) => {
        const tx = db.transaction('device', mode);
        const request = action(tx.objectStore('device'));
        tx.oncomplete = () => resolve(request.result);
        tx.onabort = tx.onerror = () => reject(tx.error ?? new Error('Local face storage is unavailable.'));
    });
}

function getOrAddKey(db, name, fresh) {
    return new Promise((resolve, reject) => {
        const tx = db.transaction('device', 'readwrite');
        const store = tx.objectStore('device');
        const pending = store.get(name);
        let key;
        pending.onsuccess = () => {
            key = pending.result ?? fresh;
            if (!pending.result) store.add(key, name);
        };
        tx.oncomplete = () => resolve(key);
        tx.onabort = tx.onerror = () => reject(tx.error ?? new Error('Local encryption is unavailable.'));
    });
}

export async function openFaceStore(scope) {
    if (!window.crypto?.subtle || !window.indexedDB) throw new Error('This browser does not support secure local face storage. Use manual attendance.');
    const db = await openDatabase();
    const prefix = scope + '|profile|';
    const range = IDBKeyRange.bound(prefix, prefix + '\uffff');
    const keyName = scope + '|key';
    let keyPromise;
    const key = () => keyPromise ??= (async () => {
        const existing = await operate(db, 'readonly', store => store.get(keyName));
        if (existing) return existing;
        const fresh = await crypto.subtle.generateKey({ name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
        return getOrAddKey(db, keyName, fresh);
    })();
    const remove = id => operate(db, 'readwrite', store => store.delete(prefix + id));

    return {
        async save(id, descriptor) {
            const iv = crypto.getRandomValues(new Uint8Array(12));
            const settings = { name: 'AES-GCM', iv, additionalData: encode.encode(prefix + id) };
            const expiresAt = Date.now() + expiry;
            const cipher = await crypto.subtle.encrypt(settings, await key(),
                encode.encode(JSON.stringify({ descriptor: [...descriptor], expiresAt })));
            await operate(db, 'readwrite', store => store.put({ id, iv, cipher }, prefix + id));
        },
        async list(allowed) {
            const rows = await operate(db, 'readonly', store => store.getAll(range));
            const profiles = [];
            for (const { id, iv, cipher } of rows) {
                if (!allowed.has(id)) {
                    await remove(id);
                    continue;
                }
                const bytes = await crypto.subtle.decrypt({ name: 'AES-GCM', iv, additionalData: encode.encode(prefix + id) }, await key(), cipher);
                const { descriptor, expiresAt } = JSON.parse(decode.decode(bytes));
                if (expiresAt <= Date.now()) {
                    await remove(id);
                    continue;
                }
                profiles.push({ id, descriptor });
            }
            return profiles;
        },
        remove,
        clear: () => operate(db, 'readwrite', store => store.delete(range)),
        close: () => db.close(),
    };
}

export function findFaceCandidate(descriptor, profiles) {
    if (descriptor?.length !== 128 || ![...descriptor].every(Number.isFinite)) return null;
    const nearest = profiles
        .filter(profile => profile.descriptor?.length === 128 && [...profile.descriptor].every(Number.isFinite))
        .map(profile => ({
            id: profile.id,
            distance: Math.sqrt(descriptor.reduce((sum, value, index) => sum + (value - profile.descriptor[index]) ** 2, 0)),
        }))
        .sort((a, b) => a.distance - b.distance);

    // Conservative starting values for a supervised pilot, not calibrated on this academy.
    const [first, second] = nearest;
    return first && first.distance <= 0.43 && (!second || second.distance - first.distance >= 0.08) ? first.id : null;
}
