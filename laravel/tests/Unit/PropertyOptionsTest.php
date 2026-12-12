<?php

namespace Tests\Unit;

use App\Support\PropertyOptions;
use Tests\TestCase;

class PropertyOptionsTest extends TestCase
{
    public function test_it_exposes_required_option_groups(): void
    {
        $this->assertSame(['residential', 'commercial', 'office', 'land'], PropertyOptions::listingSectionKeys());
        $this->assertContains('apartment', PropertyOptions::propertyTypeKeys());
        $this->assertSame(['sale', 'rent'], PropertyOptions::dealTypeKeys());
    }

    public function test_it_returns_persian_labels(): void
    {
        $this->assertSame('مسکونی', PropertyOptions::listingSectionLabel('residential'));
        $this->assertSame('رهن و اجاره', PropertyOptions::dealTypeLabel('rent'));
        $this->assertSame('آرشیو', PropertyOptions::statusLabel('archived'));
        $this->assertSame('—', PropertyOptions::propertyTypeLabel(null));
    }
}
