#!/usr/bin/env node
/**
 * Kontext bridge: serve a stdio MCP server over Streamable HTTP.
 *
 * - `KONTEXT_COMMAND` is the shell command of the stdio server (e.g. `npx -y pkg@1.0.0`).
 * - Every MCP session (created by an `initialize` request) gets its own child
 *   process; messages are relayed transport-to-transport in both directions,
 *   so server-initiated notifications stream back over SSE.
 * - Requests must carry `Authorization: Bearer $KONTEXT_UPSTREAM_TOKEN`; the
 *   token is removed from the child's environment.
 * - `GET /healthz` is unauthenticated for container health checks.
 */
import http from 'node:http';
import { randomUUID, timingSafeEqual } from 'node:crypto';
import { StreamableHTTPServerTransport } from '@modelcontextprotocol/sdk/server/streamableHttp.js';
import { StdioClientTransport } from '@modelcontextprotocol/sdk/client/stdio.js';
import { isInitializeRequest } from '@modelcontextprotocol/sdk/types.js';

const PORT = Number(process.env.KONTEXT_PORT || process.env.PORT || 8080);
const COMMAND = process.env.KONTEXT_COMMAND;
const TOKEN = process.env.KONTEXT_UPSTREAM_TOKEN || '';
const MAX_SESSIONS = Number(process.env.KONTEXT_MAX_SESSIONS || 32);
const IDLE_MS = Number(process.env.KONTEXT_SESSION_IDLE_MS || 10 * 60 * 1000);
const MAX_BODY = 4 * 1024 * 1024;

if (!COMMAND) {
    console.error('[kontext-bridge] KONTEXT_COMMAND is required');
    process.exit(1);
}

if (!TOKEN) {
    console.error('[kontext-bridge] KONTEXT_UPSTREAM_TOKEN is required');
    process.exit(1);
}

const childEnv = { ...process.env };
delete childEnv.KONTEXT_UPSTREAM_TOKEN;
delete childEnv.KONTEXT_COMMAND;

/** @type {Map<string, {http: StreamableHTTPServerTransport, stdio: StdioClientTransport, lastSeen: number}>} */
const sessions = new Map();

function authorized(req) {
    const expected = Buffer.from(`Bearer ${TOKEN}`);
    const given = Buffer.from(req.headers.authorization || '');

    return given.length === expected.length && timingSafeEqual(given, expected);
}

function jsonError(res, status, code, message) {
    res.writeHead(status, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ jsonrpc: '2.0', id: null, error: { code, message } }));
}

async function readJson(req) {
    const chunks = [];
    let size = 0;

    for await (const chunk of req) {
        size += chunk.length;
        if (size > MAX_BODY) {
            throw new Error('Request body too large');
        }
        chunks.push(chunk);
    }

    return chunks.length ? JSON.parse(Buffer.concat(chunks).toString('utf8')) : undefined;
}

async function openSession() {
    if (sessions.size >= MAX_SESSIONS) {
        throw new Error('Too many concurrent sessions');
    }

    const stdio = new StdioClientTransport({ command: 'sh', args: ['-c', COMMAND], env: childEnv, stderr: 'inherit' });
    const httpTransport = new StreamableHTTPServerTransport({
        sessionIdGenerator: () => randomUUID(),
        onsessioninitialized: (id) => sessions.set(id, { http: httpTransport, stdio, lastSeen: Date.now() }),
    });

    httpTransport.onmessage = (message) => stdio.send(message).catch((error) => console.error('[kontext-bridge] stdin:', error.message));
    stdio.onmessage = (message) => httpTransport.send(message).catch((error) => console.error('[kontext-bridge] relay:', error.message));

    const close = () => {
        if (httpTransport.sessionId) {
            sessions.delete(httpTransport.sessionId);
        }
        httpTransport.close().catch(() => {});
        stdio.close().catch(() => {});
    };
    httpTransport.onclose = close;
    stdio.onclose = close;
    stdio.onerror = (error) => console.error('[kontext-bridge] child:', error.message);

    await stdio.start();

    return httpTransport;
}

const server = http.createServer(async (req, res) => {
    const url = new URL(req.url, 'http://localhost');

    if (url.pathname === '/healthz') {
        res.writeHead(200, { 'Content-Type': 'text/plain' });
        res.end('ok');
        return;
    }

    if (url.pathname !== '/mcp') {
        jsonError(res, 404, -32601, 'Not found');
        return;
    }

    if (!authorized(req)) {
        jsonError(res, 401, -32001, 'Unauthorized');
        return;
    }

    try {
        const body = req.method === 'POST' ? await readJson(req) : undefined;
        const sessionId = req.headers['mcp-session-id'];
        let transport = sessionId ? sessions.get(sessionId)?.http : undefined;

        if (sessionId && !transport) {
            jsonError(res, 404, -32001, 'Session not found');
            return;
        }

        if (!transport) {
            const messages = Array.isArray(body) ? body : [body];

            if (req.method !== 'POST' || !messages.some((message) => message && isInitializeRequest(message))) {
                jsonError(res, 400, -32000, 'Bad Request: no valid session ID provided');
                return;
            }

            transport = await openSession();
        } else {
            sessions.get(sessionId).lastSeen = Date.now();
        }

        await transport.handleRequest(req, res, body);
    } catch (error) {
        console.error('[kontext-bridge]', error);
        if (!res.headersSent) {
            jsonError(res, 500, -32603, error.message);
        }
    }
});

setInterval(() => {
    const now = Date.now();
    for (const [id, session] of sessions) {
        if (now - session.lastSeen > IDLE_MS) {
            session.http.close().catch(() => {});
            session.stdio.close().catch(() => {});
            sessions.delete(id);
        }
    }
}, 30_000).unref();

const shutdown = () => {
    for (const session of sessions.values()) {
        session.stdio.close().catch(() => {});
    }
    server.close(() => process.exit(0));
};
process.on('SIGTERM', shutdown);
process.on('SIGINT', shutdown);

server.listen(PORT, '0.0.0.0', () => {
    console.log(`[kontext-bridge] listening on :${PORT}, command: ${COMMAND}`);
});
