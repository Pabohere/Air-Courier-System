@if($shipment->balanceCents() > 0 && $shipment->status !== 'Cancelled' && (!$shipment->origin_branch_id || auth()->user()->isAdmin() || auth()->user()->branch_id === $shipment->origin_branch_id || (auth()->user()->branch_id === $shipment->destination_branch_id && $shipment->arrived_at)))
@php
    $balance = \App\Services\Money::decimal($shipment->balanceCents());
    $paymentBranches = $shipment->arrived_at ? [$shipment->origin_branch_id, $shipment->destination_branch_id] : [$shipment->origin_branch_id];
@endphp
<section class="card payment-entry" aria-labelledby="payment-entry-title">
    <div class="card-head"><h2 id="payment-entry-title">{{ __('Record a payment') }}</h2></div>
    <div class="card-body">
        <form method="post" action="{{ route('payments.store', $shipment) }}" data-review-confirm data-review-context="{{ $shipment->tracking_number }} · {{ $shipment->recipient_name }}" data-confirm="{{ __('Have you actually received this payment?') }}" data-confirm-label="{{ __('Confirm money received') }}" data-payment-error="{{ old('_payment_form') === 'record' ? ($errors->keys()[0] ?? '') : '' }}" data-cash-shortfall="{{ __('Cash received must cover the payment amount.') }}">
            @csrf
            <input type="hidden" name="_payment_form" value="record">
            <input type="hidden" name="submission_key" value="{{ old('submission_key', \Illuminate\Support\Str::uuid()) }}">
            @if(old('_payment_form') === 'record' && $errors->any())
                <p class="notice error" role="alert">{{ $errors->first() }}</p>
            @endif

            <dl class="payment-summary" data-payment-summary data-currency="{{ $shipment->currency }}">
                <div>
                    <dt>{{ __('Outstanding balance') }}</dt>
                    <dd><output data-review-label="{{ __('Outstanding balance') }}">{{ \App\Services\Money::display($shipment->balanceCents()) }} {{ $shipment->currency }}</output></dd>
                </div>
                <div>
                    <dt>{{ __('Money received now') }}</dt>
                    <dd><output data-money-received data-review-label="{{ __('Money received now') }}">—</output></dd>
                </div>
                <div>
                    <dt>{{ __('Change to return') }}</dt>
                    <dd><output data-payment-change data-review-label="{{ __('Change to return') }}">—</output></dd>
                </div>
            </dl>

            <div class="field-grid">
                @if($shipment->origin_branch_id && auth()->user()->isAdmin())
                    <label class="full">{{ __('Receiving payment branch') }}
                        <select name="branch_id" required data-review-label="{{ __('Receiving payment branch') }}">
                            @foreach($branches->whereIn('id', $paymentBranches) as $payBranch)
                                <option value="{{ $payBranch->id }}" @selected(old('branch_id', $shipment->current_branch_id ?? $shipment->origin_branch_id) == $payBranch->id)>{{ __($payBranch->name) }} · {{ $payBranch->code }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="full">{{ __('Amount to pay toward the balance') }} ({{ $shipment->currency }})
                    <input type="number" inputmode="decimal" name="amount" min="0.01" max="{{ $balance }}" step="0.01" value="{{ old('amount', $balance) }}" required data-review-label="{{ __('Amount to pay toward the balance') }}">
                </label>

                @include('shipments.payment-details', ['recordPayment' => true])

                <details class="full payment-extra" @if($errors->has('payment_date') || $errors->has('reference')) open @endif>
                    <summary>{{ __('Payment date and reference') }}</summary>
                    <label>{{ __('Payment date') }}
                        <input name="payment_date" type="date" value="{{ old('payment_date', \App\Services\BranchAccess::todayFor()) }}" max="{{ \App\Services\BranchAccess::todayFor() }}" required>
                    </label>
                    <label>{{ __('Reference number') }}
                        <input name="reference" value="{{ old('reference') }}" maxlength="150">
                    </label>
                </details>
            </div>

            <label class="payment-received-check">
                <input type="checkbox" name="payment_received" value="1" required>
                <span>{{ __('I have actually received this money.') }}</span>
            </label>
            <div class="form-actions">
                <button class="button">{{ __('Review and confirm payment') }}</button>
            </div>
        </form>
    </div>
</section>
@endif
