@extends('layouts.app') @section('title', request('task') === 'collection' ? __('Give Parcel to Customer') : (request('task') === 'payment' ? __('Receive Money') : __('Find a Parcel'))) @section('content')
<div class="page-heading">
<div>
<div class="eyebrow">
{{ __('BOOK · TRACK · DELIVER') }}
</div>
<h1>
{{ request('task') === 'collection' ? __('Give Parcel to Customer') : (request('task') === 'payment' ? __('Receive Money') : __('Find a Parcel')) }}
</h1>
<p class="subtle">{{ __('Search by name, phone number or parcel number, then open the matching parcel.') }}</p>
</div>
<a class="button" href="{{ route('shipments.create') }}">＋ {{ __('Receive a Parcel') }}</a>
</div>
<form class="filters" method="get">
@if(request('task'))<input type="hidden" name="task" value="{{ request('task') }}">@endif
<label class="search">
{{ __('Name, phone or parcel number') }}<input type="search" maxlength="100" name="q" value="{{ request('q') }}" placeholder="{{ __('Name, phone or parcel number') }}">
</label>
<label>
{{ __('Status') }}
<select name="status">
<option value="">
{{ __('All statuses') }}
</option>
@foreach($statuses as $status)
<option @selected(request('status')===$status) value="{{ $status }}">
{{ __($status) }}
</option>
@endforeach
</select>
</label>
@if(request('balance') === 'all')<input type="hidden" name="balance" value="all">@endif
<button class="button secondary">{{ __('Search') }}</button><a href="{{ route('shipments.index', request('task') ? ['task' => request('task')] : []) }}" class="subtle">{{ __('Clear') }}</a>
</form>
@if(request('task') === 'payment')
<p class="payment-list-note">{{ request('balance') === 'all' ? __('Showing all parcels') : __('Showing parcels with a balance') }} · <a href="{{ route('shipments.index', request('balance') === 'all' ? ['task' => 'payment'] : ['task' => 'payment', 'balance' => 'all']) }}">{{ request('balance') === 'all' ? __('Show unpaid parcels') : __('Show all parcels') }}</a></p>
@endif
<div class="card">
@if(request('task') === 'payment')
<div class="payment-parcel-list">
@forelse($shipments as $shipment)
<article class="payment-parcel"><div><strong>{{ $shipment->sender['name'] ?? '' }}</strong><p>{{ $shipment->tracking_number }}</p><p>{{ __('Recipient') }}: {{ $shipment->recipient_name }}</p><p><x-parcel-stage :shipment="$shipment" /></p></div><div><div class="payment-list-balance"><span>{{ __('Outstanding balance') }}</span><strong>{{ \App\Services\Money::display($shipment->balanceCents()) }} {{ $shipment->currency }}</strong></div><p>{{ __('Charge') }}: {{ $shipment->price }} {{ $shipment->currency }}</p><a class="button" href="{{ route('shipments.show', ['shipment' => $shipment, 'task' => 'payment']) }}">{{ $shipment->balanceCents() > 0 && $shipment->status !== 'Cancelled' ? __('Receive Money') : __('View') }}</a></div></article>
@empty<p class="empty">{{ request('balance') === 'all' ? __('No matching records.') : __('No matching parcels with a balance. Try searching or show all parcels.') }}</p>@endforelse
</div>
@else
@include('shipments.table')
@endif
<x-pagination :paginator="$shipments" />
</div>
@endsection
