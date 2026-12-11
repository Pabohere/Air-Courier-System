<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Dispatch;
use App\Services\CourierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $carriers = Carrier::query()->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')))->orderBy('name')->paginate(20)->withQueryString();

        return view('carriers.index', compact('carriers', 'search'));
    }

    public function store(Request $request, CourierService $service): RedirectResponse
    {
        $carrier = Carrier::create($this->validated($request));
        $service->audit($request->user(), 'carrier.created', $carrier, null, $carrier->only(['name', 'phone']));

        return redirect()->route('carriers.show', $carrier)->with('success', __('Carrier saved.'));
    }

    public function show(Request $request, Carrier $carrier): View
    {
        $dispatches = Dispatch::visibleTo($request->user())->where(fn ($q) => $q->where('carrier_id', $carrier->id)->orWhere('second_carrier_id', $carrier->id))->with('shipments')->orderByDesc('dispatch_date')->paginate(20);

        return view('carriers.show', compact('carrier', 'dispatches'));
    }

    public function update(Request $request, Carrier $carrier, CourierService $service): RedirectResponse
    {
        $before = $carrier->only(['name', 'phone']);
        $carrier->update($this->validated($request));
        $service->audit($request->user(), 'carrier.updated', $carrier, $before, $carrier->only(['name', 'phone']));

        return back()->with('success', __('Carrier saved.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:150', 'phone' => 'required|string|max:50', 'identity_number' => 'nullable|string|max:150', 'notes' => 'nullable|string|max:2000']);
    }
}
