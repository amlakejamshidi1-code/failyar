<?php

namespace Tests\Feature;

use Tests\TestCase;

class ForceHttpsTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('FORCE_HTTPS');
        putenv('HSTS_MAX_AGE');
        putenv('HSTS_INCLUDE_SUBDOMAINS');

        parent::tearDown();
    }

    private function enableHttps(bool $includeSubdomains = true, int $maxAge = 31536000): void
    {
        config([
            'app.force_https' => true,
            'app.hsts_include_subdomains' => $includeSubdomains,
            'app.hsts_max_age' => $maxAge,
        ]);
    }

    public function test_plain_http_get_is_redirected_to_https_permanently(): void
    {
        $this->enableHttps();

        $this->get('http://failyar.ir/login')
            ->assertStatus(301)
            ->assertRedirect('https://failyar.ir/login');
    }

    public function test_redirect_keeps_the_full_path_and_query_string(): void
    {
        $this->enableHttps();

        $this->get('http://failyar.ir/customers?page=2&sort=name')
            ->assertRedirect('https://failyar.ir/customers?page=2&sort=name');
    }

    public function test_plain_http_post_uses_308_so_the_body_survives(): void
    {
        $this->enableHttps();

        $this->post('http://failyar.ir/login', ['mobile' => '1', 'password' => 'x'])
            ->assertStatus(308)
            ->assertRedirect('https://failyar.ir/login');
    }

    public function test_https_request_is_served_and_carries_hsts(): void
    {
        $this->enableHttps();

        $response = $this->get('https://failyar.ir/login');

        $response->assertOk();
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_hsts_respects_configured_max_age_and_subdomain_flag(): void
    {
        $this->enableHttps(includeSubdomains: false, maxAge: 600);

        $this->get('https://failyar.ir/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=600');
    }

    public function test_nothing_is_redirected_when_force_https_is_off(): void
    {
        config(['app.force_https' => false]);

        $this->get('http://failyar.ir/login')->assertOk();

        $this->get('http://failyar.ir/login')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_health_endpoint_is_not_broken_by_the_middleware(): void
    {
        $this->enableHttps();

        $this->get('https://failyar.ir/up')->assertOk();
    }

    public function test_acme_http_challenge_is_never_redirected(): void
    {
        $this->enableHttps();

        $this->get('http://failyar.ir/.well-known/acme-challenge/token123')
            ->assertNotFound();
    }

    public function test_production_env_file_enables_force_https(): void
    {
        $template = (string) file_get_contents(base_path('../06_DEPLOY/env.production.example'));

        $this->assertStringContainsString('FORCE_HTTPS=true', $template);
        $this->assertStringContainsString('APP_URL=https://failyar.ir', $template);
    }
}
