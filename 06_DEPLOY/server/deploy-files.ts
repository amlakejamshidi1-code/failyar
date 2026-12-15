#!/usr/bin/env bun
/**
 * استقرار یک تغییر کد روی هاست cPanel — بدون SSH، بدون ترمینال.
 *
 * چرا این مسیر: پورت ۲۲ روی این هاست بسته است و ترمینال cPanel قابل
 * اسکریپت‌نویسی نیست. UAPI همان کار را می‌کند: فایل می‌آپلود و پاک می‌کند.
 *
 * چرا upload_files و نه save_file_content: save_file_content روی پوشهٔ نبوده
 * خطا می‌دهد و UAPI تابع ساخت پوشه ندارد؛ upload_files خودش پوشه‌ها را می‌سازد.
 *
 * چرا روت‌کش پاک می‌شود: روی سرور route:cache اجرا شده و فایل
 * bootstrap/cache/routes-v7.php وجود دارد. تا آن نباشد، روت تازه ۴۰۴ می‌دهد.
 *
 * اجرا:
 *   CP_USER=failyar CP_PASS=... bun 06_DEPLOY/server/deploy-files.ts laravel/routes/web.php laravel/app/Support/Navigation.php
 *
 * اختیاری:
 *   CP_DRY=1        فقط گزارش، بدون نوشتن
 *   CP_APP_DIR=...  پیش‌فرض /home/failyar/failyar
 *   CP_NO_CLEAR=1   کش‌ها را پاک نکن
 */
import { readFileSync } from 'node:fs';
import { basename, join, relative } from 'node:path';

const HOST = process.env.CP_HOST ?? 'server60.serverha.net:2083';
const CP_USER = required('CP_USER');
const CP_PASS = required('CP_PASS');
const APP = process.env.CP_APP_DIR ?? '/home/failyar/failyar';
const DRY = process.env.CP_DRY === '1';
const NO_CLEAR = process.env.CP_NO_CLEAR === '1';

// ریشهٔ مخزن: دو پله بالاتر از 06_DEPLOY/server
const REPO = join(import.meta.dir, '..', '..');
// فایل‌ها در مخزن زیر laravel/ هستند ولی روی سرور مستقیماً در APP می‌نشینند.
const LOCAL_ROOT = join(REPO, 'laravel');

const STAMP = new Date().toISOString().replace(/[-:]/g, '').slice(0, 13);

// کش‌هایی که روت/کانفیگ تازه را پنهان می‌کنند.
const CACHES = ['bootstrap/cache/routes-v7.php', 'bootstrap/cache/config.php', 'bootstrap/cache/packages.php'];

function required(name: string): string {
    const value = process.env[name];

    if (!value) {
        console.error(`✗ متغیر ${name} تنظیم نشده است.`);
        process.exit(1);
    }

    return value;
}

interface UapiResponse<T = unknown> {
    status: number;
    data: T | null;
    errors: string[] | null;
}

class Cpanel {
    private token = '';
    private cookie = '';

    async login(): Promise<void> {
        const response = await fetch(`https://${HOST}/login/?login_only=1`, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new URLSearchParams({ user: CP_USER, pass: CP_PASS }),
        });

        const body = (await response.json()) as { status?: number; security_token?: string };

        if (body.status !== 1 || !body.security_token) {
            throw new Error('ورود به cPanel ناموفق بود.');
        }

        this.token = body.security_token;
        this.cookie = response.headers
            .getSetCookie()
            .map((entry) => entry.split(';')[0])
            .join('; ');
    }

    private base(module: string, fn: string): string {
        return `https://${HOST}/${this.token}/execute/${module}/${fn}`;
    }

    /** فایل را در پوشهٔ مقصد آپلود می‌کند؛ پوشه‌های نبوده خودشان ساخته می‌شوند. */
    async upload(dir: string, name: string, bytes: Uint8Array): Promise<void> {
        if (DRY) {
            return;
        }

        const form = new FormData();
        form.append('dir', dir);
        // بدون این، آپلود روی فایل موجود با خطا رد می‌شود.
        form.append('overwrite', '1');
        form.append('file-1', new Blob([bytes]), name);

        const response = await fetch(this.base('Fileman', 'upload_files'), {
            method: 'POST',
            headers: { Cookie: this.cookie, Accept: 'application/json' },
            body: form,
        });

        const body = (await response.json()) as UapiResponse<{
            uploads: Array<{ status: number; reason: string; file: string }>;
        }>;

        const result = body.data?.uploads?.[0];

        if (body.status !== 1 || result?.status !== 1) {
            const reason = result?.reason ?? (body.errors ?? []).join(' | ') ?? 'خطای نامشخص';

            throw new Error(`آپلود ${name} شکست خورد: ${reason}`);
        }

        // سرویس آپلود ممکن است نام فایل را عوض کند؛ اسم درست را برمی‌گردانیم.
        if (result.file !== name) {
            await this.rename(join(dir, result.file), join(dir, name));
        }
    }

    async rename(from: string, to: string): Promise<void> {
        const query = new URLSearchParams({ sourcefiles: from, destfiles: to }).toString();
        const response = await fetch(`${this.base('Fileman', 'rename')}?${query}`, {
            headers: { Cookie: this.cookie, Accept: 'application/json' },
        });
        const body = (await response.json()) as UapiResponse;

        if (body.status !== 1) {
            throw new Error(`نام‌گذاری ${to} شکست خورد: ${(body.errors ?? []).join(' | ')}`);
        }
    }

    async read(dir: string, file: string): Promise<string | null> {
        const query = new URLSearchParams({ dir, file, include_hidden: '1' }).toString();
        const response = await fetch(`${this.base('Fileman', 'get_file_content')}?${query}`, {
            headers: { Cookie: this.cookie, Accept: 'application/json' },
        });
        const body = (await response.json()) as UapiResponse<{ content: string }>;

        return body.status === 1 && body.data ? body.data.content : null;
    }

    async remove(path: string): Promise<boolean> {
        if (DRY) {
            return true;
        }

        const query = new URLSearchParams({ path }).toString();
        const response = await fetch(`${this.base('Fileman', 'delete_file')}?${query}`, {
            headers: { Cookie: this.cookie, Accept: 'application/json' },
        });
        const body = (await response.json()) as UapiResponse;

        return body.status === 1;
    }
}

const ok = (message: string): void => console.log(`  ✓ ${message}`);
const skip = (message: string): void => console.log(`  • ${message}`);
const step = (title: string): void => console.log(`\n▸ ${title}`);

/** مسیر فایل محلی → مسیر نسبی روی سرور. */
function remotePath(local: string): string {
    const rel = relative(LOCAL_ROOT, join(REPO, local)).replaceAll('\\', '/');

    if (rel.startsWith('..')) {
        throw new Error(`${local} بیرون از laravel/ است.`);
    }

    return rel;
}

const cp = new Cpanel();
const targets = process.argv.slice(2);

if (targets.length === 0) {
    console.error('✗ هیچ فایلی داده نشد.');
    process.exit(1);
}

try {
    console.log(`\n▸ اتصال به ${HOST}`);
    await cp.login();
    console.log(`  ✓ ورود با کاربر ${CP_USER}`);
    console.log(`  · پوشهٔ برنامه: ${APP}`);

    step(`${targets.length} فایل`);

    for (const local of targets) {
        const rel = remotePath(local);
        const bytes = new Uint8Array(readFileSync(join(REPO, local)));
        const dir = join(APP, rel.split('/').slice(0, -1).join('/') || '.');
        const name = basename(rel);

        // اگر همین بایت‌ها از قبل روی سرور است، دست نزن.
        const current = await cp.read(dir, name);

        if (current !== null && current === new TextDecoder().decode(bytes)) {
            skip(`${rel} از قبل یکسان است`);

            continue;
        }

        // بکاپ نسخهٔ قبلی، اگر وجود دارد.
        if (current !== null) {
            await cp.upload(dir, `${name}.bak-${STAMP}`, new TextEncoder().encode(current));
        }

        await cp.upload(dir, name, bytes);
        ok(`${rel}${current === null ? ' (تازه)' : ' (جایگزین شد)'}`);
    }

    if (NO_CLEAR) {
        skip('کش‌ها پاک نشدند (CP_NO_CLEAR=1)');
    } else {
        step('پاک‌کردن کش‌ها');

        for (const rel of CACHES) {
            const dir = join(APP, rel.split('/').slice(0, -1).join('/'));
            const name = basename(rel);

            if ((await cp.read(dir, name)) === null) {
                skip(`${rel} نبود`);

                continue;
            }

            await cp.remove(join(APP, rel));
            ok(`${rel} پاک شد`);
        }
    }

    console.log(DRY ? '\n(حالت CP_DRY=1 — چیزی نوشته نشد)' : '\nتمام.');
} catch (error) {
    console.error(`\n✗ ${(error as Error).message}`);
    process.exitCode = 1;
}
