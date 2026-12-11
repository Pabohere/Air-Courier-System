<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Carrier;
use App\Models\Dispatch;
use App\Models\EntryDraft;
use App\Models\Shipment;
use App\Services\BranchAccess;
use App\Services\CourierService;
use App\Services\EntryDraftService;
use App\Services\SimpleWorkflowService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DispatchController extends Controller
{
    public function index(Request $request, EntryDraftService $drafts): View
    {
        $request->validate(['q' => 'nullable|string|max:150', 'week' => 'nullable|date_format:Y-m-d', 'origin_branch_id' => 'nullable|integer|exists:branches,id', 'branch_id' => 'nullable|integer|exists:branches,id', 'shipment' => 'nullable|integer|exists:shipments,id']);
        $draft = $drafts->hydrate($request, 'trip');
        $operationBranchId = BranchAccess::operationBranchId($request->user());
        $branch = Branch::find($operationBranchId) ?? Branch::where('code', 'YGN')->firstOrFail();
        $originId = $request->input('origin_branch_id', $request->input('branch_id'));
        if ($request->filled('shipment')) {
            $parcel = Shipment::visibleTo($request->user())->findOrFail($request->integer('shipment'));
            BranchAccess::authorizeOperation($request->user(), $parcel->origin_branch_id);
        }
        if ($originId) {
            BranchAccess::authorizeOperation($request->user(), (int) $originId);
        }
        $originBranch = $branch;
        $weekStart = CarbonImmutable::parse($request->input('week', now($branch->timezone)->toDateString()), $branch->timezone)->startOfWeek();
        $weekly = Dispatch::visibleTo($request->user())->with(['originBranch', 'destinationBranch'])->withCount(['shipments', 'shipments as arrived_count' => fn ($q) => $q->whereNotNull('arrived_at'), 'shipments as completed_count' => fn ($q) => $q->where('status', 'Collected')])->where(function ($query) use ($weekStart): void {
            foreach (Branch::all() as $origin) {
                $start = CarbonImmutable::parse($weekStart->toDateString(), $origin->timezone);
                $query->orWhere(fn ($q) => $q->where('origin_branch_id', $origin->id)->where('flight_departure_at', '>=', $start->setTimezone(config('app.timezone')))->where('flight_departure_at', '<', $start->addWeek()->setTimezone(config('app.timezone'))));
            }
        })->orderBy('flight_departure_at')->get();
        $search = $request->string('q')->toString();
        $dispatches = Dispatch::visibleTo($request->user())->with(['originBranch', 'destinationBranch'])->withCount(['shipments', 'shipments as completed_count' => fn ($q) => $q->where('status', 'Collected'), 'shipments as arrived_count' => fn ($query) => $query->whereNotNull('arrived_at')])
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match->where('carrier_name', 'like', '%'.$search.'%')->orWhere('reference', 'like', '%'.$search.'%')->orWhere('flight', 'like', '%'.$search.'%')->orWhere('partner', 'like', '%'.$search.'%')->orWhereHas('shipments', fn ($parcels) => $parcels->where('tracking_number', 'like', '%'.$search.'%'))))
            ->latest('id')->paginate(20)->withQueryString();

        $pendingHandovers = Dispatch::visibleTo($request->user())
            ->where('origin_branch_id', $operationBranchId ?? 0)
            ->whereNull('handed_over_at')
            ->whereHas('shipments')
            ->withCount('shipments')
            ->latest('id')
            ->paginate(5, ['*'], 'handover_page')
            ->withQueryString()
            ->fragment('handover-queue');

        return view('dispatches.index', ['carriers' => Carrier::orderBy('name')->get(), 'originBranch' => $originBranch, 'operationBranchId' => $operationBranchId, 'draft' => $draft, 'entryDrafts' => EntryDraft::openFor($request->user(), 'trip')->latest()->get(), 'weekly' => $weekly, 'weekStart' => $weekStart, 'dispatches' => $dispatches, 'pendingHandovers' => $pendingHandovers, 'ready' => Shipment::visibleTo($request->user())->with(['originBranch', 'destinationBranch', 'currentBranch', 'payments'])->whereIn('status', ['Received', 'Processing', 'Ready for Dispatch'])->where('in_storage', true)->whereColumn('current_branch_id', 'origin_branch_id')->where('origin_branch_id', $operationBranchId ?? 0)->whereNull('dispatch_id')->get()]);
    }

    public function records(Request $request): View
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:150',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'status' => 'nullable|in:all,handed_over,planned',
        ]);
        $search = trim($data['q'] ?? '');
        $status = $data['status'] ?? 'all';
        $dispatches = Dispatch::visibleTo($request->user())
            ->with(['originBranch', 'destinationBranch', 'handoverStaff', 'shipments' => fn ($parcels) => $parcels->orderBy('id')->limit(3)])
            ->withCount('shipments')
            ->when($data['from'] ?? null, fn ($query, $from) => $query->whereDate('dispatch_date', '>=', $from))
            ->when($data['to'] ?? null, fn ($query, $to) => $query->whereDate('dispatch_date', '<=', $to))
            ->when($status === 'handed_over', fn ($query) => $query->whereNotNull('handed_over_at'))
            ->when($status === 'planned', fn ($query) => $query->whereNull('handed_over_at'))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('carrier_name', 'like', '%'.$search.'%')
                ->orWhere('flight', 'like', '%'.$search.'%')
                ->orWhere('reference', 'like', '%'.$search.'%')
                ->orWhere('partner', 'like', '%'.$search.'%')
                ->orWhereHas('shipments', fn ($parcels) => $parcels
                    ->where('tracking_number', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('sender->name', 'like', '%'.$search.'%')
                    ->orWhere('recipient_name', 'like', '%'.$search.'%'))))
            ->orderByDesc('dispatch_date')->orderByDesc('id')
            ->paginate(12)->withQueryString();

        return view('dispatches.records', compact('dispatches', 'search', 'status'));
    }

    public function store(Request $request, CourierService $service, EntryDraftService $drafts): RedirectResponse
    {
        $quick = $request->has('quick_action');
        if ($quick) {
            $request->merge(['dispatch_date' => substr((string) $request->input('flight_departure_at'), 0, 10)]);
        }
        $data = $request->validate(['origin_branch_id' => 'nullable|integer|exists:branches,id', 'quick_action' => 'nullable|in:send,draft', 'carrier_name' => 'required|string|max:150', 'partner' => ($quick ? 'nullable' : 'required').'|string|max:150', 'dispatch_date' => 'required|date_format:Y-m-d', 'flight' => 'nullable|string|max:100', 'flight_departure_at' => 'nullable|date_format:Y-m-d\\TH:i', 'notes' => 'nullable|string|max:2000', 'shipments' => 'required|array|min:1|max:500', 'shipments.*' => 'required|integer|distinct|exists:shipments,id']);
        $request->validate(['carrier_id' => 'nullable|integer|exists:carriers,id', 'second_carrier_id' => 'nullable|integer|exists:carriers,id|different:carrier_id', 'parcel_carriers' => 'nullable|array', 'parcel_carriers.*' => 'in:1,2']);
        $data['carrier_id'] = $request->input('carrier_id') ?: null;
        if ($data['carrier_id']) {
            $data['carrier_name'] = Carrier::findOrFail($data['carrier_id'])->name;
        }
        $data['second_carrier_id'] = $request->input('second_carrier_id') ?: null;
        $data['second_carrier_name'] = $data['second_carrier_id'] ? Carrier::findOrFail($data['second_carrier_id'])->name : null;
        $data['parcel_carriers'] = $request->input('parcel_carriers', []);
        foreach ($data['shipments'] as $parcelId) {
            if (($data['parcel_carriers'][$parcelId] ?? '1') === '2' && ! $data['second_carrier_id']) {
                throw ValidationException::withMessages(['second_carrier_id' => __('Select a second carrier for assigned parcels.')]);
            }
        }
        $data['partner'] = $data['partner'] ?? '';
        $dispatch = $drafts->complete($request, 'trip', fn () => $quick ? app(SimpleWorkflowService::class)->dispatch($data, $request->user(), $data['quick_action'] === 'send') : $service->createDispatch($data, $request->user()));

        return redirect()->route('dispatches.show', $dispatch)->with('success', $dispatch->handed_over_at ? __('Handover recorded. All parcels marked Dispatched.') : __('Draft dispatch created.'));
    }

    public function show(Dispatch $dispatch): View
    {
        abort_unless(Dispatch::visibleTo(auth()->user())->whereKey($dispatch->id)->exists(), 403);
        $dispatch->load(['shipments.originBranch', 'shipments.destinationBranch', 'shipments.currentBranch', 'shipments.payments', 'handoverStaff', 'originBranch', 'destinationBranch']);
        $dispatch->loadCount(['shipments as arrived_count' => fn ($query) => $query->whereNotNull('arrived_at')]);

        return view('dispatches.show', compact('dispatch'));
    }

    public function updateFlightTime(Request $request, Dispatch $dispatch, CourierService $service): RedirectResponse
    {
        $data = $request->validate([
            'flight_departure_at' => 'required|date_format:Y-m-d\\TH:i',
            'original_flight_departure_at' => 'present|nullable|string|max:50',
        ]);
        $service->updateFlightTime($dispatch, $data, $request->user());

        return redirect()->route('dispatches.show', $dispatch)->with('success', __('Flight time saved. Parcel progress is unchanged.'));
    }

    public function handover(Request $request, Dispatch $dispatch, CourierService $service): RedirectResponse
    {
        $service->handover($dispatch, $request->user());

        return back()->with('success', __('Handover recorded. All parcels marked Dispatched.'));
    }

    public function unassign(Request $request, Dispatch $dispatch, Shipment $shipment, CourierService $service): RedirectResponse
    {
        $service->unassign($dispatch, $shipment, $request->user());

        return back()->with('success', __('Shipment removed from draft dispatch.'));
    }

    public function manifest(Dispatch $dispatch): View
    {
        abort_unless(Dispatch::visibleTo(auth()->user())->whereKey($dispatch->id)->exists(), 403);
        $dispatch->load(['shipments.payments', 'shipments.originBranch', 'shipments.destinationBranch', 'shipments.currentBranch', 'originBranch', 'destinationBranch', 'handoverStaff']);

        return view('dispatches.manifest', compact('dispatch'));
    }
}
