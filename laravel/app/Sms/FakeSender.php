<?php

namespace App\Sms;

/**
 * درایور آزمون: کد در حافظه نگه داشته می‌شود.
 *
 * چرا در حافظه و نه در یک mock: آزمون باید بتواند بعد از عبور از کل
 * جریان (کنترلر، سرویس، سقف‌ها) ببیند واقعاً چه کدی ساخته شد. با mock
 * فقط ثابت می‌شد متد صدا زده شد، نه اینکه کد درست است.
 */
final class FakeSender implements SmsSender
{
    /** @var list<array{mobile: string, code: string}> */
    private array $sent = [];

    public function sendVerificationCode(string $mobile, string $code): void
    {
        $this->sent[] = ['mobile' => $mobile, 'code' => $code];
    }

    public function name(): string
    {
        return 'fake';
    }

    /** آخرین کدی که به این شماره رفت، یا null. */
    public function lastCodeFor(string $mobile): ?string
    {
        for ($i = count($this->sent) - 1; $i >= 0; $i--) {
            if ($this->sent[$i]['mobile'] === $mobile) {
                return $this->sent[$i]['code'];
            }
        }

        return null;
    }

    /**
     * @return list<array{mobile: string, code: string}>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    public function count(): int
    {
        return count($this->sent);
    }

    public function reset(): void
    {
        $this->sent = [];
    }
}
