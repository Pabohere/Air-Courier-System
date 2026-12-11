@extends('layouts.app')
@section('title', __('Review parcel arrival'))
@section('content')
@php
    $returnUrl = route('branches.index', ['branch_id' => $shipment->destination_branch_id, 'tab' => 'incoming']);
    $awaitingArrival = in_array($shipment->status, ['Dispatched', 'In Transit'], true);
    $arrivalRecorded = $shipment->arrived_at && !$awaitingArrival && $shipment->status !== 'Ready for Dispatch';
    $canReceive = \App\Services\BranchAccess::canOperate(auth()->user(), $shipment->destination_branch_id);
@endphp
<a class="back-home" href="{{ $returnUrl }}">← {{ __('Back to incoming parcels') }}</a>
<div class="page-heading">
    <div>
        <h1>{{ __('Review parcel arrival') }}</h1>
        <p class="subtle">{{ __('Receiving branch') }} · <strong>{{ __($shipment->destinationBranch->name) }}</strong></p>
    </div>
</div>

<section class="card" aria-labelledby="arrival-parcel-title">
    <div class="card-head"><h2 id="arrival-parcel-title">1. {{ __('Check this parcel') }}</h2></div>
    <div class="card-body">
        <dl class="arrival-facts">
            <div><dt>{{ __('Parcel Number') }}</dt><dd class="mono">{{ $shipment->tracking_number }}</dd></div>
            <div><dt>{{ __('Recipient') }}</dt><dd>{{ $shipment->recipient_name }}</dd></div>
            <div><dt>{{ __('Piece count') }}</dt><dd>{{ $shipment->quantity }} {{ __('pieces') }}</dd></div>
            <div><dt>{{ __('Branch route') }}</dt><dd><x-branch-route :record="$shipment" /></dd></div>
            <div><dt>{{ __('Parcel description') }}</dt><dd>{{ $shipment->description }}</dd></div>
        </dl>
    </div>
</section>

<section @class(['card', 'arrival-review', 'arrival-review--complete' => $arrivalRecorded]) aria-labelledby="arrival-confirm-title">
    <div class="card-body">
        @if($arrivalRecorded)
            <h2 id="arrival-confirm-title">{{ __('Parcel arrival recorded') }}</h2>
            <p>{{ $shipment->arrived_at->copy()->timezone($shipment->destinationBranch->timezone)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</p>
            <a class="button" href="{{ $returnUrl }}">{{ __('Back to incoming parcels') }}</a>
        @else
            <h2 id="arrival-confirm-title">2. {{ __('Confirm only when the parcel is at your branch') }}</h2>
            @if($awaitingArrival && $canReceive)
                <p>{{ __('Confirm after all the pieces listed above are physically at the receiving branch.') }}</p>
                <form class="arrival-form" method="post" action="{{ route('shipments.receive', $shipment) }}" data-review-confirm data-review-context="{{ $shipment->tracking_number }} · {{ $shipment->recipient_name }} · {{ $shipment->quantity }} {{ __('pieces') }} · {{ __($shipment->destinationBranch->name) }}" data-confirm="{{ __('Are all the pieces for this parcel physically at your branch?') }}" data-confirm-label="{{ __('Confirm parcel arrived') }}">
                    @csrf
                    <label>{{ __('Storage location') }}<input name="storage_location" value="{{ old('storage_location', 'Receiving area') }}" maxlength="100" required data-review-label="{{ __('Storage location') }}"><span class="help">{{ __('Keep the default if the parcel is in the usual receiving area.') }}</span></label>
                    <button class="button">{{ __('Review and confirm arrival') }}</button>
                </form>
            @elseif($awaitingArrival)
                <p>{{ __('Switch to the responsible branch on Home before continuing.') }}</p>
            @elseif($shipment->status === 'Ready for Dispatch')
                <p>{{ __('Sending branch has not handed over this parcel yet') }}.</p>
            @else
                <p>{{ __('This parcel is not awaiting branch receipt.') }}</p>
            @endif
        @endif
    </div>
</section>
@endsection
