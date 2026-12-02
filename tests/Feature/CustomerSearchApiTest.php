<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSearchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_search_matches_code_and_phone_and_generates_codes(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($admin);

        $alpha = Customer::create([
            'name' => 'Alpha Textiles',
            'code' => 'B888',
            'owner_name' => 'Alpha Khan',
            'phone' => '03001112223',
            'city' => 'Lahore',
        ]);

        $auto = Customer::create(['name' => 'Beta Traders']);

        $this->assertMatchesRegularExpression('/^B\d{3,}$/', (string) $auto->code);

        $this->getJson(route('api.customers.search', ['q' => 'B888']))
            ->assertOk()
            ->assertJsonFragment(['value' => (string) $alpha->id]);

        $phoneResponse = $this->getJson(route('api.customers.search', ['q' => '03001112223']))
            ->assertOk()
            ->assertJsonFragment(['value' => (string) $alpha->id]);

        // The extra 'search' field lets the dropdown match by code, phone,
        // NTN/STRN and city without changing the visible label.
        $this->assertStringContainsString(
            '03001112223',
            $phoneResponse->json('results.0.search')
        );

        $this->getJson(route('api.customers.search', ['q' => (string) $auto->code]))
            ->assertOk()
            ->assertJsonFragment(['value' => (string) $auto->id]);
    }

    public function test_staff_customer_search_is_scoped_to_their_own_customers(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $other = User::factory()->create(['role' => 'staff']);

        $mine = Customer::create([
            'name' => 'Mine Customer',
            'user_id' => $staff->id,
        ]);
        Customer::create([
            'name' => 'Other Customer',
            'user_id' => $other->id,
        ]);

        $this->actingAs($staff)
            ->getJson(route('api.customers.search', ['q' => 'Customer']))
            ->assertOk()
            ->assertJsonFragment(['value' => (string) $mine->id])
            ->assertJsonMissing(['value' => (string) Customer::where('name', 'Other Customer')->first()->id]);
    }
}
