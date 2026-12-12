<?php

namespace Tests\Unit;

use App\Support\AmenityGroups;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AmenityGroupsTest extends TestCase
{
    #[Test]
    public function groups_are_defined_and_labeled(): void
    {
        $groups = AmenityGroups::all();

        $this->assertArrayHasKey('general', $groups);
        $this->assertArrayHasKey('security', $groups);
        $this->assertArrayHasKey('comfort', $groups);
        $this->assertArrayHasKey('utility', $groups);
        $this->assertArrayHasKey('other', $groups);

        $this->assertSame('عمومی', AmenityGroups::label('general'));
        $this->assertSame('امنیت و ایمنی', AmenityGroups::label('security'));
        $this->assertSame('راحتی و رفاه', AmenityGroups::label('comfort'));
        $this->assertSame('سرویس و زیرساخت', AmenityGroups::label('utility'));
        $this->assertSame('سایر', AmenityGroups::label('other'));
        $this->assertSame('—', AmenityGroups::label(null));
        $this->assertSame('unknown', AmenityGroups::label('unknown'));
    }

    #[Test]
    public function keys_returns_all_group_keys(): void
    {
        $keys = AmenityGroups::keys();

        $this->assertIsArray($keys);
        $this->assertContains('general', $keys);
        $this->assertContains('security', $keys);
        $this->assertContains('comfort', $keys);
        $this->assertContains('utility', $keys);
        $this->assertContains('other', $keys);
        $this->assertCount(5, $keys);
    }
}
