<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * باگ واقعی ۲۰۲۶-۱۲-۱۶: در سایدبار موبایل، آیتم «تغییر رمز عبور» زیر
 * نوار پایینی می‌افتاد. کاربر آن را می‌دید ولی لمس به فوتر می‌خورد و صفحه
 * باز نمی‌شد.
 *
 * علت: .app-nav با flex:1 فقط خودش اسکرول می‌خورد. روی صفحه‌های کوتاه
 * (۳۹۰×۶۴۰ و کمتر) ارتفاع فوتر بیشتر از فضای باقی‌مانده می‌شد و آخرین
 * آیتم‌های منو زیرش می‌رفتند.
 *
 * این تست همان قاعده را قفل می‌کند: در مدیا موبایل، اسکرول باید روی
 * .app-sidebar باشد و .app-nav ارتفاع طبیعی (غیر flex) بگیرد.
 */
class MobileSidebarCssTest extends TestCase
{
    private function css(): string
    {
        return (string) file_get_contents(public_path('css/app.css'));
    }

    /**
     * بلوک @media (max-width: 767px) را که مربوط به سایدبار است پیدا می‌کند.
     *
     * app.css چند مدیای هم‌عرض دارد (یکی برای صفحهٔ ورود)؛ فقط آن‌که
     * .app-sidebar را تعریف می‌کند به این باگ مربوط است.
     */
    private function mobileBlock(): string
    {
        $css = $this->css();
        $needle = '@media (max-width: 767px)';
        $offset = 0;

        while (($start = strpos($css, $needle, $offset)) !== false) {
            $block = $this->blockFrom($css, $start);

            if (str_contains($block, '.app-sidebar')) {
                return $block;
            }

            $offset = $start + strlen($needle);
        }

        $this->fail('بلوک موبایل مربوط به سایدبار در app.css پیدا نشد.');
    }

    /** از «}» اول تا «}» هم‌ترازِ بلوک را برمی‌گرداند. */
    private function blockFrom(string $css, int $start): string
    {
        $depth = 0;
        $length = strlen($css);

        for ($i = $start; $i < $length; $i++) {
            if ($css[$i] === '{') {
                $depth++;
            } elseif ($css[$i] === '}') {
                $depth--;

                if ($depth === 0) {
                    return substr($css, $start, $i - $start + 1);
                }
            }
        }

        $this->fail('بلوک موبایل بسته نشده است.');
    }

    public function test_mobile_sidebar_scrolls_as_a_whole(): void
    {
        $block = $this->mobileBlock();

        $this->assertMatchesRegularExpression(
            '/\.app-sidebar\s*\{[^}]*overflow-y:\s*auto/',
            $block,
            'سایدبار موبایل باید خودش اسکرول شود تا فوتر روی آیتم‌های آخر نیفتد.'
        );
    }

    public function test_mobile_nav_does_not_own_the_scroll(): void
    {
        $block = $this->mobileBlock();

        $this->assertMatchesRegularExpression(
            '/\.app-nav\s*\{[^}]*flex:\s*0\s+0\s+auto/',
            $block,
            '.app-nav در موبایل نباید flex:1 بگیرد؛ وگرنه ارتفاعش به فضای باقی‌مانده محدود می‌شود.'
        );

        $this->assertMatchesRegularExpression(
            '/\.app-nav\s*\{[^}]*overflow-y:\s*visible/',
            $block,
            '.app-nav در موبایل نباید اسکرول خودش را داشته باشد؛ اسکرول مال سایدبار است.'
        );
    }

    public function test_desktop_nav_still_keeps_its_own_scroll(): void
    {
        $css = $this->css();

        // قاعدهٔ پایهٔ دسکتاپ باید دست‌نخورده بماند.
        $this->assertMatchesRegularExpression(
            '/\.app-nav\s*\{[^}]*flex:\s*1/',
            $css,
            'روی دسکتاپ منو باید فضای باقی‌مانده را پر کند.'
        );
    }
}
