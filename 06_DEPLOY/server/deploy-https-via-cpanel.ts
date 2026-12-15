#!/usr/bin/env bun
/**
 * استقرار HTTPS اجباری (TASK-014) روی هاست cPanel — از راه دور، بدون SSH.
 *
 * چرا این مسیر: پورت ۲۲ روی هاست بسته است و تنها راه اجرای دستور، ترمینال
 * cPanel است که دستی باید باز شود. UAPI همان کار را بدون مرورگر انجام می‌دهد:
 * فایل می‌خواند، می‌نویسد و پاک می‌کند — پس کل استقرار از یک اسکریپت می‌گذرد.
 *
 * چه می‌کند (همه idempotent، همه با بکاپ):
 *   ۱. کلیدهای FORCE_HTTPS / HSTS را به .env اضافه می‌کند.
 *   ۲. میدل‌ور App\Http\Middleware\ForceHttps را می‌نویسد.
 *   ۳. کلیدهای config/app.php را اضافه می‌کند.
 *   ۴. میدل‌ور را در bootstrap/app.php به‌صورت global prepend ثبت می‌کند.
 *   ۵. بلاک ریدایرکت و HSTS را به ابتدای public/.htaccess اضافه می‌کند.
 *   ۶. کش کانفیگ را پاک می‌کند تا کلیدهای تازه خوانده شوند.
 *
 * اجرا:
 *   CP_USER=failyar CP_PASS=... bun 06_DEPLOY/server/deploy-https-via-cpanel.ts
 *
 * متغیرهای اختیاری:
 *   CP_HOST     پیش‌فرض server60.serverha.net:2083
 *   CP_APP_DIR  پیش‌فرض /home/failyar/failyar
 *   CP_DRY      اگر 1 باشد فقط گزارش می‌دهد و چیزی نمی‌نویسد
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

// ── تنظیمات ─────────────────────────────────────────────────────────────────
const HOST = process.env.CP_HOST ?? 'server60.serverha.net:2083';
const CP_USER = required('CP_USER');
const CP_PASS = required('CP_PASS');
const APP = process.env.CP_APP_DIR ?? '/home/failyar/failyar';
const DRY = process.env.CP_DRY === '1';
const REPO = join(import.meta.dir, '..', '..');
const STAMP = new Date().toISOString().replace(/[-:]/g, '').slice(0, 13);

const MIDDLEWARE_LOCAL = join(REPO, 'laravel/app/Http/Middleware/ForceHttps.php');

// نشانه‌های مرزی تا اجرای دوباره، بلاک قبلی را جایگزین کند نه اینکه دوتایش کند.
const BLOCK_BEGIN = '# BEGIN Failyar HTTPS — TASK-014 (دستی ویرایش نکن)';
const BLOCK_END = '# END Failyar HTTPS — TASK-014';

// متن بلاک، بایت‌به‌بایت همان چیزی است که در laravel/public/.htaccess تست شده.
const HSTS_BLOCK = `${BLOCK_BEGIN}
<IfModule mod_rewrite.c>
    # ── ریدایرکت HTTP به HTTPS ────────────────────────────────────────────
    # مسیر چالش تمدید SSL (AutoSSL/ACME) باید روی http بماند، وگرنه تمدید می‌شکند.
    # GET/HEAD با ۳۰۱ و بقیهٔ متدها با ۳۰۸ می‌روند تا بدنهٔ فرم ورود گم نشود.
    RewriteEngine On

    RewriteCond %{HTTPS} !=on
    RewriteCond %{REQUEST_URI} !^/\\.well-known/
    RewriteCond %{REQUEST_METHOD} =GET [OR]
    RewriteCond %{REQUEST_METHOD} =HEAD
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    RewriteCond %{HTTPS} !=on
    RewriteCond %{REQUEST_URI} !^/\\.well-known/
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=308]
</IfModule>

<IfModule mod_headers.c>
    # HSTS فقط روی پاسخ‌های امن فرستاده می‌شود.
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains" env=HTTPS
</IfModule>
${BLOCK_END}

`;

/**
 * بلاک HTTPS را از محتوای موجود جدا می‌کند تا اجرای دوباره آن را بازنویسی کند.
 *
 * سه شکل ممکن است روی سرور باشد: بلاک علامت‌دار خودمان، بلاک قدیمی بدون علامت
 * در ابتدای فایل، یا نسخهٔ مخزن که بلاکش داخل اولین IfModule است. هر سه با
 * یک قاعده حذف می‌شوند: از نخستین IfModule حاوی ریدایرکت تا بستهٔ IfModule بعد
 * از هدر HSTS. اگر هیچ‌کدام نبود، فایل دست‌نخورده برمی‌گردد.
 */
function stripDeployedBlock(content: string): string {
    const marker = content.indexOf('# ── ریدایرکت HTTP به HTTPS');
    const begin = content.indexOf(BLOCK_BEGIN);
    const anchor = begin !== -1 && begin < 240 ? begin : marker;

    if (anchor === -1 || anchor > 240) {
        return content;
    }

    const hsts = content.indexOf('Strict-Transport-Security');

    if (hsts === -1) {
        return content;
    }

    const close = content.indexOf('</IfModule>', hsts);

    if (close === -1) {
        return content;
    }

    const endMarker = content.indexOf(BLOCK_END);
    const newlineAfterEnd = endMarker === -1 ? -1 : content.indexOf('\n', endMarker);
    const end =
        endMarker !== -1 && endMarker < close + 400 && newlineAfterEnd !== -1
            ? newlineAfterEnd + 1
            : close + '</IfModule>'.length;

    return content.slice(end).replace(/^(?:[ \t]*\r?\n)+/, '');
}

function required(name: string): string {
    const value = process.env[name];
    if (!value) {
        console.error(`✗ متغیر ${name} تنظیم نشده است.`);
        process.exit(1);
    }

    return value;
}

// ── کلاینت cPanel UAPI ──────────────────────────────────────────────────────
class Cpanel {
    private token = '';
    private cookie = '';

    async login(): Promise<void> {
        const response = await fetch(`https://${HOST}/login/?login_only=1`, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new URLSearchParams({ user: CP_USER, pass: CP_PASS }),
        });

        const body = (await response.json()) as {
            status?: number;
            security_token?: string;
        };

        if (body.status !== 1 || !body.security_token) {
            throw new Error('ورود به cPanel ناموفق بود. نام کاربری یا رمز را بررسی کن.');
        }

        this.token = body.security_token;
        this.cookie = response.headers
            .getSetCookie()
            .map((entry) => entry.split(';')[0])
            .join('; ');
    }

    private url(module: string, fn: string, params: Record<string, string> = {}): string {
        const query = new URLSearchParams(params).toString();
        const path = fn ? `${module}/${fn}` : module;
        const base = `https://${HOST}/${this.token}/execute/${path}`;

        return query ? `${base}?${query}` : base;
    }

    async get<T = unknown>(module: string, fn: string, params: Record<string, string> = {}): Promise<UapiResponse<T>> {
        return this.request<T>(this.url(module, fn, params), { method: 'GET' });
    }

    async post<T = unknown>(module: string, fn: string, params: Record<string, string>): Promise<UapiResponse<T>> {
        return this.request<T>(this.url(module, fn), {
            method: 'POST',
            body: new URLSearchParams(params),
        });
    }

    private async request<T>(url: string, init: RequestInit): Promise<UapiResponse<T>> {
        const response = await fetch(url, {
            ...init,
            headers: { ...(init.headers ?? {}), Cookie: this.cookie, Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error(`درخواست ${url.split('/execute/')[1]} با کد ${response.status} شکست خورد.`);
        }

        const body = (await response.json()) as UapiResponse<T>;

        if (body.status !== 1) {
            const message = (body.errors ?? []).join(' | ') || 'خطای نامشخص';

            throw new Error(`${url.split('/execute/')[1]}: ${message}`);
        }

        return body;
    }

    async readFile(dir: string, file: string): Promise<string | null> {
        const response = await fetch(this.url('Fileman/get_file_content', '', { dir, file, include_hidden: '1' }), {
            method: 'GET',
            headers: { Cookie: this.cookie, Accept: 'application/json' },
        });

        const body = (await response.json()) as UapiResponse<{ content: string }>;

        if (body.status !== 1 || !body.data) {
            return null;
        }

        return body.data.content;
    }

    async writeFile(dir: string, file: string, content: string): Promise<void> {
        if (DRY) {
            return;
        }

        await this.post('Fileman', 'save_file_content', {
            dir,
            file,
            content,
            from_charset: 'UTF-8',
            to_charset: 'UTF-8',
        });
    }

    async deleteFile(path: string): Promise<void> {
        if (DRY) {
            return;
        }

        await this.get('Fileman', 'delete_file', { path });
    }

    async exists(dir: string, file: string): Promise<boolean> {
        return (await this.readFile(dir, file)) !== null;
    }
}

interface UapiResponse<T = unknown> {
    status: number;
    data: T | null;
    errors: string[] | null;
}

// ── کمک‌تابع‌ها ─────────────────────────────────────────────────────────────
const changes: string[] = [];
const skips: string[] = [];

function ok(message: string): void {
    changes.push(message);
    console.log(`  ✓ ${message}`);
}

function skip(message: string): void {
    skips.push(message);
    console.log(`  • ${message}`);
}

function step(title: string): void {
    console.log(`\n▸ ${title}`);
}

// ── گام‌ها ──────────────────────────────────────────────────────────────────
async function patchEnv(cp: Cpanel): Promise<void> {
    step('۱/۶ — کلیدهای HTTPS در .env');

    const original = await cp.readFile(APP, '.env');

    if (original === null) {
        throw new Error(`.env در ${APP} پیدا نشد.`);
    }

    const wanted: Record<string, string> = {
        FORCE_HTTPS: 'true',
        HSTS_MAX_AGE: '31536000',
        HSTS_INCLUDE_SUBDOMAINS: 'true',
        SESSION_SECURE_COOKIE: 'true',
    };

    const lines = original.split(/\r?\n/);
    const additions: string[] = [];
    let changed = false;

    for (const [key, value] of Object.entries(wanted)) {
        const index = lines.findIndex((line) => new RegExp(`^\\s*${key}\\s*=`).test(line));

        if (index === -1) {
            additions.push(`${key}=${value}`);
            changed = true;
            ok(`${key}=${value} اضافه شد`);

            continue;
        }

        const current = (lines[index].split('=').slice(1).join('=') ?? '').trim();

        if (current.toLowerCase() === value.toLowerCase()) {
            skip(`${key} از قبل درست است`);
        } else {
            lines[index] = `${key}=${value}`;
            changed = true;
            ok(`${key} از «${current}» به «${value}» تغییر کرد`);
        }
    }

    if (!changed) {
        return;
    }

    // خط آخر خالی نباشد تا کلیدها به خط قبلی نچسبند.
    const trimmed = lines.join('\n').replace(/\n*$/, '\n');
    const tail = additions.length > 0 ? `\n# ریدایرکت HTTP به HTTPS و HSTS (TASK-014)\n${additions.join('\n')}` : '';

    await cp.writeFile(APP, `.env.bak-${STAMP}`, original);
    await cp.writeFile(APP, '.env', `${trimmed}${tail}\n`);
}

async function writeMiddleware(cp: Cpanel): Promise<void> {
    step('۲/۶ — میدل‌ور ForceHttps');

    const content = readFileSync(MIDDLEWARE_LOCAL, 'utf8');
    const current = await cp.readFile(join(APP, 'app/Http/Middleware'), 'ForceHttps.php');

    if (current === content) {
        skip('از قبل با نسخهٔ مخزن یکسان است');

        return;
    }

    if (current !== null) {
        await cp.writeFile(join(APP, 'app/Http/Middleware'), `ForceHttps.php.bak-${STAMP}`, current);
    }

    await cp.writeFile(join(APP, 'app/Http/Middleware'), 'ForceHttps.php', content);
    ok('app/Http/Middleware/ForceHttps.php نوشته شد');
}

async function patchConfigApp(cp: Cpanel): Promise<void> {
    step('۳/۶ — کلیدهای config/app.php');

    const current = await cp.readFile(join(APP, 'config'), 'app.php');

    if (current === null) {
        throw new Error('config/app.php خوانده نشد.');
    }

    if (current.includes("'force_https'")) {
        skip('کلیدها از قبل هستند');

        return;
    }

    const anchor = "'name' => env('APP_NAME', 'Laravel'),";

    if (!current.includes(anchor)) {
        throw new Error('لنگر APP_NAME در config/app.php پیدا نشد؛ ساختار فایل عوض شده است.');
    }

    const insert = [
        anchor,
        '',
        "    'force_https' => (bool) env('FORCE_HTTPS', false),",
        "    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),",
        "    'hsts_include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', true),",
    ].join('\n');

    await cp.writeFile(join(APP, 'config'), `app.php.bak-${STAMP}`, current);
    await cp.writeFile(join(APP, 'config'), 'app.php', current.replace(anchor, insert));
    ok('سه کلید اضافه شد');
}

async function patchBootstrap(cp: Cpanel): Promise<void> {
    step('۴/۶ — ثبت global میدل‌ور در bootstrap/app.php');

    const current = await cp.readFile(join(APP, 'bootstrap'), 'app.php');

    if (current === null) {
        throw new Error('bootstrap/app.php خوانده نشد.');
    }

    if (current.includes('ForceHttps')) {
        skip('از قبل ثبت شده');

        return;
    }

    let next = current;

    if (!next.includes('use App\\Http\\Middleware\\ForceHttps;')) {
        next = next.replace(/^<\?php\s*/, '<?php\n\nuse App\\Http\\Middleware\\ForceHttps;\n');
    }

    const hook = '->withMiddleware(function (Middleware $middleware): void {';

    if (!next.includes(hook)) {
        throw new Error('لنگر withMiddleware در bootstrap/app.php پیدا نشد.');
    }

    next = next.replace(hook, `${hook}\n        $middleware->prepend(ForceHttps::class);\n`);

    await cp.writeFile(join(APP, 'bootstrap'), `app.php.bak-${STAMP}`, current);
    await cp.writeFile(join(APP, 'bootstrap'), 'app.php', next);
    ok('میدل‌ور به‌صورت global prepend ثبت شد');
}

async function patchHtaccess(cp: Cpanel): Promise<void> {
    step('۵/۶ — بلاک ریدایرکت و HSTS در public/.htaccess');

    const current = await cp.readFile(join(APP, 'public'), '.htaccess');

    if (current === null) {
        throw new Error('public/.htaccess خوانده نشد.');
    }

    const base = stripDeployedBlock(current);
    const next = HSTS_BLOCK + base;

    if (next === current) {
        skip('از قبل با نسخهٔ جاری یکسان است');

        return;
    }

    // بکاپ فقط از نسخهٔ دست‌نخورده (بدون بلاک ما) گرفته می‌شود.
    if (base === current) {
        await cp.writeFile(join(APP, 'public'), `.htaccess.bak-${STAMP}`, current);
    }

    await cp.writeFile(join(APP, 'public'), '.htaccess', next);
    ok(base === current ? 'بلاک به ابتدای .htaccess اضافه شد' : 'بلاک با نسخهٔ جاری جایگزین شد');
}

async function clearConfigCache(cp: Cpanel): Promise<void> {
    step('۶/۶ — پاک‌کردن کش کانفیگ');

    const path = join(APP, 'bootstrap/cache/config.php');

    if (!(await cp.exists(join(APP, 'bootstrap/cache'), 'config.php'))) {
        skip('کش کانفیگ وجود ندارد');

        return;
    }

    await cp.deleteFile(path);
    ok('bootstrap/cache/config.php پاک شد (کلیدهای تازه خوانده می‌شوند)');
}

// ── تأیید ───────────────────────────────────────────────────────────────────
async function verify(): Promise<void> {
    step('تأیید زنده');

    const checks: Array<{ label: string; pass: boolean; detail: string }> = [];

    try {
        const http = await fetch('http://failyar.ir/login', { redirect: 'manual' });
        const location = http.headers.get('location') ?? '';
        checks.push({
            label: 'http → https',
            pass: http.status === 301 && location.startsWith('https://'),
            detail: `${http.status} → ${location || '(بدون Location)'}`,
        });
    } catch (error) {
        checks.push({ label: 'http → https', pass: false, detail: String(error) });
    }

    try {
        const https = await fetch('https://failyar.ir/login');
        const hsts = https.headers.get('strict-transport-security') ?? '';
        checks.push({
            label: 'HSTS روی https',
            pass: https.status === 200 && hsts.includes('max-age=31536000'),
            detail: hsts || '(هدر نیست)',
        });
    } catch (error) {
        checks.push({ label: 'HSTS روی https', pass: false, detail: String(error) });
    }

    for (const check of checks) {
        console.log(`  ${check.pass ? '✓' : '✗'} ${check.label} — ${check.detail}`);
    }

    if (checks.some((check) => !check.pass)) {
        process.exitCode = 1;
    }
}

// ── اجرا ────────────────────────────────────────────────────────────────────
const cp = new Cpanel();

try {
    console.log(`\n▸ اتصال به ${HOST}`);
    await cp.login();
    console.log(`  ✓ ورود با کاربر ${CP_USER}`);
    console.log(`  · پوشهٔ برنامه: ${APP}`);

    await patchEnv(cp);
    await writeMiddleware(cp);
    await patchConfigApp(cp);
    await patchBootstrap(cp);
    await patchHtaccess(cp);
    await clearConfigCache(cp);

    console.log(`\n▸ خلاصه: ${changes.length} تغییر، ${skips.length} مورد از قبل درست`);

    if (DRY) {
        console.log('  (حالت CP_DRY=1 — چیزی نوشته نشد)');
    }

    if (!DRY) {
        await verify();
    }
} catch (error) {
    console.error(`\n✗ ${(error as Error).message}`);
    process.exitCode = 1;
}
