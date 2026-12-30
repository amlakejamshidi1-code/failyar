<?php

namespace Tests\Feature\Properties;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PropertyFilterTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        Property::factory()->create([
            'title' => 'آپارتمان نیاوران',
            'code' => 'P-2001',
            'listing_section' => 'residential',
            'area_name' => 'نیاوران',
            'area_sqm' => 180,
            'sale_price' => 20_000_000_000,
            'assigned_user_id' => $this->manager->id,
            'agency_id' => $this->manager->agency_id,
        ]);

        Property::factory()->create([
            'title' => 'مغازهٔ تجریش',
            'code' => 'P-2002',
            'listing_section' => 'commercial',
            'property_type' => 'shop',
            'area_name' => 'تجریش',
            'area_sqm' => 60,
            'sale_price' => 5_000_000_000,
            'assigned_user_id' => $this->manager->id,
            'agency_id' => $this->manager->agency_id,
        ]);

        Property::factory()->rent()->create([
            'title' => 'اجارهٔ ونک',
            'code' => 'P-2003',
            'area_name' => 'ونک',
            'area_sqm' => 100,
            'deposit_amount' => 1_000_000_000,
            'monthly_rent' => 40_000_000,
            'assigned_user_id' => $this->manager->id,
            'agency_id' => $this->manager->agency_id,
        ]);

        Property::factory()->archived()->create([
            'title' => 'فایل آرشیوی',
            'code' => 'P-2004',
            'area_name' => 'ونک',
            'assigned_user_id' => $this->manager->id,
            'agency_id' => $this->manager->agency_id,
        ]);
    }

    public function test_search_by_code_with_persian_digits(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?q='.urlencode('P-۲۰۰۲'))
            ->assertOk()
            ->assertSee('مغازهٔ تجریش')
            ->assertDontSee('آپارتمان نیاوران')
            ->assertDontSee('اجارهٔ ونک');
    }

    public function test_search_by_title(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?q='.urlencode('نیاوران'))
            ->assertOk()
            ->assertSee('آپارتمان نیاوران')
            ->assertDontSee('مغازهٔ تجریش');
    }

    public function test_filter_by_section(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?section=commercial')
            ->assertOk()
            ->assertSee('مغازهٔ تجریش')
            ->assertDontSee('آپارتمان نیاوران');
    }

    public function test_filter_by_area_name(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?area='.urlencode('ونک'))
            ->assertOk()
            ->assertSee('اجارهٔ ونک')
            ->assertDontSee('آپارتمان نیاوران');
    }

    public function test_search_q_includes_area_name(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?q='.urlencode('ونک'))
            ->assertOk()
            ->assertSee('اجارهٔ ونک')
            ->assertDontSee('آپارتمان نیاوران')
            ->assertDontSee('مغازهٔ تجریش');
    }

    public function test_filter_by_price_range_uses_sale_and_deposit(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?price_min=900000000&price_max=1100000000')
            ->assertOk()
            ->assertSee('اجارهٔ ونک')
            ->assertDontSee('آپارتمان نیاوران')
            ->assertDontSee('مغازهٔ تجریش');
    }

    public function test_filter_by_area_size(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?area_min=150&area_max=200')
            ->assertOk()
            ->assertSee('آپارتمان نیاوران')
            ->assertDontSee('مغازهٔ تجریش');
    }

    public function test_archived_properties_are_hidden_by_default_and_shown_on_request(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties')
            ->assertOk()
            ->assertDontSee('فایل آرشیوی');

        $this->actingAs($this->manager)
            ->get('/properties?archived=1')
            ->assertOk()
            ->assertSee('فایل آرشیوی')
            ->assertSee('آپارتمان نیاوران');
    }

    public function test_no_results_state_is_explicit(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?q='.urlencode('وجود ندارد'))
            ->assertOk()
            ->assertSee('موردی با این مشخصات پیدا نشد.')
            ->assertSee('پاک کردن فیلترها');
    }

    public function test_search_accepts_persian_area_terms_like_saadat_and_returns_200(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?q='.urlencode('سعادت'))
            ->assertOk()
            ->assertDontSee('آپارتمان نیاوران');
    }

    public function test_search_accepts_persian_area_terms_like_adat_and_returns_200(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?q='.urlencode('عادت'))
            ->assertOk()
            ->assertDontSee('آپارتمان نیاوران');
    }

    public function test_empty_agency_state_is_explicit(): void
    {
        $emptyManager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($emptyManager)
            ->get('/properties')
            ->assertOk()
            ->assertSee('هنوز ملکی ثبت نشده است.');
    }

    public function test_active_filters_are_listed_with_a_clear_link(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties?section=commercial&q='.urlencode('تجریش'))
            ->assertOk()
            ->assertSee('بخش: تجاری')
            ->assertSee('جست‌وجو: تجریش')
            ->assertSee('پاک کردن فیلترها');
    }

    public function test_archived_count_is_shown_next_to_the_archived_filter(): void
    {
        $this->actingAs($this->manager)
            ->get('/properties')
            ->assertOk()
            ->assertViewHas('archivedCount', 1)
            ->assertSee('شامل آرشیوها')
            ->assertSee('(۱)');
    }

    public function test_archived_count_is_agency_and_visibility_scoped(): void
    {
        $otherAgency = $this->createAgency();
        $otherManager = $this->createUser($otherAgency, ['role' => User::ROLE_MANAGER]);

        Property::factory()->archived()->create([
            'title' => 'آرشیو آژانس دیگر',
            'code' => 'P-9001',
            'agency_id' => $otherAgency->id,
            'assigned_user_id' => $otherManager->id,
        ]);

        $this->actingAs($this->manager)
            ->get('/properties')
            ->assertOk()
            ->assertViewHas('archivedCount', 1);
    }

    public function test_pagination_is_limited_to_twenty_and_reports_the_range(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        Property::factory()->count(25)->create([
            'agency_id' => $agency->id,
            'assigned_user_id' => $manager->id,
        ]);

        $response = $this->actingAs($manager)->get('/properties?archived=1');

        $response->assertOk()
            ->assertSee('از ۲۵ مورد')
            ->assertViewHas('properties', fn ($properties) => $properties->count() === 20 && $properties->total() === 25);
    }
}
