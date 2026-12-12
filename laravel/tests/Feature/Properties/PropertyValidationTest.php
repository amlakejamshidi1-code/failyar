<?php

namespace Tests\Feature\Properties;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsPropertyData;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PropertyValidationTest extends TestCase
{
    use BuildsPropertyData, CreatesAccounts, RefreshDatabase;

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'بدون عنوان' => [['title' => ''], 'title'],
            'بدون بخش' => [['listing_section' => ''], 'listing_section'],
            'بخش نامعتبر' => [['listing_section' => 'unknown'], 'listing_section'],
            'بدون نوع ملک' => [['property_type' => ''], 'property_type'],
            'بدون محدوده' => [['area_name' => ''], 'area_name'],
            'متراژ صفر' => [['area_sqm' => '0'], 'area_sqm'],
            'متراژ غیرعددی' => [['area_sqm' => 'خیلی'], 'area_sqm'],
            'قیمت منفی' => [['sale_price' => '-500000'], 'sale_price'],
            'قیمت صفر در فروش' => [['sale_price' => '0'], 'sale_price'],
            'سال ساخت بیرون بازه' => [['build_year' => '1200'], 'build_year'],
            'طبقه بیشتر از کل' => [['floor' => '9', 'total_floors' => '5'], 'floor'],
            'شمارهٔ نامعتبر' => [['owner_phone' => '12345'], 'owner_phone'],
            'بدون نام مالک' => [['owner_name' => ''], 'owner_name'],
            'توضیح بیش از حد' => [['description' => str_repeat('ا', 5001)], 'description'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidPayloads')]
    public function test_invalid_properties_are_rejected(array $overrides, string $field): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)
            ->from('/properties/create')
            ->post('/properties', $this->propertyPayload($overrides))
            ->assertRedirect('/properties/create')
            ->assertSessionHasErrors($field);

        $this->assertSame(0, Property::query()->count());
    }

    public function test_rent_property_needs_a_deposit_or_monthly_rent(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $payload = $this->propertyPayload([
            'deal_type' => 'rent',
            'sale_price' => null,
            'deposit_amount' => null,
            'monthly_rent' => null,
        ]);

        $this->actingAs($manager)
            ->post('/properties', $payload)
            ->assertSessionHasErrors('deposit_amount');
    }

    public function test_rent_property_clears_sale_price_and_keeps_deposit(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload([
            'deal_type' => 'rent',
            'sale_price' => '5000000',
            'deposit_amount' => '۱٬۰۰۰٬۰۰۰٬۰۰۰',
            'monthly_rent' => '۳۰٬۰۰۰٬۰۰۰',
        ]))->assertRedirect();

        $property = Property::query()->firstOrFail();

        $this->assertNull($property->sale_price);
        $this->assertSame(1_000_000_000, $property->deposit_amount);
        $this->assertSame(30_000_000, $property->monthly_rent);
    }

    public function test_sale_property_without_price_fails_the_conditional_rule_only(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)
            ->post('/properties', $this->propertyPayload(['sale_price' => null]))
            ->assertSessionHasErrors('sale_price');
    }

    public function test_assigned_user_must_belong_to_the_same_agency(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);
        $foreignUser = $this->createUser($this->createAgency());

        $this->actingAs($manager)
            ->post('/properties', $this->propertyPayload(['assigned_user_id' => $foreignUser->id]))
            ->assertSessionHasErrors('assigned_user_id');
    }

    public function test_agent_cannot_assign_a_property_to_someone_else(): void
    {
        $agency = $this->createAgency();
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT]);
        $colleague = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)->post('/properties', $this->propertyPayload([
            'assigned_user_id' => $colleague->id,
        ]))->assertRedirect();

        $this->assertSame($agent->id, Property::query()->firstOrFail()->assigned_user_id);
    }
}
