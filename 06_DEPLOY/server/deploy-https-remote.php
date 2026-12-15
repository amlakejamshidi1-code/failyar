<?php

/**
 * استقرار اجباری HTTPS (TASK-014) روی هاست cPanel — بدون آپلود فایل.
 *
 * چرا PHP و نه bash: ترمینال cPanel و کپی‌کردن فایل‌ها را دور می‌زند،
 * روی هر نسخه‌ای بی‌خطر است (idempotent) و هر گام را جداگانه گزارش می‌دهد.
 *
 * اجرا در ترمینال cPanel از داخل پوشهٔ برنامه:
 *   cd ~/failyar && php deploy-https-remote.php
 *
 * یا از هر جا با تعیین مسیر:
 *   APP_DIR=~/failyar php deploy-https-remote.php
 *
 * چه می‌کند:
 *   ۱. سه کلید FORCE_HTTPS را به .env اضافه می‌کند (بکاپ می‌گیرد).
 *   ۲. میدل‌ور App\Http\Middleware\ForceHttps را می‌نویسد.
 *   ۳. کلیدهای config/app.php را اضافه می‌کند.
 *   ۴. میدل‌ور را در bootstrap/app.php به‌صورت global prepend ثبت می‌کند.
 *   ۵. بلاک ریدایرکت + HSTS را به public/.htaccess اضافه می‌کند.
 *   ۶. کش لاراول را بازمی‌سازد.
 *
 * هیچ چیزی حذف نمی‌شود و دیتابیس دست نمی‌خورد.
 */
declare(strict_types=1);

function say(string $m): void
{
    echo "\n▸ {$m}\n";
}

function ok(string $m): void
{
    echo "  ✓ {$m}\n";
}

function skip(string $m): void
{
    echo "  • {$m}\n";
}

function fail(string $m): void
{
    fwrite(STDERR, "\n✗ {$m}\n");
    exit(1);
}

// ── ۰. پیدا کردن پوشهٔ برنامه ────────────────────────────────────────────────
$home = getenv('HOME') ?: (($_SERVER['HOME'] ?? '') ?: '');
$candidates = array_filter([
    getenv('APP_DIR') ?: null,
    getcwd() ?: null,
    $home !== '' ? $home.'/failyar' : null,
    $home !== '' ? $home.'/public_html' : null,
]);

$app = null;
foreach ($candidates as $dir) {
    $dir = rtrim($dir, '/');
    if (is_file($dir.'/artisan') && is_file($dir.'/.env')) {
        $app = $dir;
        break;
    }
}

if ($app === null) {
    fail('پوشهٔ برنامه پیدا نشد. اول cd ~/failyar بزن یا APP_DIR را بده.');
}

say("پوشهٔ برنامه: {$app}");

$stamp = date('Ymd-His');

// ── ۱. .env ──────────────────────────────────────────────────────────────────
say('۱/۶ — کلیدهای HTTPS در .env');

$envPath = $app.'/.env';
$env = file_get_contents($envPath);
if ($env === false) {
    fail('خواندن .env ممکن نشد.');
}

if (! copy($envPath, $envPath.'.bak-'.$stamp)) {
    fail('بکاپ .env گرفته نشد؛ ادامه ندادم.');
}
ok('.env.bak-'.$stamp.' ساخته شد');

$wanted = [
    'FORCE_HTTPS' => 'true',
    'HSTS_MAX_AGE' => '31536000',
    'HSTS_INCLUDE_SUBDOMAINS' => 'true',
    'SESSION_SECURE_COOKIE' => 'true',
];

$lines = preg_split("/\r\n|\n|\r/", $env) ?: [];
$index = [];
foreach ($lines as $i => $line) {
    if (preg_match('/^\s*([A-Z0-9_]+)\s*=/', $line, $m)) {
        $index[$m[1]] = $i;
    }
}

$appended = [];
foreach ($wanted as $key => $value) {
    if (isset($index[$key])) {
        $current = trim(explode('=', $lines[$index[$key]], 2)[1] ?? '');
        if (strcasecmp($current, $value) === 0) {
            skip("{$key} از قبل درست است");
        } else {
            $lines[$index[$key]] = "{$key}={$value}";
            ok("{$key} از «{$current}» به «{$value}» تغییر کرد");
        }
    } else {
        $appended[] = "{$key}={$value}";
        ok("{$key}={$value} اضافه شد");
    }
}

if ($appended !== []) {
    $lines[] = '# ریدایرکت HTTP به HTTPS و HSTS (TASK-014)';
    foreach ($appended as $line) {
        $lines[] = $line;
    }
}

$newEnv = implode("\n", $lines);
if (substr($newEnv, -1) !== "\n") {
    $newEnv .= "\n";
}
if (file_put_contents($envPath, $newEnv) === false) {
    fail('نوشتن .env ممکن نشد.');
}

// ── ۲. میدل‌ور ───────────────────────────────────────────────────────────────
say('۲/۶ — میدل‌ور ForceHttps');

$middlewarePath = $app.'/app/Http/Middleware/ForceHttps.php';
if (! is_dir(dirname($middlewarePath)) && ! mkdir(dirname($middlewarePath), 0755, true)) {
    fail('پوشهٔ Middleware ساخته نشد.');
}

$middleware = <<<'PHP'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * همهٔ درخواست‌ها را روی HTTPS می‌نشاند و هدر HSTS می‌فرستد.
 *
 * چرا لازم است: کوکی نشست با پرچم Secure صادر می‌شود، پس اگر کاربری با
 * http:// وارد شود مرورگر کوکی را برنمی‌گرداند و ورود شکست می‌خورد.
 * ریدایرکت در سطح برنامه انجام می‌شود تا اگر روزی مقصد استقرار عوض شد
 * (ابر مدیریت‌شده به‌جای cPanel) همان رفتار حفظ شود.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.force_https')) {
            return $next($request);
        }

        if (! $request->isSecure()) {
            // چالش تمدید SSL (ACME) باید روی همان http بماند، وگرنه تمدید خودکار می‌شکند.
            if ($request->is('.well-known/*')) {
                return $next($request);
            }

            return $this->redirectToHttps($request);
        }

        $response = $next($request);

        $maxAge = (int) config('app.hsts_max_age', 31536000);
        $value = 'max-age='.$maxAge;

        if (config('app.hsts_include_subdomains', true)) {
            $value .= '; includeSubDomains';
        }

        $response->headers->set('Strict-Transport-Security', $value);

        return $response;
    }

    /**
     * ۳۰۱ برای متدهای امن و ۳۰۸ برای بقیه.
     *
     * ۳۰۱ روی POST اکثر مرورگرها را مجبور می‌کند درخواست را به GET تبدیل کند؛
     * ۳۰۸ متد و بدنه را نگه می‌دارد، پس فرم ورود روی http داده از دست نمی‌رود.
     */
    private function redirectToHttps(Request $request): Response
    {
        $target = 'https://'.$request->getHttpHost().$request->getRequestUri();

        $status = $request->isMethodSafe() ? 301 : 308;

        return redirect()->away($target, $status);
    }
}

PHP;

if (file_put_contents($middlewarePath, $middleware) === false) {
    fail('نوشتن میدل‌ور ممکن نشد.');
}
ok('app/Http/Middleware/ForceHttps.php نوشته شد');

// ── ۳. config/app.php ────────────────────────────────────────────────────────
say('۳/۶ — کلیدهای config/app.php');

$configPath = $app.'/config/app.php';
$config = file_get_contents($configPath);
if ($config === false) {
    fail('خواندن config/app.php ممکن نشد.');
}

if (str_contains($config, "'force_https'")) {
    skip('کلیدها از قبل هستند');
} else {
    $anchor = "'name' => env('APP_NAME', 'Laravel'),";
    if (! str_contains($config, $anchor)) {
        fail('لنگر config/app.php پیدا نشد؛ دستی اضافه کن: force_https / hsts_max_age / hsts_include_subdomains');
    }

    $insert = $anchor."\n\n"
        ."    'force_https' => (bool) env('FORCE_HTTPS', false),\n"
        ."    'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),\n"
        ."    'hsts_include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', true),";

    $config = str_replace($anchor, $insert, $config);
    if (file_put_contents($configPath, $config) === false) {
        fail('نوشتن config/app.php ممکن نشد.');
    }
    ok('سه کلید اضافه شد');
}

// ── ۴. bootstrap/app.php ────────────────────────────────────────────────────
say('۴/۶ — ثبت global میدل‌ور در bootstrap/app.php');

$bootstrapPath = $app.'/bootstrap/app.php';
$bootstrap = file_get_contents($bootstrapPath);
if ($bootstrap === false) {
    fail('خواندن bootstrap/app.php ممکن نشد.');
}

if (str_contains($bootstrap, 'ForceHttps')) {
    skip('از قبل ثبت شده');
} else {
    if (! str_contains($bootstrap, 'use App\Http\Middleware\ForceHttps;')) {
        $bootstrap = preg_replace(
            '/^<\?php\s*/',
            "<?php\n\nuse App\\Http\\Middleware\\ForceHttps;\n",
            $bootstrap,
            1
        ) ?? $bootstrap;
    }

    $hook = '->withMiddleware(function (Middleware $middleware): void {';
    if (! str_contains($bootstrap, $hook)) {
        fail('لنگر withMiddleware در bootstrap/app.php پیدا نشد.');
    }

    $bootstrap = str_replace(
        $hook,
        $hook."\n        \$middleware->prepend(ForceHttps::class);\n",
        $bootstrap
    );

    if (file_put_contents($bootstrapPath, $bootstrap) === false) {
        fail('نوشتن bootstrap/app.php ممکن نشد.');
    }
    ok('میدل‌ور به‌صورت global prepend ثبت شد');
}

// ── ۵. public/.htaccess ─────────────────────────────────────────────────────
say('۵/۶ — بلاک ریدایرکت و HSTS در public/.htaccess');

$htaccessPath = $app.'/public/.htaccess';
$htaccess = is_file($htaccessPath) ? (string) file_get_contents($htaccessPath) : '';

if (str_contains($htaccess, 'Strict-Transport-Security')) {
    skip('از قبل هست');
} else {
    $block = <<<'HTACCESS'
# ── ریدایرکت HTTP به HTTPS ─────────────────────────────────────────────
# مسیر چالش تمدید SSL (AutoSSL/ACME) باید روی http بماند، وگرنه تمدید می‌شکند.
# GET/HEAD با ۳۰۱ و بقیهٔ متدها با ۳۰۸ می‌روند تا بدنهٔ فرم ورود گم نشود.
<IfModule mod_rewrite.c>
    RewriteEngine On

    RewriteCond %{HTTPS} !=on
    RewriteCond %{REQUEST_URI} !^/\.well-known/
    RewriteCond %{REQUEST_METHOD} =GET [OR]
    RewriteCond %{REQUEST_METHOD} =HEAD
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    RewriteCond %{HTTPS} !=on
    RewriteCond %{REQUEST_URI} !^/\.well-known/
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=308]
</IfModule>

<IfModule mod_headers.c>
    # HSTS فقط روی پاسخ‌های امن.
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains" env=HTTPS
</IfModule>

HTACCESS;

    if (file_put_contents($htaccessPath, $block.$htaccess) === false) {
        fail('نوشتن .htaccess ممکن نشد.');
    }
    ok('بلاک به ابتدای .htaccess اضافه شد');
}

// ── ۶. کش ───────────────────────────────────────────────────────────────────
say('۶/۶ — بازسازی کش لاراول (FORCE_HTTPS فقط بعد از این فعال می‌شود)');

$php = PHP_BINARY;
$artisan = $app.'/artisan';
$checks = [];

foreach (['config:clear', 'route:clear', 'view:clear', 'config:cache'] as $command) {
    $output = [];
    $status = 1;
    exec(escapeshellarg($php).' '.escapeshellarg($artisan).' '.$command.' 2>&1', $output, $status);
    $checks[$command] = $status === 0;
    echo '  '.($status === 0 ? '✓' : '✗')." artisan {$command}\n";
}

if (in_array(false, $checks, true)) {
    echo "\n  ! یکی از دستورهای کش شکست خورد؛ خروجی بالا را بفرست.\n";
}

// ── گزارش ───────────────────────────────────────────────────────────────────
echo "\n▸ پایان\n";
echo "  اکنون از هر دستگاهی تست کن:\n";
echo "    curl -I http://failyar.ir/login    → 301 و Location به https\n";
echo "    curl -I https://failyar.ir/login   → 200 و هدر Strict-Transport-Security\n";
echo "\n  برگشت: خط FORCE_HTTPS=false در .env یا بازگرداندن .env.bak-{$stamp}\n";
