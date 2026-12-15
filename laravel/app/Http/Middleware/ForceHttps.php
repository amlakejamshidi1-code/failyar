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
