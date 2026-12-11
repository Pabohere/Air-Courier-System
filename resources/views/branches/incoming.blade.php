@extends('layouts.app')
@section('title', __('To receive'))
@section('content')
<div class="page-heading">
    <div>
        <h1>{{ __('To receive') }}</h1>
        <p class="subtle">{{ __('Receiving branch') }} · <strong>{{ __($branch->name) }}</strong></p>
    </div>
</div>

<form class="filters" method="get" action="{{ route('branches.index') }}" role="search">
    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
    <input type="hidden" name="tab" value="incoming">
    <label class="search">{{ __('Find a shipment') }}<input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ __('Tracking number, sender or recipient') }}"></label>
    <button class="button secondary">{{ __('Search') }}</button>
    @if($search !== '')
        <a href="{{ route('branches.index', ['branch_id' => $branch->id, 'tab' => 'incoming']) }}">{{ __('Clear search') }}</a>
    @endif
</form>

<section class="card" aria-labelledby="incoming-title">
    <div class="card-head">
        <h2 id="incoming-title">1. {{ __('Check the incoming parcel list') }}</h2>
        <strong>{{ $incoming->total() }} {{ __('parcels') }}</strong>
    </div>
    @include('branches.incoming-parcels')
    <x-pagination :paginator="$incoming" />
</section>
@endsection
