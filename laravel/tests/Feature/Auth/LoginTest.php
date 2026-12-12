<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_user_can_login_with_phone_and_password(): void
    {
        $user = $this->createUser($this->createAgency());

        $response = $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_accepts_persian_digits_and_plus_98_prefix(): void
    {
        $user = $this->createUser($this->createAgency());

        $persian = strtr($user->phone, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);

        $this->post('/login', [
            'phone' => $persian,
            'password' => $this->plainPassword,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        Auth::logout();

        $this->post('/login', [
            'phone' => '+98 '.substr($user->phone, 1),
            'password' => $this->plainPassword,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected_with_persian_message(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
        $this->assertSame(
            'شماره موبایل یا رمز عبور نادرست است.',
            session('errors')->first('phone')
        );
    }

    public function test_unknown_phone_returns_the_same_generic_message(): void
    {
        $this->post('/login', [
            'phone' => '09120000000',
            'password' => $this->plainPassword,
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
        $this->assertSame(
            'شماره موبایل یا رمز عبور نادرست است.',
            session('errors')->first('phone')
        );
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->createUser($this->createAgency(), ['status' => User::STATUS_INACTIVE]);

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
        $this->assertStringContainsString('غیرفعال', (string) session('errors')->first('phone'));
    }

    public function test_user_of_inactive_agency_cannot_login(): void
    {
        $user = $this->createUser($this->createAgency(['status' => 'inactive']));

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
        $this->assertStringContainsString('غیرفعال', (string) session('errors')->first('phone'));
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = $this->createUser($this->createAgency());

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'phone' => $user->phone,
                'password' => 'wrong-password',
            ]);
        }

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
        ])->assertSessionHasErrors('phone');

        $this->assertGuest();
        $this->assertStringContainsString('بیش از حد مجاز', (string) session('errors')->first('phone'));
    }

    public function test_remember_me_creates_a_recaller_cookie(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
            'remember' => '1',
        ])->assertCookie(Auth::guard('web')->getRecallerName());
    }

    public function test_agency_id_in_the_request_body_is_ignored(): void
    {
        $agency = $this->createAgency();
        $otherAgency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
            'agency_id' => $otherAgency->id,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertSame($agency->id, Auth::user()->agency_id);
    }

    public function test_phone_is_required_and_must_be_valid(): void
    {
        $this->post('/login', ['phone' => '', 'password' => 'x'])
            ->assertSessionHasErrors('phone');

        $this->post('/login', ['phone' => '12345', 'password' => 'x'])
            ->assertSessionHasErrors('phone');

        $this->assertGuest();
    }
}
