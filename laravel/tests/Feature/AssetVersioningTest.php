<?php

namespace Tests\Feature;

use App\Support\Assets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * باگ واقعی ۲۰۲۶-۱۲-۱۶: بعد از هر استقرار، کاربر هنوز CSS/JS قبلی را
 * می‌دید. مرورگر فایل استاتیک را بر اساس Last-Modified کش می‌کرد و آدرس
 * عوض نمی‌شد، پس نسخهٔ تازه هرگز گرفته نمی‌شد.
 *
 * این تست‌ها قاعده را قفل می‌کنند: هر آدرس استاتیک باید شمارهٔ نسخه
 * داشته باشد و این شماره با تغییر فایل عوض شود.
 */
class AssetVersioningTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_assets_url_appends_a_version(): void
    {
        $url = Assets::url('css/app.css');

        $this->assertMatchesRegularExpression('/\?v=\d+$/', $url, 'آدرس استاتیک باید ?v=<timestamp> داشته باشد.');
        $this->assertStringContainsString('css/app.css', $url);
    }

    public function test_version_matches_the_file_mtime(): void
    {
        $url = Assets::url('css/app.css');
        $expected = '?v='.filemtime(public_path('css/app.css'));

        $this->assertStringEndsWith($expected, $url);
    }

    public function test_missing_file_still_returns_a_plain_url(): void
    {
        $url = Assets::url('css/does-not-exist.css');

        $this->assertStringNotContainsString('?v=', $url);
        $this->assertStringContainsString('css/does-not-exist.css', $url);
    }

    public function test_layout_links_are_versioned(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/css\/app\.css\?v=\d+/', $html);
        $this->assertMatchesRegularExpression('/js\/app-shell\.js\?v=\d+/', $html);
    }

    public function test_login_page_links_are_versioned(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/css\/app\.css\?v=\d+/', $html);
        $this->assertMatchesRegularExpression('/js\/login\.js\?v=\d+/', $html);
    }

    public function test_views_do_not_call_asset_directly(): void
    {
        $offenders = [];

        foreach (glob(resource_path('views/**/*.blade.php')) as $file) {
            if (str_contains((string) file_get_contents($file), 'asset(')) {
                $offenders[] = str_replace(resource_path('views').'/', '', $file);
            }
        }

        $this->assertSame([], $offenders, 'ویوها باید از App\Support\Assets::url استفاده کنند تا نسخهٔ فایل در آدرس بیاید.');
    }
}
