<?php

namespace Tests\Feature\Sms;

use App\Sms\FakeSender;
use App\Sms\SmsException;
use App\Sms\SmsIrSender;
use App\Sms\SmsManager;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * فاز A: زیرساخت پیامک.
 *
 * این آزمون‌ها رفتار درایورها و سقف‌های امنیتی را قفل می‌کنند. مهم‌ترینشان
 * دو مورد است: درایور log در تولید ممنوع باشد، و کلید API هرگز در پیام
 * خطا یا لاگ نیاید.
 */
class SmsDriverTest extends TestCase
{
    private const KEY = 'test-api-key-value';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sms.smsir.api_key' => self::KEY,
            'sms.smsir.template_id' => 123456,
        ]);
    }

    private function manager(): SmsManager
    {
        return $this->app->make(SmsManager::class);
    }

    public function test_log_driver_writes_the_code_to_the_log_without_network(): void
    {
        Http::fake();

        config(['sms.driver' => 'log']);
        Log::spy();

        $this->manager()->driver()->sendVerificationCode('09121234567', '654321');

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $context['code'] === '654321');

        Http::assertNothingSent();
    }

    public function test_log_driver_masks_the_mobile_number(): void
    {
        config(['sms.driver' => 'log']);
        Log::spy();

        $this->manager()->driver()->sendVerificationCode('09121234567', '654321');

        Log::shouldHaveReceived('info')
            ->withArgs(fn (string $message, array $context): bool => $context['mobile'] === '0912***4567');
    }

    public function test_log_driver_is_refused_in_production(): void
    {
        config(['sms.driver' => 'log']);
        $this->app['env'] = 'production';

        $this->expectException(SmsException::class);
        $this->expectExceptionMessageMatches('/production/');

        $this->manager()->driver();
    }

    public function test_smsir_driver_is_the_configured_class(): void
    {
        config(['sms.driver' => 'smsir']);

        $this->assertInstanceOf(SmsIrSender::class, $this->manager()->driver());
    }

    public function test_smsir_driver_posts_the_expected_payload_and_header(): void
    {
        Http::fake(['api.sms.ir/*' => Http::response(['status' => 1, 'message' => 'موفق', 'data' => ['messageId' => 1]])]);

        config(['sms.driver' => 'smsir']);

        $this->manager()->driver()->sendVerificationCode('09121234567', '111222');

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.sms.ir/v1/send/verify'
                && $request->hasHeader('x-api-key', self::KEY)
                && $body['mobile'] === '09121234567'
                && $body['templateId'] === 123456
                && $body['parameters'] === [['name' => 'Code', 'value' => '111222']];
        });
    }

    public function test_smsir_error_message_never_contains_the_api_key(): void
    {
        Http::fake(['api.sms.ir/*' => Http::response([
            'status' => 113,
            'message' => 'قالب یافت نشد',
            'data' => null,
        ], 400)]);

        config(['sms.driver' => 'smsir']);

        try {
            $this->manager()->driver()->sendVerificationCode('09121234567', '111222');
            $this->fail('انتظار استثنا داشتیم.');
        } catch (SmsException $exception) {
            $this->assertStringContainsString('113', $exception->getMessage());
            $this->assertStringContainsString('قالب یافت نشد', $exception->getMessage());
            $this->assertStringNotContainsString(self::KEY, $exception->getMessage());
        }
    }

    public function test_smsir_requires_an_api_key(): void
    {
        config(['sms.driver' => 'smsir', 'sms.smsir.api_key' => null]);

        $this->expectException(SmsException::class);
        $this->expectExceptionMessageMatches('/SMSIR_API_KEY/');

        $this->manager()->driver();
    }

    public function test_fake_driver_keeps_the_code_in_memory(): void
    {
        Http::fake();

        config(['sms.driver' => 'fake']);

        $sender = $this->manager()->driver();
        $sender->sendVerificationCode('09121234567', '999888');

        $this->assertInstanceOf(FakeSender::class, $sender);
        $this->assertSame('999888', $sender->lastCodeFor('09121234567'));
        $this->assertNull($sender->lastCodeFor('09120000000'));
        Http::assertNothingSent();
    }

    public function test_fake_driver_is_a_single_instance_shared_through_the_container(): void
    {
        config(['sms.driver' => 'fake']);

        $this->manager()->driver()->sendVerificationCode('09121234567', '123456');

        // همان نمونه‌ای که سرویس در آن نوشت باید از کانتینر خوانده شود؛
        // وگرنه آزمون بعدی هیچ کدی نمی‌بیند.
        $this->assertSame('123456', $this->app->make(FakeSender::class)->lastCodeFor('09121234567'));
    }

    public function test_unknown_driver_fails_loudly_and_lists_the_valid_ones(): void
    {
        config(['sms.driver' => 'telegram']);

        $this->expectException(SmsException::class);
        $this->expectExceptionMessageMatches('/telegram.*log.*smsir.*fake/s');

        $this->manager()->driver();
    }

    public function test_sms_test_command_requires_a_mobile_number(): void
    {
        $this->artisan('sms:test')
            ->expectsOutputToContain('شمارهٔ گیرنده را بدهید')
            ->assertExitCode(1);
    }

    public function test_sms_test_command_rejects_an_invalid_number(): void
    {
        $this->artisan('sms:test', ['mobile' => '12345'])
            ->expectsOutputToContain('معتبر نیست')
            ->assertExitCode(1);
    }

    public function test_sms_test_command_with_the_log_driver_prints_the_code_and_exits_clean(): void
    {
        config(['sms.driver' => 'log']);

        $this->artisan('sms:test', ['mobile' => '09121234567', '--code' => '246810'])
            ->expectsOutputToContain('log')
            ->expectsOutputToContain('246810')
            ->assertExitCode(0);
    }

    public function test_sms_test_command_with_the_smsir_driver_reports_success(): void
    {
        Http::fake(['api.sms.ir/*' => Http::response(['status' => 1, 'message' => 'موفق', 'data' => ['messageId' => 7]])]);

        $this->artisan('sms:test', ['mobile' => '09121234567', '--driver' => 'smsir'])
            ->expectsOutputToContain('smsir')
            ->assertExitCode(0);
    }

    public function test_sms_test_command_never_prints_the_code_on_the_smsir_driver(): void
    {
        Http::fake(['api.sms.ir/*' => Http::response(['status' => 1, 'message' => 'موفق', 'data' => []])]);

        // کد روی صفحه چاپ نمی‌شود، چون کاربر واقعی هم آن را از پیامک می‌خواند
        // و چاپ کردنش در خروجی ترمینال/لاگ همان لو رفتن است.
        $this->artisan('sms:test', ['mobile' => '09121234567', '--driver' => 'smsir', '--code' => '135790'])
            ->doesntExpectOutputToContain('135790')
            ->assertExitCode(0);
    }

    public function test_sms_test_command_reports_a_provider_failure_with_a_failing_exit_code(): void
    {
        Http::fake(['api.sms.ir/*' => Http::response(['status' => 113, 'message' => 'قالب یافت نشد'], 400)]);

        $this->artisan('sms:test', ['mobile' => '09121234567', '--driver' => 'smsir'])
            ->expectsOutputToContain('قالب یافت نشد')
            ->assertExitCode(1);
    }

    public function test_limits_are_present_and_are_not_disableable_by_env(): void
    {
        $limits = config('sms.limits');

        $this->assertSame(200, $limits['daily_total']);
        $this->assertSame(5, $limits['code_attempts']);
        $this->assertSame(120, $limits['code_ttl_seconds']);
        $this->assertSame(3, $limits['per_phone_per_window']);
        $this->assertSame(10, $limits['per_ip_per_window']);
    }

    public function test_otp_login_is_off_by_default(): void
    {
        // پیش‌فرض باید خاموش باشد، وگرنه یک نصب تازه بدون قالب تأییدشده
        // شروع می‌کند به خریدن پیامک شکست‌خورده.
        $this->assertFalse((bool) config('sms.otp_enabled'));
    }

    public function test_no_file_in_the_sms_namespace_contains_a_hardcoded_key(): void
    {
        $files = glob(app_path('Sms').'/*.php') ?: [];

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $content = (string) file_get_contents($file);

            $this->assertStringNotContainsString(self::KEY, $content, basename($file));

            // هر رشتهٔ طولانی شبیه کلید هم ممنوع است.
            $this->assertDoesNotMatchRegularExpression(
                '/[\'"][A-Za-z0-9]{40,}[\'"]/',
                $content,
                basename($file).' یک رشتهٔ طولانی شبیه کلید دارد.',
            );
        }
    }

    public function test_production_env_template_documents_the_sms_keys(): void
    {
        $template = (string) file_get_contents(base_path('../06_DEPLOY/env.production.example'));

        $this->assertStringContainsString('SMS_DRIVER=', $template);
        $this->assertStringContainsString('SMSIR_API_KEY=', $template);
        $this->assertStringContainsString('SMS_OTP_ENABLED=', $template);
    }
}
