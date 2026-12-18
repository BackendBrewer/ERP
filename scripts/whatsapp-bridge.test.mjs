import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';
import { EventEmitter, once } from 'node:events';
import test from 'node:test';
import whatsappWeb from 'whatsapp-web.js';
import { BrowserSafeLocalAuth, createWhatsAppBridge } from './whatsapp-bridge.mjs';

test('defers profile removal until Chrome can release the lockfile', async t => {
    let browserConnected = true;
    const removeProfile = t.mock.method(whatsappWeb.LocalAuth.prototype, 'logout', async () => {
        if (browserConnected) throw Object.assign(new Error('Profile lockfile is busy'), { code: 'EBUSY' });
    });
    const auth = new BrowserSafeLocalAuth();
    auth.setup({ pupBrowser: { isConnected: () => browserConnected } });

    await auth.logout();
    assert.equal(removeProfile.mock.callCount(), 0);

    browserConnected = false;
    await auth.logout();
    assert.equal(removeProfile.mock.callCount(), 1);
});

test('pairs and sends through only the matching account, without replaying a send', async t => {
    const token = 'a'.repeat(64);
    const clients = new Map();
    const outgoing = [];
    const bridge = createWhatsAppBridge({
        token,
        createClient(scope) {
            const client = new EventEmitter();
            client.initialize = async () => client.emit('qr', 'offline-test-pairing-code');
            client.getNumberId = async number => number === '15550100456' ? { _serialized: `${number}@c.us` } : null;
            client.sendMessage = async (recipient, message) => {
                outgoing.push({ scope, recipient, message });
                return { id: { _serialized: 'fake-message-id' } };
            };
            client.destroy = async () => {};
            client.logout = async () => client.emit('disconnected');
            clients.set(scope, client);
            return client;
        },
    });
    bridge.server.listen(0, '127.0.0.1');
    await once(bridge.server, 'listening');
    t.after(() => bridge.close());
    const base = `http://127.0.0.1:${bridge.server.address().port}/sessions`;
    const request = async (scope, action, body) => {
        const response = await fetch(`${base}/${scope}/${action}`, {
            method: action === 'status' ? 'GET' : 'POST',
            headers: { Authorization: `Bearer ${token}` },
            body: body && JSON.stringify(body),
        });
        return response.json();
    };

    const denied = await fetch(`${base}/academy-1/connect`, { method: 'POST' });
    assert.equal(denied.status, 401);
    assert.equal(clients.size, 0);
    assert.equal((await request('academy-1', 'connect')).state, 'starting');
    let pairing;
    await t.waitFor(async () => {
        pairing = await request('academy-1', 'status');
        assert.equal(pairing.state, 'scan');
    });
    assert.match(pairing.qr, /^data:image\/png;base64,/);
    assert.deepEqual(await request('academy-2', 'status'), { state: 'idle' });

    const sender = clients.get('academy-1');
    sender.info = { wid: { _serialized: '15550100123@c.us' } };
    sender.emit('ready');
    const linked = await request('academy-1', 'status');
    assert.equal(linked.number, '+15550100123');
    assert.equal(linked.qr, undefined);
    const message = { to: '15550100456', message: 'Offline test', link: linked.link, request_id: randomUUID() };
    assert.equal((await request('academy-2', 'send', message)).state, 'changed');
    assert.equal((await request('academy-1', 'send', { ...message, to: '15550100999', request_id: randomUUID() })).state, 'unregistered');
    assert.equal((await request('academy-1', 'send', message)).state, 'submitted');
    assert.equal((await request('academy-1', 'send', message)).state, 'submitted');
    assert.deepEqual(outgoing, [{ scope: 'academy-1', recipient: '15550100456@c.us', message: 'Offline test' }]);

    sender.emit('disconnected', 'LOGOUT');
    assert.deepEqual(await request('academy-1', 'status'), { state: 'starting' });
    assert.equal((await request('academy-1', 'send', message)).state, 'changed');
    sender.emit('qr', 'replacement-offline-pairing-code');
    await t.waitFor(async () => {
        assert.equal((await request('academy-1', 'status')).state, 'scan');
    });
    assert.equal((await request('academy-1', 'disconnect')).state, 'idle');
    assert.equal((await request('academy-1', 'send', message)).state, 'changed');
});
