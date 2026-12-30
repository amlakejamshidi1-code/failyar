<?php

namespace Tests\Feature\Console;

use App\Models\Agency;
use App\Models\Amenity;
use App\Models\Tag;
use App\Models\User;
use App\Support\AmenityGroups;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * دستور agency:create — تنها راه ساخت آژانس مشتری صفر همراه مدیر آن.
 */
class CreateAgencyCommandTest extends TestCase
{
    use RefreshDatabase;

    private function createAgency(string $phone = '۰۹۱۲۳۴۵۶۷۸۹'): int
    {
        return Artisan::call('agency:create', [
            '--agency' => 'آژانس مشتری صفر',
            '--name' => 'مدیر آزمون',
            '--phone' => $phone,
            '--password' => 'secret-password',
        ]);
    }

    public function test_command_creates_agency_and_manager_with_defaults(): void
    {
        $this->assertSame(0, $this->createAgency());

        $agency = Agency::query()->firstOrFail();
        $this->assertSame('آژانس مشتری صفر', $agency->name);
        $this->assertTrue($agency->isActive());

        $manager = User::query()->firstOrFail();
        $this->assertSame('09123456789', $manager->phone);
        $this->assertSame($agency->id, $manager->agency_id);
        $this->assertSame(User::ROLE_MANAGER, $manager->role);
        $this->assertSame(User::STATUS_ACTIVE, $manager->status);
        $this->assertTrue(password_verify('secret-password', $manager->password));

        $amenities = Amenity::withoutGlobalScope('agency')->where('agency_id', $agency->id)->orderBy('id')->get();
        $tags = Tag::withoutGlobalScope('agency')->where('agency_id', $agency->id)->get();

        $this->assertSame(count(AmenityGroups::keys()), $amenities->count());
        $this->assertSame(AmenityGroups::keys(), $amenities->pluck('slug')->all());
        $this->assertSame(5, $tags->count());
    }

    public function test_command_rejects_a_duplicate_phone(): void
    {
        $this->assertSame(0, $this->createAgency());
        $this->assertSame(1, $this->createAgency());
        $this->assertSame(1, Agency::query()->count());
        $this->assertSame(1, User::query()->count());
    }

    public function test_command_rejects_an_invalid_phone(): void
    {
        $this->assertSame(1, $this->createAgency('12345'));
        $this->assertSame(0, Agency::query()->count());
        $this->assertSame(0, User::query()->count());
    }
}
