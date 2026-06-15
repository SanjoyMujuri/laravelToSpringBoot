<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\District;
use App\Livewire\AYMisDistrict;
use Livewire\Livewire;
use Illuminate\Support\Facades\Crypt;

class AYMisDistrictTest extends TestCase
{
    /** @test */
    public function test_ay_mis_district_page_requires_authentication(): void
    {
        $response = $this->get('/ay-mis-district');
        $response->assertRedirect('/login');
    }

    /** @test */
    public function test_authenticated_user_can_access_ay_mis_district_page(): void
    {
        // Get or create an active user
        $user = User::first() ?? User::factory()->create();

        // Create some active districts to ensure table renders
        if (District::count() === 0) {
            District::create([
                'name' => 'KOLKATA',
                'lgd_code' => '315',
                'ref_code' => '11',
                'short_name' => 'KLK',
                'state_id' => 19,
                'is_active' => 1
            ]);
        }

        $response = $this->actingAs($user)->get('/ay-mis-district');
        $response->assertStatus(200);
        $response->assertSee('District Wise Applications & Members MIS');
    }

    /** @test */
    public function test_ay_mis_district_livewire_component_loads_and_reloads(): void
    {
        $user = User::first() ?? User::factory()->create();

        Livewire::actingAs($user)
            ->test(AYMisDistrict::class)
            ->call('reload')
            ->assertSet('totals', function ($totals) {
                return isset($totals['total_apps']);
            });
    }
}
