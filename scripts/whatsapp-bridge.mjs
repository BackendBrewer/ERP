import { timingSafeEqual, randomUUID } from 'node:crypto';
import { createServer } from 'node:http';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import QRCode from 'qrcode';
import whatsappWeb from 'whatsapp-web.js';

const { Client, LocalAuth } = whatsappWeb;
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

export class BrowserSafeLocalAuth extends LocalAuth {
    async logout() {
        // A WhatsApp logout navigation can run before Chrome releases its profile.
        // WhatsApp reloads the login page in that browser. Explicit logout closes it first.
        if (this.client.pupBrowser?.isConnected()) return;

        await super.logout();
    }
}

function startupIssue(error) {
    const message = typeof error === 'string' ? error : error?.message ?? '';
    if (/failed to launch|could not find chrome|timed out after waiting/i.test(message)) return 'browser';
    if (/auth timeout|waiting failed|net::ERR_/i.test(message)) return 'web';
    return 'startup';
}

export function createWhatsAppBridge({ token, createClient }) {
    const authorization = Buffer.from(`Bearer ${token}`);
    const sessions = new Map();

    function connect(scope) {
        const existing = sessions.get(scope);
        if (existing && existing.status.state !== 'failed') return existing.status;

        const client = createClient(scope);
        const session = { client, status: { state: 'starting' }, attempts: new Map(), sending: false };
        sessions.set(scope, session);
        let qrVersion = 0;
        let closing = false;
        const update = status => {
            qrVersion++;
            if (!closing && sessions.get(scope) === session) session.status = status;
        };
        client.on('qr', async value => {
            const version = ++qrVersion;
            const qr = await QRCode.toDataURL(value, { width: 320, margin: 4 }).catch(() => null);
            if (version === qrVersion && qr) update({ state: 'scan', qr });
        });
        client.on('authenticated', () => update({ state: 'starting' }));
        client.on('ready', async () => {
            const account = client.info?.wid?._serialized;
            try {
                const phone = account?.endsWith('@lid')
                    ? (await client.getContactLidAndPhone(account))[0]?.pn
                    : account;
                const number = phone?.match(/^([1-9][0-9]{7,14})@(?:c\.us|s\.whatsapp\.net)$/)?.[1];
                if (number) update({ state: 'ready', number: `+${number}`, link: randomUUID() });
                else await fail('sender');
            } catch {
                await fail('sender');
            }
        });
        client.on('auth_failure', () => void fail('authorization'));
        client.on('disconnected', reason => {
            if (reason === 'LOGOUT') {
                update({ state: 'starting' });
                return;
            }
            if (!closing && sessions.get(scope) === session) sessions.delete(scope);
            closing = true;
        });

        async function fail(reason) {
            if (closing) return;
            update({ state: 'closing' });
            closing = true;
            console.error(`WhatsApp ${scope} setup failed (${reason}).`);
            await client.destroy().catch(() => {});
            if (sessions.get(scope) === session) session.status = { state: 'failed', reason };
        }

        session.disconnect = async () => {
            const wasReady = session.status.state === 'ready';
            update({ state: 'closing' });
            closing = true;
            try {
                if (wasReady) await client.logout();
                else await client.destroy();
                sessions.delete(scope);
                return { state: 'idle' };
            } catch {
                await client.destroy().catch(() => {});
                session.status = { state: 'failed' };
                return session.status;
            }
        };

        client.initialize().catch(error => fail(startupIssue(error)));
        return session.status;
    }

    async function send(session, { to, message, link, request_id: requestId }) {
        if (typeof to !== 'string' || !/^[1-9][0-9]{7,14}$/.test(to)
            || typeof message !== 'string' || !message.trim() || [...message].length > 4096
            || typeof link !== 'string' || !uuid.test(link) || typeof requestId !== 'string' || !uuid.test(requestId)) {
            return { state: 'invalid' };
        }
        if (session?.status.state !== 'ready' || session.status.link !== link) return { state: 'changed' };

        const previous = session.attempts.get(requestId);
        if (previous) return { state: previous };
        if (session.sending) return { state: 'busy' };
        if (session.attempts.size >= 256) session.attempts.delete(session.attempts.keys().next().value);
        session.sending = true;
        let state = 'unknown';
        try {
            const recipient = await session.client.getNumberId(to);
            if (!recipient?._serialized) state = 'unregistered';
            else if (session.status.state !== 'ready' || session.status.link !== link) state = 'changed';
            else {
                const result = await session.client.sendMessage(recipient._serialized, message, { sendSeen: false, parseVCards: false });
                if (result?.id?._serialized) state = 'submitted';
            }
        } catch {
            // A browser error can occur after submission. Leave retry decisions to the operator.
        } finally {
            session.attempts.set(requestId, state);
            session.sending = false;
        }
        return { state };
    }

    const server = createServer(async (request, response) => {
        const reply = (code, data) => {
            response.writeHead(code, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
            response.end(JSON.stringify(data));
        };
        const supplied = Buffer.from(request.headers.authorization ?? '');
        if (supplied.length !== authorization.length || !timingSafeEqual(supplied, authorization)) {
            return reply(401, { state: 'offline' });
        }
        const route = request.url?.match(/^\/sessions\/(academy-[1-9][0-9]*)\/(status|connect|disconnect|send)$/);
        if (!route) return reply(404, { state: 'offline' });
        const [, scope, action] = route;
        if (request.method !== (action === 'status' ? 'GET' : 'POST')) return reply(405, { state: 'offline' });
        const session = sessions.get(scope);
        try {
            if (action === 'status') return reply(200, session?.status ?? { state: 'idle' });
            if (action === 'connect') return reply(200, connect(scope));
            if (action === 'disconnect') {
                if (session?.sending) return reply(409, { state: 'busy' });
                if (session?.status.state === 'closing' || session?.status.state === 'starting') {
                    return reply(409, { state: 'busy' });
                }
                if (session && ['ready', 'scan'].includes(session.status.state)) {
                    return reply(200, await session.disconnect());
                }
                return reply(200, { state: session?.status.state ?? 'idle' });
            }
            const chunks = [];
            let length = 0;
            for await (const chunk of request) {
                length += chunk.length;
                if (length > 32768) return reply(413, { state: 'invalid' });
                chunks.push(chunk);
            }
            const payload = JSON.parse(Buffer.concat(chunks).toString('utf8'));
            return reply(200, await send(sessions.get(scope), payload ?? {}));
        } catch {
            return reply(500, { state: action === 'send' ? 'unknown' : 'offline' });
        }
    });

    return {
        server,
        async close() {
            const stopped = new Promise(resolve => server.close(resolve));
            await Promise.allSettled([...sessions.values()].map(session => session.client.destroy()));
            await stopped;
        },
    };
}

async function main() {
    const token = process.env.WHATSAPP_BRIDGE_TOKEN ?? '';
    const port = Number(process.env.WHATSAPP_BRIDGE_PORT || 3091);
    if (!/^[a-f0-9]{64}$/.test(token) || !Number.isInteger(port) || port < 1024 || port > 65535) {
        throw new Error('Set WHATSAPP_BRIDGE_TOKEN to a 64-character lowercase hex secret and choose a valid port.');
    }

    const authPath = resolve(process.env.WHATSAPP_BRIDGE_AUTH_PATH || 'storage/app/private/whatsapp-web');
    const bridge = createWhatsAppBridge({
        token,
        createClient: scope => new Client({
            authStrategy: new BrowserSafeLocalAuth({ clientId: scope, dataPath: authPath, rmMaxRetries: 12 }),
            authTimeoutMs: 60000,
            qrMaxRetries: 8,
            userAgent: false,
            webVersionCache: { type: 'none' },
            puppeteer: { headless: true, pipe: true },
        }),
    });
    bridge.server.on('error', error => {
        console.error(`WhatsApp bridge could not bind to port ${port} (${error.code}).`);
        process.exitCode = 1;
    });
    bridge.server.listen(port, '127.0.0.1', () => console.log(`WhatsApp bridge listening on 127.0.0.1:${port}`));
    for (const signal of ['SIGINT', 'SIGTERM']) process.once(signal, () => void bridge.close());
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    await main();
}
