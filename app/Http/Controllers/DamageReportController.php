<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Services\BranchAccess;
use App\Services\CourierService;
use App\Services\PhotoStorage;
use App\Services\ShipmentPhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class DamageReportController extends Controller
{
    public function store(Request $request, Shipment $shipment)
    {
        BranchAccess::authorize($request->user(), $shipment->current_branch_id ?? $shipment->origin_branch_id);
        $data = $request->validate(['submission_key' => 'required|uuid', 'remarks' => 'required|string|max:2000'] + ShipmentPhotoService::rules());
        $existing = DamageReport::where('submission_key', $data['submission_key'])->first();
        if ($existing) {
            if ($existing->shipment_id !== $shipment->id || $existing->staff_id !== $request->user()->id || $existing->remarks !== $data['remarks']) {
                throw ValidationException::withMessages(['submission_key' => __('This submission was already used for a different report.')]);
            }
            return back()->with('success', __('Damage report saved.'));
        }
        $staged = [];
        try {
            foreach ($request->file('photos', []) as $file) {
                $staged[] = app(PhotoStorage::class)->store($file, 'damage-photos');
            }
            DB::transaction(function () use ($request, $shipment, $data, $staged): void {
                $locked = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
                BranchAccess::authorize($request->user(), $locked->current_branch_id ?? $locked->origin_branch_id);
                $report = DamageReport::create(['shipment_id' => $locked->id, 'staff_id' => $request->user()->id, 'submission_key' => $data['submission_key'], 'remarks' => $data['remarks'], 'photos' => $staged]);
                ShipmentEvent::create(['shipment_id' => $locked->id, 'from_status' => $locked->status, 'status' => $locked->status, 'notes' => __('Damage report').' #'.$report->id.': '.$data['remarks'], 'staff_id' => $request->user()->id]);
                app(CourierService::class)->audit($request->user(), 'shipment.damage_reported', $locked, [], ['damage_report_id' => $report->id]);
            }, 3);
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_column($staged, 'path'));
            throw $e;
        }
        return back()->with('success', __('Damage report saved.'));
    }

    public function photo(Request $request, Shipment $shipment, DamageReport $report, string $photo)
    {
        abort_unless(BranchAccess::canRead($request->user(), $shipment), 403);
        abort_unless($report->shipment_id === $shipment->id, 404);
        $entry = collect($report->photos)->firstWhere('id', $photo);
        abort_unless($entry && Storage::disk('local')->exists($entry['path']), 404);
        return Storage::disk('local')->response($entry['path'], null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'], 'inline');
    }
}
