<?php

namespace Tests\Feature\Tenancy;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class BelongsToAgencyTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('agency_scoped_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agency_id');
            $table->string('name');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('agency_scoped_records');

        parent::tearDown();
    }

    public function test_queries_are_limited_to_the_current_users_agency(): void
    {
        $agencyA = $this->createAgency();
        $agencyB = $this->createAgency();

        DB::table('agency_scoped_records')->insert([
            ['agency_id' => $agencyA->id, 'name' => 'رکورد آژانس الف', 'created_at' => now(), 'updated_at' => now()],
            ['agency_id' => $agencyB->id, 'name' => 'رکورد آژانس ب', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($this->createUser($agencyA));

        $this->assertSame(1, ScopedRecord::query()->count());
        $this->assertSame('رکورد آژانس الف', ScopedRecord::query()->first()?->name);
        $this->assertNull(ScopedRecord::query()->where('name', 'رکورد آژانس ب')->first());
    }

    public function test_guest_sees_no_records(): void
    {
        DB::table('agency_scoped_records')->insert([
            'agency_id' => $this->createAgency()->id,
            'name' => 'رکورد',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(0, ScopedRecord::query()->count());
    }

    public function test_agency_id_is_filled_from_the_authenticated_user(): void
    {
        $agency = $this->createAgency();

        $this->actingAs($this->createUser($agency));

        $record = ScopedRecord::create(['name' => 'رکورد جدید']);

        $this->assertSame($agency->id, $record->agency_id);
        $this->assertSame($agency->id, $record->agency->id);
    }

    public function test_creating_a_record_for_another_agency_is_forbidden(): void
    {
        $agency = $this->createAgency();
        $otherAgency = $this->createAgency();

        $this->actingAs($this->createUser($agency));

        $this->expectException(LogicException::class);

        ScopedRecord::create([
            'name' => 'تلاش برای آژانس دیگر',
            'agency_id' => $otherAgency->id,
        ]);
    }

    public function test_request_like_agency_id_cannot_switch_agency_and_writes_nothing(): void
    {
        $agency = $this->createAgency();
        $otherAgency = $this->createAgency();

        $this->actingAs($this->createUser($agency));

        try {
            // ورودی شبیه به درخواست کاربر: نباید بتواند آژانس را عوض کند.
            ScopedRecord::create([
                'name' => 'رکورد',
                'agency_id' => $otherAgency->id,
            ]);
            $this->fail('ثبت رکورد برای آژانس دیگر باید رد شود.');
        } catch (LogicException) {
            // انتظار می‌رفت.
        }

        $this->assertSame(0, DB::table('agency_scoped_records')->count());
    }
}
