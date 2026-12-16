<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_a_guest_gets_a_public_page_at_the_root_url(): void
    {
        // `/` دیگر ریدایرکت نیست؛ صفحهٔ عمومی محصول است (LandingPageTest).
        $this->get('/')->assertOk();
    }
}
