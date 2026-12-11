<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Carrier;
use App\Models\Dispatch;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DispatchCarrierTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_two_carriers_are_assigned_to_individual_parcels_and_preserved(): void
    {
        $first = $this->readyParcel('YGN');
        $second = $this->readyParcel('YGN');
        $carriers = Carrier::insertGetId(['name' => 'First carrier', 'phone' => '111', 'created_at' => now(), 'updated_at' => now()]);
        $other = Carrier::insertGetId(['name' => 'Second carrier', 'phone' => '222', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs(User::factory()->create(['branch_id' => $first->origin_branch_id]));
        $data = array_replace($this->payload($first), ['carrier_id' => $carriers, 'second_carrier_id' => $other, 'shipments' => [$first->id, $second->id], 'parcel_carriers' => [$first->id => '1', $second->id => '2']]);
        $this->post(route('dispatches.store'), $data)->assertSessionHasNoErrors();
        $dispatch = Dispatch::latest('id')->firstOrFail();
        $this->assertSame(1, (int) $first->fresh()->carrier_position);
        $this->assertSame(2, (int) $second->fresh()->carrier_position);
        $this->get(route('dispatches.show', $dispatch))->assertOk()->assertSee('First carrier')->assertSee('Second carrier');
        $this->get(route('dispatches.manifest', $dispatch))->assertOk()->assertSee('Second carrier');
        $this->post(route('dispatches.handover', $dispatch))->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $second->fresh()->carrier_position);
        $destinationStaff = User::factory()->create(['branch_id' => $second->destination_branch_id]);
        $this->actingAs($destinationStaff)->get(route('branches.index', ['tab' => 'incoming', 'q' => $second->tracking_number]))
            ->assertOk()->assertSee('Second carrier')->assertDontSee('First carrier');
    }

    public function test_second_carrier_is_required_when_a_parcel_is_assigned_to_them(): void
    {
        $parcel = $this->readyParcel('YGN');
        $this->actingAs(User::factory()->create(['branch_id' => $parcel->origin_branch_id]));
        $this->post(route('dispatches.store'), array_replace($this->payload($parcel), ['parcel_carriers' => [$parcel->id => '2']]))->assertSessionHasErrors('second_carrier_id');
        $this->assertNull($parcel->fresh()->dispatch_id);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2026-10-15 12:00:00', 'Asia/Yangon'));
    }

    private function readyParcel(string $originCode): Shipment
    {
        $origin = Branch::where('code', $originCode)->firstOrFail();
        $destination = Branch::where('code', '!=', $originCode)->firstOrFail();

        return Shipment::factory()->create(['in_storage' => true, 'storage_location' => 'Receiving area', 'status' => 'Ready for Dispatch', 'origin_branch_id' => $origin->id, 'destination_branch_id' => $destination->id, 'current_branch_id' => $origin->id]);
    }

    private function payload(Shipment $shipment): array
    {
        return ['carrier_name' => 'Test carrier A', 'partner' => 'Sample airline', 'dispatch_date' => '2026-10-15', 'flight' => 'TEST101', 'flight_departure_at' => '2026-10-15T14:00', 'shipments' => [$shipment->id]];
    }

    public function test_carrier_links_parcels_flight_and_direction_for_both_branches_and_is_audited(): void
    {
        foreach (['YGN', 'SG'] as $code) {
            $parcel = $this->readyParcel($code);
            $second = $this->readyParcel($code);
            $staff = User::factory()->create(['branch_id' => $parcel->origin_branch_id]);
            $this->actingAs($staff)->post(route('dispatches.store'), array_replace($this->payload($parcel), ['carrier_name' => '  Test carrier '.$code.'  ', 'shipments' => [$parcel->id, $second->id]]))->assertSessionHasNoErrors()->assertRedirect();
            $dispatch = Dispatch::latest('id')->firstOrFail();
            $this->assertSame('Test carrier '.$code, $dispatch->carrier_name);
            $this->assertSame($parcel->origin_branch_id, $dispatch->origin_branch_id);
            $this->assertSame($parcel->destination_branch_id, $dispatch->destination_branch_id);
            $this->assertSame(2, $dispatch->shipments()->count());
            $audit = AuditLog::where('action', 'dispatch.created')->latest('id')->firstOrFail();
            $this->assertSame($dispatch->carrier_name, $audit->after['carrier_name']);
            $this->assertSame($staff->id, $audit->staff_id);
            $this->get(route('dispatches.show', $dispatch))->assertOk()->assertSee($dispatch->carrier_name)->assertSee('TEST101')->assertSee($parcel->tracking_number)->assertSee($second->tracking_number);
            $this->get(route('dispatches.manifest', $dispatch))->assertOk()->assertSee($dispatch->carrier_name)->assertSee('TEST101')->assertSee($parcel->tracking_number);
            $this->get(route('shipments.show', $parcel))->assertOk()->assertSee($dispatch->carrier_name)->assertSee('TEST101');
            $this->get(route('inventory.index'))->assertOk()->assertDontSee('<th>Flight / carrier</th>', false);
            $this->post(route('dispatches.handover', $dispatch))->assertSessionHasNoErrors();
            $destinationStaff = User::factory()->create(['branch_id' => $parcel->destination_branch_id]);
            $this->actingAs($destinationStaff)->get(route('branches.index'))->assertOk()->assertSee($dispatch->carrier_name)->assertSee('TEST101');
            $arrivalUrl = route('shipments.show', ['shipment' => $parcel, 'task' => 'arrival']);
            $incomingUrl = route('branches.index', ['branch_id' => $parcel->destination_branch_id, 'tab' => 'incoming']);
            $this->get($incomingUrl)->assertOk()->assertSee('Check the incoming parcel list')
                ->assertSee($parcel->tracking_number)->assertSee($parcel->recipient_name)
                ->assertSee($arrivalUrl)->assertDontSee(route('shipments.receive', $parcel));
            $this->get(route('dispatches.show', $dispatch))->assertOk()->assertSee($arrivalUrl)
                ->assertDontSee(route('shipments.receive', $parcel))
                ->assertViewHas('dispatch', fn ($row) => (int) $row->arrived_count === 0);
            $this->get($arrivalUrl)->assertOk()->assertSee('Check this parcel')
                ->assertSee('Confirm only when the parcel is at your branch')->assertSee(route('shipments.receive', $parcel));
            $this->assertNull($parcel->fresh()->arrived_at);
            $this->from($arrivalUrl)->post(route('shipments.receive', $parcel), ['storage_location' => 'Receiving area'])
                ->assertSessionHasNoErrors()->assertRedirect($arrivalUrl);
            $this->get($arrivalUrl)->assertOk()->assertSee('Parcel arrival recorded')->assertSee(e($incomingUrl), false)
                ->assertDontSee(route('shipments.receive', $parcel));
            $this->get($incomingUrl)->assertOk()->assertDontSee($parcel->tracking_number);
            $this->get(route('dispatches.show', $dispatch))->assertOk()->assertViewHas('dispatch', fn ($row) => (int) $row->arrived_count === 1);
            $this->post(route('shipments.receive', $second), ['storage_location' => 'Receiving area'])->assertSessionHasNoErrors();
            $this->get(route('dispatches.index'))->assertOk()->assertSee('Arrived at '.$parcel->destinationBranch->code.' branch');
            $this->get(route('inventory.index'))->assertOk()->assertSee($parcel->tracking_number)->assertSee($second->tracking_number)->assertDontSee('<th>Flight / carrier</th>', false);
        }
    }

    public function test_new_dispatch_requires_a_carrier_and_rejects_oversized_names_without_assigning_parcels(): void
    {
        $parcel = $this->readyParcel('YGN');
        $this->actingAs(User::factory()->create(['branch_id' => $parcel->origin_branch_id]));
        foreach ([null, '   ', str_repeat('a', 151)] as $name) {
            $this->post(route('dispatches.store'), array_replace($this->payload($parcel), ['carrier_name' => $name]))->assertSessionHasErrors('carrier_name');
            $this->assertNull($parcel->fresh()->dispatch_id);
            $this->assertSame(0, Dispatch::count());
        }
    }

    public function test_carrier_and_tracking_search_remain_limited_to_visible_dispatches(): void
    {
        $parcel = $this->readyParcel('YGN');
        $ygn = $parcel->origin_branch_id;
        $sg = $parcel->destination_branch_id;
        $visible = Dispatch::factory()->create(['origin_branch_id' => $ygn, 'destination_branch_id' => $sg, 'carrier_name' => 'Searchable carrier', 'flight' => 'FIND123']);
        $parcel->update(['dispatch_id' => $visible->id]);
        $hidden = Dispatch::factory()->create(['origin_branch_id' => $sg, 'carrier_name' => 'Searchable carrier']);
        $this->actingAs(User::factory()->create(['branch_id' => $ygn]));
        foreach (['Searchable carrier', 'FIND123', $parcel->tracking_number] as $search) {
            $this->get(route('dispatches.index', ['q' => $search]))->assertOk()->assertSee($visible->reference)->assertDontSee($hidden->reference);
        }
        $this->get(route('dispatches.show', $hidden))->assertForbidden();
        $this->get(route('dispatches.manifest', $hidden))->assertForbidden();
    }

    public function test_historical_dispatch_without_carrier_stays_unknown_and_names_are_escaped(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $legacy = Dispatch::factory()->create(['carrier_name' => null]);
        $this->get(route('dispatches.show', $legacy))->assertOk()->assertSee('Carrier not recorded');
        $unsafe = Dispatch::factory()->create(['carrier_name' => '<script>alert(1)</script>']);
        $this->get(route('dispatches.manifest', $unsafe))->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->withSession(['locale' => 'my'])->get(route('dispatches.index'))->assertOk()->assertSee('သယ်ယူပို့ဆောင်သူ အမည်');
    }
}
