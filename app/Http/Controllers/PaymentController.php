<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Shipment;
use App\Services\BranchAccess;
use App\Services\CourierService;
use App\Services\PaymentDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private function validated(Request $request, bool $refund = false): array
    {
        return $request->validate(['branch_id' => 'nullable|integer|exists:branches,id', 'amount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/D'], 'submission_key' => 'required|uuid', 'payment_date' => 'required|date_format:Y-m-d|before_or_equal:'.BranchAccess::todayFor($request->user()->isAdmin() ? $request->integer('branch_id') : $request->user()->branch_id), 'reference' => 'nullable|string|max:150'] + ($refund ? ['original_payment_id' => 'required|integer|exists:payments,id', 'reason' => 'required|string|max:2000'] : ['payment_method_id' => 'required|integer|exists:payment_methods,id'] + PaymentDetails::rules()));
    }

    public function store(Request $request, Shipment $shipment, CourierService $service): RedirectResponse
    {
        if ($request->input('_payment_form') === 'record') {
            $request->validate(
                ['payment_received' => 'accepted'],
                ['payment_received.accepted' => __('Confirm that the money has been received before saving.')],
            );
        }

        $payment = $service->recordPayment($shipment, $this->validated($request), $request->user());

        return back()->with('success', __('Payment recorded.'))->with('payment_receipt_id', $payment->id);
    }

    public function receipt(Request $request, Shipment $shipment, Payment $payment): View
    {
        abort_unless(BranchAccess::canRead($request->user(), $shipment), 403);
        abort_unless($payment->shipment_id === $shipment->id && $payment->type === 'payment', 404);
        $payment->load(['method', 'staff']);

        return view('shipments.payment-receipt', compact('shipment', 'payment'));
    }

    public function refund(Request $request, Shipment $shipment, CourierService $service): RedirectResponse
    {
        $service->refund($shipment, $this->validated($request, true), $request->user());

        return back()->with('success', __('Refund recorded with the original payment preserved.'));
    }
}
