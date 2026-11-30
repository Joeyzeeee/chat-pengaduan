import crypto from 'node:crypto';
import type { Context as HonoContext } from 'hono';
import { getCookie, setCookie, deleteCookie } from 'hono/cookie';
import { getDb } from './db';
import type { UserRow } from './types';

export interface SessionPayload {
    uid: number;
    csrf: string;
    exp: number;
}

export interface FlashPayload {
    success?: string;
    error?: string;
    errors?: string[];
    old?: Record<string, string>;
}

const SESSION_COOKIE = 'sarpras_session';
const FLASH_COOKIE = 'sarpras_flash';

function getSecret(): string {
    try {
        const netlifyEnv = (globalThis as { Netlify?: { env?: { get: (k: string) => string | undefined } } }).Netlify?.env;
        const fromNetlify = netlifyEnv?.get('SESSION_SECRET');
        if (fromNetlify) return fromNetlify;
    } catch {
        // Ignore outside Netlify runtime
    }
    return process.env.SESSION_SECRET || process.env.APP_KEY || 'sarpras-kampus-netlify-session-secret-key';
}

function sign(data: string): string {
    const encoded = Buffer.from(data, 'utf8').toString('base64url');
    const sig = crypto.createHmac('sha256', getSecret()).update(encoded).digest('base64url');
    return `${encoded}.${sig}`;
}

function verify<T>(token: string | undefined): T | null {
    if (!token || !token.includes('.')) return null;
    const [encoded, sig] = token.split('.', 2);
    if (!encoded || !sig) return null;
    const expected = crypto.createHmac('sha256', getSecret()).update(encoded).digest('base64url');
    const a = Buffer.from(sig);
    const b = Buffer.from(expected);
    if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) return null;
    try {
        return JSON.parse(Buffer.from(encoded, 'base64url').toString('utf8')) as T;
    } catch {
        return null;
    }
}

export function createSessionCookie(c: HonoContext, userId: number): string {
    const csrf = crypto.randomBytes(24).toString('hex');
    const payload: SessionPayload = {
        uid: userId,
        csrf,
        exp: Date.now() + 7 * 24 * 3600_000,
    };
    const isHttps = c.req.url.startsWith('https://') || c.req.header('x-forwarded-proto') === 'https';
    setCookie(c, SESSION_COOKIE, sign(JSON.stringify(payload)), {
        httpOnly: true,
        sameSite: 'Lax',
        path: '/',
        secure: isHttps,
        maxAge: 7 * 24 * 3600,
    });
    return csrf;
}

export function clearSessionCookie(c: HonoContext): void {
    deleteCookie(c, SESSION_COOKIE, { path: '/' });
}

export function getSession(c: HonoContext): SessionPayload | null {
    const raw = getCookie(c, SESSION_COOKIE);
    const payload = verify<SessionPayload>(raw);
    if (!payload || payload.exp < Date.now()) return null;
    return payload;
}

export async function getCurrentUser(c: HonoContext): Promise<{ user: UserRow | null; csrf: string }> {
    const session = getSession(c);
    if (!session) {
        const guestToken = sign(JSON.stringify({ t: 'csrf', uid: 0, exp: Date.now() + 12 * 3600_000 }));
        return { user: null, csrf: guestToken };
    }

    const db = getDb();
    const rows = await db.sql<UserRow>`SELECT * FROM users WHERE id = ${session.uid} LIMIT 1`;
    const user = rows[0] ?? null;
    if (!user) {
        clearSessionCookie(c);
        const guestToken = sign(JSON.stringify({ t: 'csrf', uid: 0, exp: Date.now() + 12 * 3600_000 }));
        return { user: null, csrf: guestToken };
    }
    return { user, csrf: session.csrf };
}

export function verifyCsrf(c: HonoContext, tokenFromForm: string | undefined, expectedCsrf: string): boolean {
    if (!tokenFromForm) return false;

    const session = getSession(c);

    // 1. Exact match with active session CSRF token
    if (session && expectedCsrf) {
        const a = Buffer.from(tokenFromForm);
        const b = Buffer.from(expectedCsrf);
        if (a.length === b.length && crypto.timingSafeEqual(a, b)) {
            return true;
        }
    }

    // 2. Valid HMAC-signed CSRF token (handles guest forms, multi-tab, and serverless cold starts)
    const signedPayload = verify<{ t: string; uid?: number; exp: number }>(tokenFromForm);
    if (signedPayload && (signedPayload.t === 'csrf' || signedPayload.t === 'guest') && signedPayload.exp >= Date.now()) {
        if (!session || !signedPayload.uid || signedPayload.uid === session.uid) {
            return true;
        }
    }

    return false;
}

export function setFlash(c: HonoContext, flash: FlashPayload): void {
    setCookie(c, FLASH_COOKIE, sign(JSON.stringify(flash)), {
        httpOnly: true,
        sameSite: 'Lax',
        path: '/',
        maxAge: 120,
    });
}

export function consumeFlash(c: HonoContext): FlashPayload {
    const raw = getCookie(c, FLASH_COOKIE);
    if (!raw) return {};
    deleteCookie(c, FLASH_COOKIE, { path: '/' });
    return verify<FlashPayload>(raw) ?? {};
}

// Simple per-instance rate limiter (5 attempts per 60s)
const rateBuckets = new Map<string, { count: number; resetAt: number }>();

export function checkRateLimit(key: string, maxAttempts = 5, windowMs = 60_000): { allowed: boolean; retryAfterSec: number } {
    const now = Date.now();
    const entry = rateBuckets.get(key);
    if (!entry || entry.resetAt <= now) {
        rateBuckets.set(key, { count: 1, resetAt: now + windowMs });
        return { allowed: true, retryAfterSec: 0 };
    }
    if (entry.count >= maxAttempts) {
        return { allowed: false, retryAfterSec: Math.ceil((entry.resetAt - now) / 1000) };
    }
    entry.count++;
    return { allowed: true, retryAfterSec: 0 };
}
