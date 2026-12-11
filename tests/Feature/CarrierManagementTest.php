<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Dispatch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CarrierManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_staff_can_create_and_update_carrier_and_see_linked_trips(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('carriers.store'), ['name' => 'Ko Aung', 'phone' => '091234567', 'notes' => 'Test'])->assertSessionHasNoErrors();
        $carrier = Carrier::firstOrFail();
        $trip = Dispatch::factory()->create(['carrier_id' => $carrier->id, 'carrier_name' => 'Ko Aung']);
        $this->get(route('carriers.show', $carrier))->assertOk()->assertSee($trip->reference);
        $this->put(route('carriers.update', $carrier), ['name' => 'Ko Aung Updated', 'phone' => '091234567'])->assertSessionHasNoErrors();
        $this->assertSame('Ko Aung', $trip->fresh()->carrier_name);
        $this->assertSame('Ko Aung Updated', $carrier->fresh()->name);
    }

    public function test_carrier_requires_name_and_phone(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('carriers.store'), [])->assertSessionHasErrors(['name', 'phone']);
        $this->assertDatabaseCount('carriers', 0);
    }
}
