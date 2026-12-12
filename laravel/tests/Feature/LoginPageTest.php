<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    private function css(): string
    {
        return (string) file_get_contents(public_path('css/app.css'));
    }

    public function test_login_page_is_reachable(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_login_page_is_persian_and_rtl(): void
    {
        $this->get('/login')
            ->assertSee('<html lang="fa" dir="rtl">', false)
            ->assertSee('خوش آمدید');
    }

    public function test_login_page_loads_iranyekan_font_and_styles(): void
    {
        $this->get('/login')
            ->assertSee('fonts/IRANYekan-Regular.ttf', false)
            ->assertSee('css/app.css', false)
            ->assertSee('js/login.js', false);
    }

    public function test_font_files_exist_in_public_fonts(): void
    {
        foreach (['Regular', 'Medium', 'Bold'] as $weight) {
            $this->assertFileExists(public_path("fonts/IRANYekan-{$weight}.ttf"));
        }
    }

    public function test_css_uses_lime_frost_palette_tokens(): void
    {
        $css = strtolower($this->css());

        foreach ([
            '--color-primary: #84cc16',
            '--color-primary-dark: #4d7c0f',
            '--color-primary-soft: #f0fbe4',
            '--color-text: #0f172a',
            '--color-muted: #64748b',
            '--color-border: #e2e8f0',
            '--color-bg: #ffffff',
            '--color-surface: #f8fafc',
            '--color-success: #10b981',
            '--color-warning: #d97706',
            '--color-danger: #dc2626',
        ] as $token) {
            $this->assertStringContainsString($token, $css);
        }
    }

    public function test_old_blue_palette_is_gone(): void
    {
        $css = strtolower($this->css());

        $this->assertStringNotContainsString('#1f6feb', $css);
        $this->assertStringNotContainsString('#1a5fd0', $css);

        $this->get('/login')
            ->assertDontSee('1f6feb', false)
            ->assertDontSee('1a5fd0', false);
    }

    public function test_only_iranyekan_font_is_declared(): void
    {
        $css = $this->css();

        preg_match_all('/font-family:\s*"([^"]+)"/', $css, $matches);
        $families = array_values(array_unique($matches[1]));

        $this->assertSame(['IRANYekan'], $families);
        $this->assertStringNotContainsString('Vazir', $css);
        $this->assertStringNotContainsString('IRANYekanX', $css);
    }

    public function test_login_page_has_no_sample_data(): void
    {
        $response = $this->get('/login');

        foreach ([
            '09121234567',
            'آژانس پارس',
            'P-1042',
            'test@example.com',
            '۱۸.۵',
        ] as $sample) {
            $response->assertDontSee($sample);
        }

        $response->assertSee('09xxxxxxxxx');
    }

    public function test_login_page_contains_main_controls(): void
    {
        $this->get('/login')
            ->assertSee('ورود به پنل')
            ->assertSee('ورود با رمز یکبار مصرف')
            ->assertSee('مرا به خاطر بسپار')
            ->assertSee('رمز عبور را فراموش کرده‌اید؟')
            ->assertSee('+98 ایران')
            ->assertSee('data-toggle-password', false)
            ->assertSee('aria-label="نمایش رمز عبور"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee('maxlength="11"', false);
    }

    public function test_login_form_posts_to_the_login_route_and_button_is_enabled(): void
    {
        $this->get('/login')
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('type="submit" data-submit-button', false)
            ->assertSee('name="phone"', false);
    }

    public function test_mobile_field_is_ltr_and_password_is_masked(): void
    {
        $response = $this->get('/login');

        $response->assertSee('type="password"', false);
        $response->assertSee('autocomplete="username"', false);
        $response->assertSee('autocomplete="current-password"', false);
        $response->assertSee('inputmode="numeric"', false);
    }
}
